<?php
session_start();
require '../config/koneksi.php';
require '../partials/mail_helper.php';
require '../partials/password_reset_helper.php';

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['forgot_flash'] = [
            'type' => 'error',
            'message' => 'Masukkan alamat email yang valid.',
            'email' => $email,
        ];
        header('Location: lupa_password.php');
        exit();
    }

    $user = reset_cari_user_by_email($koneksi, $email);
    if (!$user) {
        $_SESSION['forgot_flash'] = [
            'type' => 'error',
            'message' => 'Email tidak terdaftar dalam sistem.',
            'email' => $email,
        ];
        header('Location: lupa_password.php');
        exit();
    }

    $tokenData = reset_buat_token($koneksi, (int) $user['id_user'], RESET_PASSWORD_EXPIRY_MINUTES);
    if (!$tokenData) {
        $_SESSION['forgot_flash'] = [
            'type' => 'error',
            'message' => 'Gagal memproses permintaan reset password. Pastikan tabel tbl_password_resets sudah tersedia.',
            'email' => $email,
        ];
        header('Location: lupa_password.php');
        exit();
    }

    $resetLink = reset_buat_url($tokenData['token']);
    $kirim = kirim_email_reset_password(
        (string) $user['email'],
        (string) $user['namalengkap'],
        $resetLink,
        RESET_PASSWORD_EXPIRY_MINUTES
    );

    if (!$kirim['ok']) {
        reset_hapus_token($koneksi, (int) $tokenData['id_reset']);
        $_SESSION['forgot_flash'] = [
            'type' => 'error',
            'message' => 'Gagal mengirim email reset password. ' . $kirim['error'],
            'email' => $email,
        ];
        header('Location: lupa_password.php');
        exit();
    }

    $_SESSION['forgot_flash'] = [
        'type' => 'success',
        'message' => 'Link reset password telah dikirim ke ' . $user['email'] . '. Tautan berlaku selama ' . RESET_PASSWORD_EXPIRY_MINUTES . ' menit.',
        'email' => '',
    ];
    header('Location: lupa_password.php');
    exit();
}

$flash = $_SESSION['forgot_flash'] ?? null;
unset($_SESSION['forgot_flash']);

$alertType = $flash['type'] ?? '';
$alertMessage = $flash['message'] ?? '';
$oldEmail = $flash['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Lupa Password - ReUsePoli</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="../style/style.css" />
    <link rel="stylesheet" href="../style/auth.css" />
</head>

<body>
    <div class="border-shell">
        <main class="auth-card" id="authCard"
            <?php if ($alertMessage !== ''): ?>
                data-toast-message="<?= $e($alertMessage) ?>"
                data-toast-type="<?= $e($alertType) ?>"
            <?php endif; ?>>
            <div class="curved-shape" aria-hidden="true"></div>
            <div class="curved-shape2" aria-hidden="true"></div>

            <section class="form-box login" aria-label="Lupa Password">
                <span class="eyebrow anim" style="--D:0; --S:17;">Pemulihan Akun</span>
                <h1 class="form-title anim" style="--D:1; --S:18;">Lupa Password</h1>
                <p class="auth-helper-copy anim" style="--D:1; --S:18;">
                    Masukkan email yang terdaftar pada akun ReUsePoli Anda untuk menerima link reset password.
                </p>

                <?php if ($alertMessage !== ''): ?>
                    <div class="auth-alert <?= $alertType === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?> anim"
                        style="--D:1; --S:18;"
                        role="<?= $alertType === 'success' ? 'status' : 'alert' ?>">
                        <?= $e($alertMessage) ?>
                    </div>
                <?php endif; ?>

                <form action="lupa_password.php" method="POST" id="form-lupa-password">
                    <div class="input-box anim" style="--D:2; --S:19;">
                        <input type="email" id="forgotEmail" name="email" placeholder=" " required
                            value="<?= $e($oldEmail) ?>" autocomplete="email" />
                        <label for="forgotEmail">Email Terdaftar</label>
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="4" width="20" height="16" rx="2" />
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                        </svg>
                    </div>

                    <button type="submit" class="btn-submit anim" style="--D:3; --S:20;">Kirim Link Reset</button>

                    <p class="switch-row anim" style="--D:4; --S:21;">
                        Sudah ingat password Anda?
                        <a href="login.php" class="switch-btn">Kembali ke Masuk</a>
                    </p>
                </form>
            </section>

            <aside class="info-content login">
                <span class="gold-badge anim" style="--D:0; --S:17;">ReUsePoli · Polibatam</span>
                <h2 class="gold-heading anim" style="--D:1; --S:18;">Reset<br /><em>Password!</em></h2>
                <p class="info-copy anim" style="--D:2; --S:19;">
                    Link reset password dikirim ke email terdaftar dan hanya berlaku selama <?= RESET_PASSWORD_EXPIRY_MINUTES ?> menit untuk satu kali pakai.
                </p>
            </aside>
        </main>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite">
        <span class="toast-dot" aria-hidden="true"></span>
        <span id="toastText"></span>
    </div>

    <script src="../script/auth.js"></script>
</body>

</html>
