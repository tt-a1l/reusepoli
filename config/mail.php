<?php
return [
    'driver' => 'smtp',
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_encryption' => 'tls',
    'smtp_username' => 'santosinurat52@gmail.com',
    'smtp_password' => 'vxzm ssfd ybpi wxrx',
    'from_email' => 'santosinurat52@gmail.com',
    'from_name' => 'ReUsePoli Polibatam ',
    'log_file' => __DIR__ . '/../logs/reset_password_emails.log',
];
$mail->addAddress($emailPengguna);