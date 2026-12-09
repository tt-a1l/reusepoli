<?php
/**
 * ReUsePoli — Helper pengiriman email (SMTP murni PHP, PHP mail(), dan mode log lokal).
 */

function ambil_konfigurasi_mail(): array
{
    $configPath = __DIR__ . '/../config/mail.php';
    if (!file_exists($configPath)) {
        return [
            'driver' => 'mail',
            'from_email' => 'no-reply@reusepoli.local',
            'from_name' => 'ReUsePoli Polibatam',
        ];
    }

    $config = require $configPath;
    return is_array($config) ? $config : [];
}

function bersihkan_header_email(string $nilai): string
{
    return trim(str_replace(["\r", "\n"], '', $nilai));
}

function baca_respon_smtp($socket): array
{
    $respon = '';
    while (($baris = fgets($socket, 515)) !== false) {
        $respon .= $baris;
        if (isset($baris[3]) && $baris[3] === ' ') {
            break;
        }
    }

    $kode = (int) substr($respon, 0, 3);
    return [$kode, trim($respon)];
}

function kirim_perintah_smtp($socket, string $perintah, array $kodeDiharapkan): array
{
    fwrite($socket, $perintah . "\r\n");
    [$kode, $respon] = baca_respon_smtp($socket);

    if (!in_array($kode, $kodeDiharapkan, true)) {
        return [false, $respon !== '' ? $respon : 'Respon SMTP tidak sesuai.'];
    }

    return [true, $respon];
}

