<?php

return [
    'mailer' => env('MAIL_MAILER', 'smtp'),

    'smtp' => [
        'host'       => env('MAIL_HOST', ''),
        'port'       => (int)env('MAIL_PORT', 587),
        'encryption' => strtolower((string)env('MAIL_ENCRYPTION', 'tls')),
        'username'   => env('MAIL_USERNAME', ''),
        'password'   => env('MAIL_PASSWORD', ''),
        'timeout'    => (int)env('MAIL_TIMEOUT', 15),
    ],

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', env('MAIL_USERNAME', '')),
        'name'    => env('MAIL_FROM_NAME', env('APP_NAME', 'Sweet Cookie Oven')),
    ],

    'otp' => [
        'expiry_minutes'   => max(1, (int)env('OTP_EXPIRY_MINUTES', 10)),
        'resend_cooldown'  => max(10, (int)env('OTP_RESEND_COOLDOWN_SECONDS', 60)),
        'max_attempts'     => max(1, (int)env('OTP_MAX_ATTEMPTS', 5)),
    ],

    'log_path' => dirname(__DIR__) . '/logs/mail.log',
];
