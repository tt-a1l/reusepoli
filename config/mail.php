<?php
/**
 * Konfigurasi pengiriman email untuk fitur Lupa Password ReUsePoli.
 *
 * Pilihan driver:
 * - 'smtp' : Kirim email melalui server SMTP (contoh: Gmail SMTP dengan App Password,
 *            Mailtrap, atau Mailpit lokal).
 * - 'mail' : Kirim email menggunakan fungsi mail() bawaan PHP / sendmail XAMPP.
 * - 'log'  : Simpan email ke file log lokal (untuk pengujian offline tanpa server SMTP).
 */
return [
    'driver' => 'smtp',
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'smtp_encryption' => 'tls', // 'tls' (port 587), 'ssl' (port 465), atau ''
    'smtp_username' => '',      // Isi dengan email SMTP (misal: emailanda@gmail.com)
    'smtp_password' => '',      // Isi dengan App Password SMTP
    'from_email' => 'no-reply@reusepoli.local',
    'from_name' => 'ReUsePoli Polibatam',
    'log_file' => __DIR__ . '/../logs/reset_password_emails.log',
];
