<?php
const RESET_PASSWORD_EXPIRY_MINUTES = 60;
const RESET_PASSWORD_MIN_LENGTH = 8;

function reset_zona_wib(): DateTimeZone
{
    return new DateTimeZone('Asia/Jakarta');
}

function reset_waktu_wib(?string $modifikasi = null): string
{
    $waktu = new DateTime('now', reset_zona_wib());
    if ($modifikasi !== null && $modifikasi !== '') {
        $waktu->modify($modifikasi);
    }

    return $waktu->format('Y-m-d H:i:s');
}

function reset_cari_user_by_email(mysqli $koneksi, string $email): ?array
{
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id_civitas, namalengkap, email FROM civitas WHERE email = ? LIMIT 1"
    );
    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return $user ?: null;
}

function reset_buat_token(mysqli $koneksi, int $idUser, int $expiryMinutes): ?array
{
    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = reset_waktu_wib("+$expiryMinutes minutes");

    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO password_reset (id_civitas, token_hash, berakhir_pada, dibuat_pada) VALUES (?, ?, ?, ?)"
    );
    if (!$stmt) {
        return null;
    }

    $dibuatPada = reset_waktu_wib();
    mysqli_stmt_bind_param($stmt, 'isss', $idUser, $tokenHash, $expiresAt, $dibuatPada);
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return null;
    }

    $idReset = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);

    return [
        'id_reset' => $idReset,
        'token' => $rawToken,
        'expires_at' => $expiresAt,
    ];
}


function reset_hapus_token(mysqli $koneksi, int $idReset): void
{
    $stmt = mysqli_prepare($koneksi, "DELETE FROM password_reset WHERE id_reset = ?");
    if (!$stmt) {
        return;
    }
    mysqli_stmt_bind_param($stmt, 'i', $idReset);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function reset_validasi_token(mysqli $koneksi, string $rawToken): array
{
    $rawToken = trim($rawToken);
    if ($rawToken === '' || !ctype_xdigit($rawToken) || strlen($rawToken) !== 64) {
        return [
            'valid' => false,
            'reason' => 'invalid',
            'message' => 'Link reset password tidak valid.',
            'data' => null,
        ];
    }

    $tokenHash = hash('sha256', $rawToken);
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT r.id_reset, r.id_civitas, r.berakhir_pada, r.digunakan_pada, u.email, u.namalengkap
         FROM password_reset r
         JOIN civitas u ON u.id_civitas = r.id_civitas
         WHERE r.token_hash = ?
         LIMIT 1"
    );

    if (!$stmt) {
        return [
            'valid' => false,
            'reason' => 'error',
            'message' => 'Gagal memvalidasi link reset password. Pastikan tabel password_reset sudah dibuat.',
            'data' => null,
        ];
    }

    mysqli_stmt_bind_param($stmt, 's', $tokenHash);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        return [
            'valid' => false,
            'reason' => 'invalid',
            'message' => 'Link reset password tidak ditemukan atau tidak valid.',
            'data' => null,
        ];
    }

    if ($row['digunakan_pada'] !== null) {
        return [
            'valid' => false,
            'reason' => 'used',
            'message' => 'Link reset password sudah pernah digunakan. Silakan ajukan permintaan reset baru.',
            'data' => null,
        ];
    }

    $sekarang = reset_waktu_wib();
    if ($row['berakhir_pada'] < $sekarang) {
        return [
            'valid' => false,
            'reason' => 'expired',
            'message' => 'Link reset password sudah kedaluwarsa. Silakan ajukan permintaan reset baru.',
            'data' => null,
        ];
    }

    return [
        'valid' => true,
        'reason' => 'ok',
        'message' => '',
        'data' => $row,
    ];
}

function reset_simpan_password_baru(mysqli $koneksi, string $rawToken, string $passwordBaru): array
{
    $rawToken = trim($rawToken);
    if ($rawToken === '' || !ctype_xdigit($rawToken) || strlen($rawToken) !== 64) {
        return ['ok' => false, 'reason' => 'invalid', 'message' => 'Link reset password tidak valid.'];
    }

    $tokenHash = hash('sha256', $rawToken);
    $sekarang = reset_waktu_wib();
    $passwordHash = password_hash($passwordBaru, PASSWORD_DEFAULT);

    mysqli_begin_transaction($koneksi);

    try {
        $stmtSelect = mysqli_prepare(
            $koneksi,
            "SELECT id_reset, id_civitas, berakhir_pada, digunakan_pada
             FROM password_reset
             WHERE token_hash = ?
             LIMIT 1
             FOR UPDATE"
        );
        if (!$stmtSelect) {
            throw new RuntimeException('Gagal memeriksa token reset password.');
        }

        mysqli_stmt_bind_param($stmtSelect, 's', $tokenHash);
        mysqli_stmt_execute($stmtSelect);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSelect));
        mysqli_stmt_close($stmtSelect);

        if (!$row) {
            mysqli_rollback($koneksi);
            return ['ok' => false, 'reason' => 'invalid', 'message' => 'Link reset password tidak valid.'];
        }

        if ($row['digunakan_pada'] !== null) {
            mysqli_rollback($koneksi);
            return [
                'ok' => false,
                'reason' => 'used',
                'message' => 'Link reset password sudah pernah digunakan. Silakan ajukan permintaan reset baru.',
            ];
        }

        if ($row['berakhir_pada'] < $sekarang) {
            mysqli_rollback($koneksi);
            return [
                'ok' => false,
                'reason' => 'expired',
                'message' => 'Link reset password sudah kedaluwarsa. Silakan ajukan permintaan reset baru.',
            ];
        }

        $idUser = (int) $row['id_civitas'];
        $idReset = (int) $row['id_reset'];

        $stmtUser = mysqli_prepare(
            $koneksi,
            "UPDATE civitas SET password = ?, ulangipassword = ? WHERE id_civitas = ?"
        );
        if (!$stmtUser) {
            throw new RuntimeException('Gagal menyiapkan pembaruan password pengguna.');
        }

        mysqli_stmt_bind_param($stmtUser, 'ssi', $passwordHash, $passwordHash, $idUser);
        if (!mysqli_stmt_execute($stmtUser)) {
            mysqli_stmt_close($stmtUser);
            throw new RuntimeException('Gagal memperbarui password pengguna.');
        }
        mysqli_stmt_close($stmtUser);

        $stmtUsed = mysqli_prepare(
            $koneksi,
            "UPDATE password_reset SET digunakan_pada = ? WHERE id_reset = ?"
        );
        if (!$stmtUsed) {
            throw new RuntimeException('Gagal menandai token telah digunakan.');
        }

        mysqli_stmt_bind_param($stmtUsed, 'si', $sekarang, $idReset);
        if (!mysqli_stmt_execute($stmtUsed)) {
            mysqli_stmt_close($stmtUsed);
            throw new RuntimeException('Gagal menandai token telah digunakan.');
        }
        mysqli_stmt_close($stmtUsed);

        mysqli_commit($koneksi);

        return ['ok' => true, 'reason' => 'ok', 'message' => 'Password berhasil diperbarui.'];
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        return ['ok' => false, 'reason' => 'error', 'message' => 'Terjadi kesalahan saat menyimpan password baru.'];
    }
}

function reset_buat_url(string $rawToken): string
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/reusepoli/auth/lupa_password.php');
    $baseDir = rtrim(str_replace('\\', '/', $scriptDir), '/');

    return $scheme . '://' . $host . $baseDir . '/reset_password.php?token=' . urlencode($rawToken);
}
