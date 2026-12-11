<?php

namespace App\Core;

use RuntimeException;

class Mailer {
    private array $config;

    public function __construct(?array $config = null) {
        $this->config = $config ?? require dirname(__DIR__, 2) . '/config/mail.php';
    }

    /**
     * Send a 6-digit signup verification OTP email.
     */
    public function sendSignupOtp(string $toEmail, string $toName, string $otp, int $expiryMinutes = 10): void {
        $appName = (string)($this->config['from']['name'] ?? 'Sweet Cookie Oven');
        $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
        $safeAppName = htmlspecialchars($appName, ENT_QUOTES, 'UTF-8');
        $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');

        $subject = "{$appName} - Your Email Verification Code";

        $textBody = implode("\r\n", [
            "Hello {$toName},",
            "",
            "Thank you for signing up with {$appName}.",
            "Use the one-time verification code below to confirm your email address and complete your registration:",
            "",
            "Verification Code: {$otp}",
            "",
            "This code expires in {$expiryMinutes} minutes.",
            "Your account will not be created until this code is confirmed.",
            "",
            "If you did not request this code, you can safely ignore this email.",
        ]);

        $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{$safeAppName} Verification Code</title>
</head>
<body style="margin:0;padding:0;background-color:#fffbeb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fffbeb;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#ffffff;border:1px solid #fde68a;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#78350f;padding:24px 32px;text-align:center;">
                            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:0.5px;">{$safeAppName}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Hello {$safeName},</p>
                            <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#4b5563;">
                                Enter the one-time verification code below to confirm your email address and finish creating your account.
                            </p>
                            <div style="background-color:#fffbeb;border:1px solid #fcd34d;border-radius:10px;padding:20px;text-align:center;margin:0 0 24px;">
                                <div style="font-size:12px;text-transform:uppercase;letter-spacing:1.5px;color:#92400e;margin-bottom:8px;font-weight:700;">Verification Code</div>
                                <div style="font-size:34px;font-weight:700;letter-spacing:8px;color:#78350f;font-family:'Courier New',Courier,monospace;">{$safeOtp}</div>
                            </div>
                            <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#6b7280;">
                                This code is valid for <strong>{$expiryMinutes} minutes</strong>. Your account will not be created until you verify this code.
                            </p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#6b7280;">
                                If you did not try to create an account, you may safely ignore this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

        $this->send($toEmail, $toName, $subject, $htmlBody, $textBody);
    }

    /**
     * Send an email via configured driver (smtp or log).
     */
    public function send(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): void {
        $mailer = strtolower((string)($this->config['mailer'] ?? 'smtp'));

        if ($mailer === 'log') {
            $this->writeToLog($toEmail, $toName, $subject, $textBody ?: strip_tags($htmlBody));
            return;
        }

        if ($mailer === 'smtp') {
            $this->sendViaSmtp($toEmail, $toName, $subject, $htmlBody, $textBody);
            return;
        }

        throw new RuntimeException("Unsupported mail driver [{$mailer}].");
    }