function kirim_via_smtp(
    array $config,
    string $tujuanEmail,
    string $subjek,
    string $htmlBody,
    string $textBody
): array {
    $host = trim((string) ($config['smtp_host'] ?? ''));
    $port = (int) ($config['smtp_port'] ?? 587);
    $enkripsi = strtolower(trim((string) ($config['smtp_encryption'] ?? 'tls')));
    $username = trim((string) ($config['smtp_username'] ?? ''));
    $password = (string) ($config['smtp_password'] ?? '');
    $fromEmail = bersihkan_header_email((string) ($config['from_email'] ?? $username));
    $fromName = bersihkan_header_email((string) ($config['from_name'] ?? 'ReUsePoli'));

    if ($host === '') {
        return ['ok' => false, 'error' => 'Host SMTP belum dikonfigurasi pada config/mail.php.'];
    }

    $isLocalTestServer = in_array(strtolower($host), ['localhost', '127.0.0.1'], true);
    if (!$isLocalTestServer && ($username === '' || $password === '')) {
        return [
            'ok' => false,
            'error' => 'Kredensial SMTP belum diisi pada config/mail.php.',
        ];
    }

    if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $fromEmail = filter_var($username, FILTER_VALIDATE_EMAIL) ? $username : 'no-reply@reusepoli.local';
    }

    $remote = ($enkripsi === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($remote, $errno, $errstr, 15);

    if (!$socket) {
        return ['ok' => false, 'error' => "Tidak dapat terhubung ke server SMTP ($errstr)."];
    }

    stream_set_timeout($socket, 15);

    [$kodeAwal, $pesanAwal] = baca_respon_smtp($socket);
    if ($kodeAwal !== 220) {
        fclose($socket);
        return ['ok' => false, 'error' => "Server SMTP menolak koneksi: $pesanAwal"];
    }

    $domainHelo = bersihkan_header_email($_SERVER['HTTP_HOST'] ?? 'localhost');
    if ($domainHelo === '') {
        $domainHelo = 'localhost';
    }

    [$ok, $err] = kirim_perintah_smtp($socket, "EHLO $domainHelo", [250]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'error' => "EHLO gagal: $err"];
    }

    if ($enkripsi === 'tls') {
        [$ok, $err] = kirim_perintah_smtp($socket, 'STARTTLS', [220]);
        if (!$ok) {
            fclose($socket);
            return ['ok' => false, 'error' => "STARTTLS gagal: $err"];
        }

        $cryptoOk = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($cryptoOk !== true) {
            fclose($socket);
            return ['ok' => false, 'error' => 'Gagal mengaktifkan enkripsi TLS ke server SMTP.'];
        }

        [$ok, $err] = kirim_perintah_smtp($socket, "EHLO $domainHelo", [250]);
        if (!$ok) {
            fclose($socket);
            return ['ok' => false, 'error' => "EHLO setelah TLS gagal: $err"];
        }
    }

    if ($username !== '') {
        [$ok, $err] = kirim_perintah_smtp($socket, 'AUTH LOGIN', [334]);
        if (!$ok) {
            fclose($socket);
            return ['ok' => false, 'error' => "AUTH LOGIN gagal: $err"];
        }

        [$ok, $err] = kirim_perintah_smtp($socket, base64_encode($username), [334]);
        if (!$ok) {
            fclose($socket);
            return ['ok' => false, 'error' => "Username SMTP ditolak: $err"];
        }

        [$ok, $err] = kirim_perintah_smtp($socket, base64_encode($password), [235]);
        if (!$ok) {
            fclose($socket);
            return ['ok' => false, 'error' => "Password SMTP ditolak: $err"];
        }
    }

    [$ok, $err] = kirim_perintah_smtp($socket, "MAIL FROM:<$fromEmail>", [250]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'error' => "MAIL FROM gagal: $err"];
    }

    $tujuanBersih = bersihkan_header_email($tujuanEmail);
    [$ok, $err] = kirim_perintah_smtp($socket, "RCPT TO:<$tujuanBersih>", [250, 251]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'error' => "RCPT TO gagal: $err"];
    }

    [$ok, $err] = kirim_perintah_smtp($socket, 'DATA', [354]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'error' => "DATA gagal: $err"];
    }

    $boundary = 'bnd_' . bin2hex(random_bytes(12));
    $encodedSubject = '=?UTF-8?B?' . base64_encode(bersihkan_header_email($subjek)) . '?=';
    $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

    $headers = [
        'Date: ' . date('r'),
        "From: $encodedFromName <$fromEmail>",
        "To: <$tujuanBersih>",
        "Subject: $encodedSubject",
        'MIME-Version: 1.0',
        "Content-Type: multipart/alternative; boundary=\"$boundary\"",
    ];

    $pesan = implode("\r\n", $headers) . "\r\n\r\n"
        . "--$boundary\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($textBody)) . "\r\n"
        . "--$boundary\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($htmlBody)) . "\r\n"
        . "--$boundary--\r\n";

    // Dot-stuffing sesuai RFC 5321
    $pesan = preg_replace('/^\./m', '..', str_replace("\r\n.", "\r\n..", $pesan));

    fwrite($socket, $pesan . "\r\n.\r\n");
    [$kodeData, $responData] = baca_respon_smtp($socket);
    kirim_perintah_smtp($socket, 'QUIT', [221]);
    fclose($socket);

    if ($kodeData !== 250) {
        return ['ok' => false, 'error' => "Pengiriman email SMTP gagal: $responData"];
    }

    return ['ok' => true, 'error' => ''];
}

