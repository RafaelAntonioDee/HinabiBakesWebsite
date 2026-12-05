<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Mailer;
use App\Core\Session;
use App\Models\User;

class AuthController extends Controller {
    /**
     * Show login form
     */
    public function showLogin(): void {
        if (Session::check()) {
            $this->redirectBasedOnRole();
            return;
        }

        $this->view('auth/login', [
            'pageTitle' => 'Login - Sweet Cookie Oven',
        ]);
    }

    /**
     * Process login submission with Smart Role Redirection
     */
    public function login(): void {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Generic error message to prevent user enumeration
        $genericError = 'Invalid email or password.';

        if (empty($email) || empty($password)) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $genericError], 400);
            }
            flash('error', $genericError);
            $this->redirect('/login');
            return;
        }

        try {
            $userModel = new User();
            $user = $userModel->findByEmail($email);

            if (!$user || !password_verify($password, $user['password'])) {
                if ($this->isAjax()) {
                    $this->json(['success' => false, 'error' => $genericError], 401);
                }
                flash('error', $genericError);
                $this->redirect('/login');
                return;
            }

            // Success: log user into session with their role
            $roleId = (int)($user['role_id'] ?? 1);
            $roleName = $user['role_name'] ?? 'Customer';
            Session::login($user['id'], $user['full_name'], $roleId, $roleName);

            if ($this->isAjax()) {
                $this->json([
                    'success'  => true,
                    'redirect' => url($this->getRedirectPathForRole()),
                ]);
            }

            // Smart RBAC redirection
            $this->redirectBasedOnRole();
        } catch (\Throwable $e) {
            $errorMsg = env('APP_DEBUG', false) ? ('Database error: ' . $e->getMessage()) : $genericError;
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $errorMsg], 500);
            }
            flash('error', $errorMsg);
            $this->redirect('/login');
        }
    }

    /**
     * Show registration form
     */
    public function showRegister(): void {
        if (Session::check()) {
            $this->redirectBasedOnRole();
            return;
        }

        $draft = $_SESSION['register_draft'] ?? [];
        unset($_SESSION['register_draft']);

        $pending = $_SESSION['pending_registration'] ?? null;
        if (is_array($pending) && time() > (int)($pending['expires_at'] ?? 0)) {
            $pending = null;
        }

        $this->view('auth/register', [
            'pageTitle'    => 'Sign Up - Sweet Cookie Oven',
            'draft'        => $draft,
            'pendingEmail' => is_array($pending) ? ($pending['email'] ?? null) : null,
        ]);
    }

    /**
     * Validate registration details, send OTP to email, and stage pending signup in session
     * without inserting into the database until OTP confirmation.
     */
    public function register(): void {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phoneNumber = trim($_POST['phone_number'] ?? '');
        $password = $_POST['password'] ?? '';

        $errors = [];

        if ($fullName === '') {
            $errors['full_name'] = 'Full name is required.';
        }

        if ($email === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }

        if ($phoneNumber === '') {
            $errors['phone_number'] = 'Phone number is required.';
        } elseif (!User::isValidPhoneNumber($phoneNumber)) {
            $errors['phone_number'] = 'Enter a valid 11-digit PH mobile (e.g. 09171234567) or landline.';
        }

        if ($password === '') {
            $errors['password'] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters.';
        }

        try {
            $userModel = new User();

            // Validate email uniqueness alongside field checks
            if ($email !== '' && !isset($errors['email'])) {
                $existing = $userModel->findByEmail($email);
                if ($existing) {
                    $errors['email'] = 'Email is already registered.';
                }
            }

            if (!empty($errors)) {
                if ($this->isAjax()) {
                    $this->json([
                        'success' => false,
                        'errors'  => $errors,
                        'error'   => reset($errors),
                    ], 400);
                }
                $_SESSION['register_draft'] = [
                    'full_name'    => $fullName,
                    'email'        => $email,
                    'phone_number' => $phoneNumber,
                ];
                flash('error', implode(' ', $errors));
                $this->redirect('/register');
                return;
            }

            $otpConfig = $this->getOtpConfig();
            $otp = $this->generateOtpCode();
            $expiryMinutes = $otpConfig['expiry_minutes'];
            $cooldownSeconds = $otpConfig['resend_cooldown'];

            // Send OTP before staging pending registration
            $mailer = new Mailer();
            $mailer->sendSignupOtp($email, $fullName, $otp, $expiryMinutes);

            $now = time();
            $_SESSION['pending_registration'] = [
                'full_name'           => $fullName,
                'email'               => $email,
                'phone_number'        => $phoneNumber,
                'password_hash'       => password_hash($password, PASSWORD_BCRYPT),
                'otp_hash'            => password_hash($otp, PASSWORD_DEFAULT),
                'expires_at'          => $now + ($expiryMinutes * 60),
                'resend_available_at' => $now + $cooldownSeconds,
                'attempts'            => 0,
                'created_at'          => $now,
            ];
            unset($_SESSION['register_draft']);

            if ($this->isAjax()) {
                $this->json([
                    'success'  => true,
                    'message'  => 'A 6-digit verification code has been sent to ' . $email . '.',
                    'redirect' => url('/register/verify-otp'),
                ]);
            }

            flash('success', 'A 6-digit verification code has been sent to ' . $email . '.');
            $this->redirect('/register/verify-otp');
        } catch (\Throwable $e) {
            $err = env('APP_DEBUG', false)
                ? ('Unable to send verification code: ' . $e->getMessage())
                : 'Unable to send verification email right now. Please try again later.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            $_SESSION['register_draft'] = [
                'full_name'    => $fullName,
                'email'        => $email,
                'phone_number' => $phoneNumber,
            ];
            flash('error', $err);
            $this->redirect('/register');
        }
    }

    /**
     * Show OTP verification screen for pending registration
     */
    public function showVerifyOtp(): void {
        if (Session::check()) {
            $this->redirectBasedOnRole();
            return;
        }

        $pending = $_SESSION['pending_registration'] ?? null;
        if (!is_array($pending) || empty($pending['email'])) {
            flash('error', 'Please complete the sign-up form to receive a verification code.');
            $this->redirect('/register');
            return;
        }

        $otpConfig = $this->getOtpConfig();
        $now = time();

        $this->view('auth/verify_otp', [
            'pageTitle'        => 'Verify Email - Sweet Cookie Oven',
            'email'            => $pending['email'],
            'fullName'         => $pending['full_name'] ?? '',
            'expiresRemaining' => max(0, (int)($pending['expires_at'] ?? 0) - $now),
            'resendCooldown'   => max(0, (int)($pending['resend_available_at'] ?? 0) - $now),
            'expiryMinutes'    => $otpConfig['expiry_minutes'],
        ]);
    }

    /**
     * Verify submitted OTP and create the user record in the database only upon confirmation
     */
    public function verifyOtp(): void {
        $pending = $_SESSION['pending_registration'] ?? null;
        if (!is_array($pending) || empty($pending['email'])) {
            $err = 'No pending registration found. Please sign up again.';
            if ($this->isAjax()) {
                $this->json([
                    'success'  => false,
                    'error'    => $err,
                    'redirect' => url('/register'),
                ], 400);
            }
            flash('error', $err);
            $this->redirect('/register');
            return;
        }

        $otpInput = preg_replace('/\s+/', '', (string)($_POST['otp'] ?? ''));
        $otpConfig = $this->getOtpConfig();
        $maxAttempts = $otpConfig['max_attempts'];

        if (!preg_match('/^\d{6}$/', $otpInput)) {
            $msg = 'Enter the 6-digit verification code sent to your email.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'errors' => ['otp' => $msg], 'error' => $msg], 400);
            }
            flash('error', $msg);
            $this->redirect('/register/verify-otp');
            return;
        }

        if (time() > (int)($pending['expires_at'] ?? 0)) {
            $msg = 'This verification code has expired. Please request a new code.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'errors' => ['otp' => $msg], 'error' => $msg], 400);
            }
            flash('error', $msg);
            $this->redirect('/register/verify-otp');
            return;
        }

        $attempts = (int)($pending['attempts'] ?? 0);
        if ($attempts >= $maxAttempts) {
            $msg = 'Too many invalid attempts. Please request a new verification code.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'errors' => ['otp' => $msg], 'error' => $msg], 429);
            }
            flash('error', $msg);
            $this->redirect('/register/verify-otp');
            return;
        }

        if (!password_verify($otpInput, (string)($pending['otp_hash'] ?? ''))) {
            $attempts++;
            $_SESSION['pending_registration']['attempts'] = $attempts;
            $remaining = max(0, $maxAttempts - $attempts);
            $msg = $remaining > 0
                ? "Invalid verification code. {$remaining} attempt" . ($remaining === 1 ? '' : 's') . ' remaining.'
                : 'Invalid verification code. Please request a new verification code.';

            if ($this->isAjax()) {
                $this->json(['success' => false, 'errors' => ['otp' => $msg], 'error' => $msg], 400);
            }
            flash('error', $msg);
            $this->redirect('/register/verify-otp');
            return;
        }

        try {
            $userModel = new User();

            // Re-check uniqueness right before creating the database record
            if ($userModel->findByEmail($pending['email'])) {
                unset($_SESSION['pending_registration'], $_SESSION['register_draft']);
                $err = 'This email address is already registered. Please log in instead.';
                if ($this->isAjax()) {
                    $this->json(['success' => false, 'error' => $err], 409);
                }
                flash('error', $err);
                $this->redirect('/login');
                return;
            }

            // Insert newly confirmed account with default Customer role (1)
            $created = $userModel->create(
                $pending['full_name'],
                $pending['email'],
                $pending['password_hash'],
                1,
                $pending['phone_number']
            );

            if ($created) {
                unset($_SESSION['pending_registration'], $_SESSION['register_draft']);
                $successMsg = 'Email verified and account created successfully! You can now log in.';
                flash('success', $successMsg);

                if ($this->isAjax()) {
                    $this->json([
                        'success'  => true,
                        'message'  => $successMsg,
                        'redirect' => url('/login'),
                    ]);
                }

                $this->redirect('/login');
                return;
            }

            $err = 'Failed to create account. Please try again.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
            $this->redirect('/register/verify-otp');
        } catch (\Throwable $e) {
            $err = env('APP_DEBUG', false)
                ? ('Registration error: ' . $e->getMessage())
                : 'Failed to create account. Please try again.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
            $this->redirect('/register/verify-otp');
        }
    }

    /**
     * Resend a fresh 6-digit OTP for the pending registration in session
     */
    public function resendOtp(): void {
        $pending = $_SESSION['pending_registration'] ?? null;
        if (!is_array($pending) || empty($pending['email'])) {
            $err = 'No pending registration found. Please sign up again.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/register');
            return;
        }

        $now = time();
        $waitSeconds = (int)($pending['resend_available_at'] ?? 0) - $now;
        if ($waitSeconds > 0) {
            $err = "Please wait {$waitSeconds} second" . ($waitSeconds === 1 ? '' : 's') . ' before requesting a new code.';
            if ($this->isAjax()) {
                $this->json([
                    'success'            => false,
                    'error'              => $err,
                    'cooldown_remaining' => $waitSeconds,
                ], 429);
            }
            flash('error', $err);
            $this->redirect('/register/verify-otp');
            return;
        }

        try {
            $otpConfig = $this->getOtpConfig();
            $expiryMinutes = $otpConfig['expiry_minutes'];
            $cooldownSeconds = $otpConfig['resend_cooldown'];
            $otp = $this->generateOtpCode();

            $mailer = new Mailer();
            $mailer->sendSignupOtp($pending['email'], (string)($pending['full_name'] ?? ''), $otp, $expiryMinutes);

            $_SESSION['pending_registration']['otp_hash'] = password_hash($otp, PASSWORD_DEFAULT);
            $_SESSION['pending_registration']['expires_at'] = $now + ($expiryMinutes * 60);
            $_SESSION['pending_registration']['resend_available_at'] = $now + $cooldownSeconds;
            $_SESSION['pending_registration']['attempts'] = 0;

            $msg = 'A new 6-digit verification code has been sent to ' . $pending['email'] . '.';
            if ($this->isAjax()) {
                $this->json([
                    'success'         => true,
                    'message'         => $msg,
                    'expires_in'      => $expiryMinutes * 60,
                    'resend_cooldown' => $cooldownSeconds,
                ]);
            }

            flash('success', $msg);
            $this->redirect('/register/verify-otp');
        } catch (\Throwable $e) {
            $err = env('APP_DEBUG', false)
                ? ('Unable to resend verification code: ' . $e->getMessage())
                : 'Unable to resend verification email right now. Please try again later.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
            $this->redirect('/register/verify-otp');
        }
    }

    /**
     * Cancel pending OTP verification and return to sign-up form with non-sensitive details preserved
     */
    public function cancelPendingRegistration(): void {
        $pending = $_SESSION['pending_registration'] ?? null;
        if (is_array($pending)) {
            $_SESSION['register_draft'] = [
                'full_name'    => $pending['full_name'] ?? '',
                'email'        => $pending['email'] ?? '',
                'phone_number' => $pending['phone_number'] ?? '',
            ];
        }
        unset($_SESSION['pending_registration']);

        if ($this->isAjax()) {
            $this->json([
                'success'  => true,
                'redirect' => url('/register'),
            ]);
        }

        $this->redirect('/register');
    }

    /**
     * Generate a cryptographically secure 6-digit numeric OTP code
     */
    private function generateOtpCode(): string {
        return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Load OTP configuration values from config/mail.php
     */
    private function getOtpConfig(): array {
        $mailConfig = require dirname(__DIR__, 2) . '/config/mail.php';
        $otp = $mailConfig['otp'] ?? [];

        return [
            'expiry_minutes'  => max(1, (int)($otp['expiry_minutes'] ?? 10)),
            'resend_cooldown' => max(10, (int)($otp['resend_cooldown'] ?? 60)),
            'max_attempts'    => max(1, (int)($otp['max_attempts'] ?? 5)),
        ];
    }

    /**
     * Process logout
     */
    public function logout(): void {
        Session::logout();
        flash('success', 'You have been logged out.');
        $this->redirect('/');
    }

    private function getRedirectPathForRole(): string {
        if (Session::isAdmin()) {
            return '/admin';
        } elseif (Session::isBaker()) {
            return '/baker';
        }
        return '/';
    }

    /**
     * Helper to route users to the appropriate portal according to their RBAC role
     */
    private function redirectBasedOnRole(): void {
        $this->redirect($this->getRedirectPathForRole());
    }
}
