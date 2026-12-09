<?php
session_start();
require '../config/koneksi.php';
require '../partials/password_reset_helper.php';

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = trim((string) ($_POST['token'] ?? ''));
    $passwordBaru = (string) ($_POST['password'] ?? '');
    $konfirmasiPassword = (string) ($_POST['konfirmasi_password'] ?? '');

    if ($passwordBaru === '' || $konfirmasiPassword === '') {
        $_SESSION['reset_flash'] = [
            'type' => 'error',
            'message' => 'Semua kolom password wajib diisi.',
        ];
        header('Location: reset_password.php?token=' . urlencode($token));
        exit();
    }

    if (mb_strlen($passwordBaru) < RESET_PASSWORD_MIN_LENGTH) {
        $_SESSION['reset_flash'] = [
            'type' => 'error',
            'message' => 'Password baru minimal ' . RESET_PASSWORD_MIN_LENGTH . ' karakter.',
        ];
        header('Location: reset_password.php?token=' . urlencode($token));
        exit();
    }

    if ($passwordBaru !== $konfirmasiPassword) {
        $_SESSION['reset_flash'] = [
            'type' => 'error',
            'message' => 'Konfirmasi password baru tidak cocok.',
        ];
        header('Location: reset_password.php?token=' . urlencode($token));
        exit();
    }

    $hasil = reset_simpan_password_baru($koneksi, $token, $passwordBaru);
    if (!$hasil['ok']) {
        $_SESSION['reset_flash'] = [
            'type' => 'error',
            'message' => $hasil['message'],
        ];
        header('Location: reset_password.php?token=' . urlencode($token));
        exit();
    }

    header('Location: login.php?reset=success');
    exit();
}

$token = trim((string) ($_GET['token'] ?? ''));
$validasi = reset_validasi_token($koneksi, $token);

$flash = $_SESSION['reset_flash'] ?? null;
unset($_SESSION['reset_flash']);

$alertType = $flash['type'] ?? '';
$alertMessage = $flash['message'] ?? '';

if ($alertMessage === '' && !$validasi['valid']) {
    $alertType = 'error';
    $alertMessage = $validasi['message'];
}

$tokenValid = $validasi['valid'];
$userEmail = $validasi['data']['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Reset Password - ReUsePoli</title>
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

            <section class="form-box login" aria-label="Buat Password Baru">
                <span class="eyebrow anim" style="--D:0; --S:17;">Pemulihan Akun</span>
                <h1 class="form-title anim" style="--D:1; --S:18;">Buat Password Baru</h1>

                <?php if ($tokenValid && $userEmail !== ''): ?>
                    <p class="auth-helper-copy anim" style="--D:1; --S:18;">
                        Atur password baru untuk akun <strong><?= $e($userEmail) ?></strong>.
                    </p>
                <?php endif; ?>

                <?php if ($alertMessage !== ''): ?>
                    <div class="auth-alert <?= $alertType === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?> anim"
                        style="--D:1; --S:18;"
                        role="<?= $alertType === 'success' ? 'status' : 'alert' ?>">
                        <?= $e($alertMessage) ?>
                    </div>
                <?php endif; ?>

                <?php if ($tokenValid): ?>
                    <form action="reset_password.php" method="POST" id="form-reset-password">
                        <input type="hidden" name="token" value="<?= $e($token) ?>" />

                        <div class="input-box anim" style="--D:2; --S:19;">
                            <input type="password" id="passwordBaru" name="password" placeholder=" "
                                minlength="<?= RESET_PASSWORD_MIN_LENGTH ?>" required autocomplete="new-password" />
                            <label for="passwordBaru">Password Baru (min. <?= RESET_PASSWORD_MIN_LENGTH ?> karakter)</label>
                            <button type="button" class="toggle-pw" data-target="passwordBaru"
                                aria-label="Tampilkan password" aria-pressed="false">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>

                        <div class="input-box anim" style="--D:3; --S:20;">
                            <input type="password" id="konfirmasiPasswordBaru" name="konfirmasi_password" placeholder=" "
                                minlength="<?= RESET_PASSWORD_MIN_LENGTH ?>" required autocomplete="new-password" />
                            <label for="konfirmasiPasswordBaru">Konfirmasi Password Baru</label>
                            <button type="button" class="toggle-pw" data-target="konfirmasiPasswordBaru"
                                aria-label="Tampilkan password" aria-pressed="false">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>

                        <p id="pesanResetPassword" class="pw-msg anim" style="--D:3; --S:20;" role="alert"></p>

                        <button type="submit" class="btn-submit anim" style="--D:4; --S:21;">Simpan Password Baru</button>

                        <p class="switch-row anim" style="--D:5; --S:22;">
                            Kembali ke halaman
                            <a href="login.php" class="switch-btn">Masuk</a>
                        </p>
                    </form>
                <?php else: ?>
                    <a href="lupa_password.php" class="btn-submit anim"
                        style="--D:2; --S:19; display:flex; align-items:center; justify-content:center;">
                        Minta Link Reset Baru
                    </a>
                    <p class="switch-row anim" style="--D:3; --S:20;">
                        Atau kembali ke
                        <a href="login.php" class="switch-btn">Halaman Masuk</a>
                    </p>
                <?php endif; ?>
            </section>

            <aside class="info-content login">
                <span class="gold-badge anim" style="--D:0; --S:17;">ReUsePoli · Polibatam</span>
                <h2 class="gold-heading anim" style="--D:1; --S:18;">Password<br /><em>Baru!</em></h2>
                <p class="info-copy anim" style="--D:2; --S:19;">
                    Gunakan password yang kuat minimal <?= RESET_PASSWORD_MIN_LENGTH ?> karakter dan mudah Anda ingat.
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