function kirim_email_reset_password(
    string $tujuanEmail,
    string $namaLengkap,
    string $resetLink,
    int $menitBerlaku
): array {
    $config = ambil_konfigurasi_mail();
    $driver = strtolower(trim((string) ($config['driver'] ?? 'smtp')));
    $subjek = 'Reset Password Akun ReUsePoli';

    $namaAman = htmlspecialchars($namaLengkap !== '' ? $namaLengkap : 'Pengguna ReUsePoli', ENT_QUOTES, 'UTF-8');
    $linkAman = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');

    $textBody = "Halo {$namaLengkap},\n\n"
        . "Kami menerima permintaan untuk mereset password akun ReUsePoli Anda.\n"
        . "Buka tautan berikut untuk membuat password baru (berlaku {$menitBerlaku} menit dan hanya dapat digunakan satu kali):\n"
        . "{$resetLink}\n\n"
        . "Jika Anda tidak merasa mengajukan reset password, abaikan email ini.\n";

    $htmlBody = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"></head>'
        . '<body style="margin:0;padding:24px;background:#F6F5ED;font-family:Segoe UI,Arial,sans-serif;color:#1B2616;">'
        . '<div style="max-width:560px;margin:0 auto;background:#FFFFFF;border:1px solid #E2E4D7;border-radius:16px;overflow:hidden;">'
        . '<div style="background:#2A4B1E;padding:24px 28px;border-bottom:3px solid #FFBF1F;">'
        . '<div style="display:inline-block;padding:4px 10px;border-radius:999px;background:rgba(255,191,31,0.16);color:#FFBF1F;font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;">ReUsePoli · Polibatam</div>'
        . '<h1 style="margin:12px 0 0;color:#FFFFFF;font-size:22px;line-height:1.3;">Permintaan Reset Password</h1>'
        . '</div>'
        . '<div style="padding:26px 28px;font-size:14.5px;line-height:1.65;">'
        . "<p style=\"margin:0 0 14px;\">Halo <strong>{$namaAman}</strong>,</p>"
        . '<p style="margin:0 0 18px;">Kami menerima permintaan untuk mengatur ulang password akun ReUsePoli Anda. Klik tombol di bawah ini untuk membuat password baru:</p>'
        . "<p style=\"margin:0 0 22px;\"><a href=\"{$linkAman}\" style=\"display:inline-block;padding:12px 24px;border-radius:999px;background:#FFBF1F;color:#14260F;font-weight:700;text-decoration:none;\">Reset Password Sekarang</a></p>"
        . "<p style=\"margin:0 0 12px;font-size:13px;color:#62705A;\">Tautan ini berlaku selama <strong>{$menitBerlaku} menit</strong> dan hanya dapat digunakan <strong>satu kali</strong>.</p>"
        . '<p style="margin:0 0 12px;font-size:13px;color:#62705A;">Jika tombol tidak berfungsi, salin dan tempel tautan berikut ke browser Anda:</p>'
        . "<p style=\"margin:0 0 18px;word-break:break-all;font-size:12.5px;background:#F0F5EA;padding:10px 12px;border-radius:8px;color:#1D3815;\">{$linkAman}</p>"
        . '<p style="margin:0;font-size:12.5px;color:#62705A;">Jika Anda tidak meminta reset password, abaikan email ini. Password akun Anda tidak akan berubah.</p>'
        . '</div></div></body></html>';

    if ($driver === 'log') {
        $logFile = (string) ($config['log_file'] ?? (__DIR__ . '/../logs/reset_password_emails.log'));
        $logDir = dirname($logFile);
        if (!is_dir($logDir) && !@mkdir($logDir, 0775, true)) {
            return ['ok' => false, 'error' => 'Gagal membuat folder log email.'];
        }

        $entri = "========================================\n"
            . 'Waktu   : ' . date('Y-m-d H:i:s') . "\n"
            . "Kepada  : {$tujuanEmail}\n"
            . "Subjek  : {$subjek}\n"
            . "Link    : {$resetLink}\n"
            . "========================================\n\n";

        if (@file_put_contents($logFile, $entri, FILE_APPEND | LOCK_EX) === false) {
            return ['ok' => false, 'error' => 'Gagal menulis log email reset password.'];
        }

        return ['ok' => true, 'error' => ''];
    }

    if ($driver === 'smtp') {
        return kirim_via_smtp($config, $tujuanEmail, $subjek, $htmlBody, $textBody);
    }

    // Driver 'mail' (PHP mail() / XAMPP sendmail)
    $fromEmail = bersihkan_header_email((string) ($config['from_email'] ?? 'no-reply@reusepoli.local'));
    $fromName = bersihkan_header_email((string) ($config['from_name'] ?? 'ReUsePoli Polibatam'));
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subjek) . '?=';
    $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        "From: $encodedFromName <$fromEmail>",
    ]);

    $terkirim = @mail(bersihkan_header_email($tujuanEmail), $encodedSubject, $htmlBody, $headers);
    if (!$terkirim) {
        return ['ok' => false, 'error' => 'Fungsi mail() PHP gagal mengirim email. Periksa konfigurasi sendmail atau SMTP.'];
    }

    return ['ok' => true, 'error' => ''];
}
