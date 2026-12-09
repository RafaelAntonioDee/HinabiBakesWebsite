<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ContactInquiry;
use App\Models\User;

class ContactController extends Controller {
    public function index(): void {
        if (!Session::check()) {
            flash('error', 'Please log in to contact us.');
            $this->redirect('/login');
            return;
        }

        $user = (new User())->findById((int)Session::id());
        if (!$user) {
            Session::logout();
            flash('error', 'Please log in to contact us.');
            $this->redirect('/login');
            return;
        }

        $this->view('pages/contact', [
            'pageTitle' => 'Get In Touch - Sweet Cookie Oven',
            'user'      => $user,
        ]);
    }

    public function submit(): void {
        if (!Session::check()) {
            $err = 'Please log in to send an inquiry.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 401);
            }
            flash('error', $err);
            $this->redirect('/login');
            return;
        }

        $userId = (int)Session::id();
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $message = trim($_POST['message'] ?? '');

        // Validation (check all fields at once)
        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Full name is required.';
        }
        if ($email === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($message === '') {
            $errors['message'] = 'Message is required.';
        }

        if (!empty($errors)) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'errors' => $errors, 'error' => reset($errors)], 400);
            }
            flash('error', implode(' ', $errors));
            $_SESSION['old_input'] = ['name' => $name, 'email' => $email, 'message' => $message];
            $this->redirect('/contact');
            return;
        }

        try {
            $inquiry = new ContactInquiry();
            $saved = $inquiry->create($userId, $name, $email, $message);
            if (!$saved) {
                $err = $inquiry->getLastError() ?: 'Unable to save your inquiry. Please try again.';
                if ($this->isAjax()) {
                    $this->json(['success' => false, 'error' => $err], 422);
                }
                flash('error', $err);
                $_SESSION['old_input'] = ['name' => $name, 'email' => $email, 'message' => $message];
                $this->redirect('/contact');
                return;
            }
            unset($_SESSION['old_input']);
            $msg = "Inquiry submitted successfully! We'll get back to you soon.";
            if ($this->isAjax()) {
                $this->json(['success' => true, 'message' => $msg]);
            }
            flash('success', $msg);
        } catch (\Throwable $e) {
            $err = 'Error saving your message to the database: ' . $e->getMessage();
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
            $_SESSION['old_input'] = ['name' => $name, 'email' => $email, 'message' => $message];
        }

        $this->redirect('/contact');
    }
}