    /**
     * Write outgoing email to local log file for offline development.
     */
    private function writeToLog(string $toEmail, string $toName, string $subject, string $body): void {
        $logPath = (string)($this->config['log_path'] ?? (dirname(__DIR__, 2) . '/logs/mail.log'));
        $logDir = dirname($logPath);

        if (!is_dir($logDir) && !@mkdir($logDir, 0775, true) && !is_dir($logDir)) {
            // Fall back to system temp dir on read-only serverless filesystems
            $logPath = sys_get_temp_dir() . '/hinabi_mail.log';
        } elseif (!is_writable($logDir) && (!file_exists($logPath) || !is_writable($logPath))) {
            $logPath = sys_get_temp_dir() . '/hinabi_mail.log';
        }

        $entry = sprintf(
            "[%s] TO: %s <%s> | SUBJECT: %s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $this->sanitizeHeader($toName),
            $this->sanitizeHeader($toEmail),
            $this->sanitizeHeader($subject),
            $body,
            str_repeat('-', 60)
        );

        if (@file_put_contents($logPath, $entry, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException("Unable to write to mail log file: {$logPath}");
        }
    }

    /**
     * Deliver message over SMTP with STARTTLS / SSL and AUTH LOGIN / PLAIN support.
     */
    private function sendViaSmtp(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody): void {
        $smtp = $this->config['smtp'] ?? [];
        $host = trim((string)($smtp['host'] ?? ''));
        $port = (int)($smtp['port'] ?? 587);
        $encryption = strtolower(trim((string)($smtp['encryption'] ?? 'tls')));
        $username = trim((string)($smtp['username'] ?? ''));
        $password = (string)($smtp['password'] ?? '');
        $timeout = max(5, (int)($smtp['timeout'] ?? 15));

        $fromAddress = trim((string)($this->config['from']['address'] ?? $username));
        $fromName = trim((string)($this->config['from']['name'] ?? 'Sweet Cookie Oven'));

        if ($host === '' || $port <= 0) {
            throw new RuntimeException('SMTP mail server is not configured. Set MAIL_HOST and MAIL_PORT in .env.');
        }

        $isLocalHost = in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true);
        if (!$isLocalHost && ($username === '' || $password === '')) {
            throw new RuntimeException('SMTP credentials are missing. Configure MAIL_USERNAME and MAIL_PASSWORD in .env.');
        }

        if ($fromAddress === '' || !filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid sender email address. Set MAIL_FROM_ADDRESS in .env.');
        }

        $toEmail = $this->sanitizeHeader(trim($toEmail));
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid recipient email address.');
        }

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
                'allow_self_signed'=> false,
            ],
        ]);

        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            throw new RuntimeException("Could not connect to SMTP server {$host}:{$port} ({$errstr}).");
        }

        stream_set_timeout($socket, $timeout);

        try {
            $this->expectResponse($socket, [220]);

            $clientHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';
            $ehloResp = $this->command($socket, "EHLO {$clientHost}", [250]);

            if ($encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                $cryptoEnabled = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($cryptoEnabled !== true) {
                    throw new RuntimeException('Failed to establish TLS encryption with the SMTP server.');
                }
                $ehloResp = $this->command($socket, "EHLO {$clientHost}", [250]);
            }

            if ($username !== '' || $password !== '') {
                $upperEhlo = strtoupper($ehloResp);
                if (str_contains($upperEhlo, 'LOGIN')) {
                    $this->command($socket, 'AUTH LOGIN', [334]);
                    $this->command($socket, base64_encode($username), [334]);
                    $this->command($socket, base64_encode($password), [235]);
                } else {
                    $authToken = base64_encode("\0{$username}\0{$password}");
                    $this->command($socket, "AUTH PLAIN {$authToken}", [235]);
                }
            }

            $this->command($socket, "MAIL FROM:<{$fromAddress}>", [250]);
            $this->command($socket, "RCPT TO:<{$toEmail}>", [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $message = $this->buildMimeMessage($fromAddress, $fromName, $toEmail, $toName, $subject, $htmlBody, $textBody);
            // Dot-stuff lines beginning with a period per RFC 5321
            $stuffed = preg_replace('/^\./m', '..', $message);
            $this->writeRaw($socket, $stuffed . "\r\n.\r\n");
            $this->expectResponse($socket, [250]);

            $this->command($socket, 'QUIT', [221, 250]);
        } finally {
            fclose($socket);
        }
    }

    /**
     * Build RFC 5322 multipart/alternative MIME email payload.
     */
    private function buildMimeMessage(
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody
    ): string {
        $boundary = 'hb_' . bin2hex(random_bytes(16));
        $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);
        $messageId = '<' . bin2hex(random_bytes(12)) . '@' . $domain . '>';

        $plain = $textBody !== '' ? $textBody : strip_tags($htmlBody);

        $headers = [
            'Date: ' . date('r'),
            'Message-ID: ' . $messageId,
            'From: ' . $this->formatAddress($fromEmail, $fromName),
            'To: ' . $this->formatAddress($toEmail, $toName),
            'Subject: ' . $this->encodeHeader($subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $parts = [
            "--{$boundary}",
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($plain), 76, "\r\n")),
            "--{$boundary}",
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($htmlBody), 76, "\r\n")),
            "--{$boundary}--",
        ];

        return implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $parts);
    }

    private function formatAddress(string $email, string $name): string {
        $cleanEmail = $this->sanitizeHeader($email);
        $cleanName = $this->sanitizeHeader(trim($name));

        if ($cleanName === '') {
            return "<{$cleanEmail}>";
        }

        return $this->encodeHeader($cleanName) . " <{$cleanEmail}>";
    }

    private function encodeHeader(string $value): string {
        $clean = $this->sanitizeHeader($value);
        if (preg_match('/[^\x20-\x7E]/', $clean)) {
            return '=?UTF-8?B?' . base64_encode($clean) . '?=';
        }
        return $clean;
    }

    private function sanitizeHeader(string $value): string {
        return str_replace(["\r", "\n"], '', $value);
    }

    private function command($socket, string $command, array $expectedCodes): string {
        $this->writeRaw($socket, $command . "\r\n");
        return $this->expectResponse($socket, $expectedCodes);
    }

    private function writeRaw($socket, string $data): void {
        $length = strlen($data);
        $written = 0;
        while ($written < $length) {
            $bytes = @fwrite($socket, substr($data, $written));
            if ($bytes === false || $bytes === 0) {
                throw new RuntimeException('Failed to write data to the SMTP server.');
            }
            $written += $bytes;
        }
    }

    private function expectResponse($socket, array $expectedCodes): string {
        $response = '';
        $code = 0;

        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) >= 3 && ctype_digit(substr($line, 0, 3))) {
                $code = (int)substr($line, 0, 3);
            }
            // Final line of SMTP reply has a space after the 3-digit status code
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        if ($response === '') {
            throw new RuntimeException('Empty response from SMTP server.');
        }

        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException('SMTP error (' . $code . '): ' . trim($response));
        }

        return $response;
    }
}
