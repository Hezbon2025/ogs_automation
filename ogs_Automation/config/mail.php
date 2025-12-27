<?php
// mail.php
return [
    // set to 'smtp' to use SMTP via PHPMailer; set to 'mail' to use PHP mail() (not recommended)
    'driver' => 'smtp',

    // SMTP settings (used when driver === 'smtp')
    'smtp' => [
        'host' => 'smtp.example.com',
        'port' => 587,
        'username' => 'smtp_user@example.com',
        'password' => 'your_smtp_password',
        'encryption' => 'tls', // 'tls' or 'ssl' or '' for none
        'from_email' => 'no-reply@yourdomain.go.ke',
        'from_name' => 'OGS ICT',
    ],

    // Fallback options
    'mail' => [
        'from_email' => 'no-reply@yourdomain.go.ke',
        'from_name' => 'OGS ICT',
    ],

    // Verbose logging to a file (optional). Set to false to disable.
    'log_file' => __DIR__ . '/../logs/mail.log',
];
