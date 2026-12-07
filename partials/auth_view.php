<?php
$isAdmin = ($authRole ?? 'user') === 'admin';
$isRegister = ($authMode ?? 'login') === 'register';
$pageTitle = $isAdmin
    ? ($isRegister ? 'Daftar Admin - ReUsePoli' : 'Login Admin - ReUsePoli')
    : ($isRegister ? 'Daftar - ReUsePoli' : 'Masuk - ReUsePoli');
$alertType = $alertType ?? '';
$alertMessage = $alertMessage ?? '';

$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

$loginEyebrow = $isAdmin ? 'Panel Administrator' : 'Akses Anggota';
$loginTitle = $isAdmin ? 'Masuk Admin' : 'Masuk';
$loginEmailLabel = $isAdmin ? 'Email Admin' : 'Email';
$loginSubmitLabel = $isAdmin ? 'Masuk sebagai Admin' : 'Masuk';
$loginSwitchPrompt = $isAdmin ? 'Belum punya akun admin?' : 'Belum punya akun?';
$loginSwitchCta = $isAdmin ? 'Daftar Admin' : 'Daftar Sekarang';
$loginBadge = $isAdmin ? 'ReUsePoli · Admin' : 'ReUsePoli · Polibatam';
$loginHeading = $isAdmin ? 'Panel<br /><em>Admin!</em>' : 'Selamat<br /><em>Kembali!</em>';
$loginCopy = $isAdmin
    ? 'Kelola barang yang dibagikan, pantau ketersediaan, dan jaga katalog kampus tetap rapi.'
    : 'Platform berbagi barang layak pakai antar civitas Politeknik Negeri Batam. Gratis dan saling membantu.';

$regEyebrow = $isAdmin ? 'Registrasi Administrator' : 'Keanggotaan Baru';
$regTitle = $isAdmin ? 'Daftar Admin' : 'Daftar';
$regEmailLabel = $isAdmin ? 'Email Admin' : 'Email';
$regSubmitLabel = $isAdmin ? 'Daftar Admin' : 'Daftar Sekarang';
$regSwitchPrompt = $isAdmin ? 'Sudah punya akun admin?' : 'Sudah punya akun?';
$regSwitchCta = 'Masuk di sini';
$regBadge = $isAdmin ? 'ReUsePoli · Admin' : 'ReUsePoli · Polibatam';
$regHeading = $isAdmin ? 'Admin<br /><em>Baru!</em>' : 'Selamat<br /><em>Datang!</em>';
$regCopy = $isAdmin
    ? 'Buat akun administrator ReUsePoli untuk membantu pengelolaan katalog dan data pengguna.'
    : 'Bergabung gratis bersama civitas kampus untuk berbagi dan menemukan barang bekas layak pakai.';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="../style/auth.css" />
</head>

<body>
    <div class="border-shell">
        <main class="auth-card<?= $isRegister ? ' active' : '' ?>" id="authCard"
            <?php if ($alertMessage !== ''): ?>
                data-toast-message="<?= $e($alertMessage) ?>"
                data-toast-type="<?= $e($alertType) ?>"
            <?php endif; ?>>
            <div class="curved-shape" aria-hidden="true"></div>
            <div class="curved-shape2" aria-hidden="true"></div>

            <section class="form-box login" aria-label="<?= $e($loginTitle) ?>"<?= $isRegister ? ' inert' : '' ?>>
                <span class="eyebrow anim" style="--D:0; --S:17;"><?= $e($loginEyebrow) ?></span>
                <h1 class="form-title anim" style="--D:1; --S:18;"><?= $e($loginTitle) ?></h1>

                <?php if (!$isRegister && $alertMessage !== ''): ?>
                    <div class="auth-alert <?= $alertType === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?> anim"
                        style="--D:1; --S:18;"
                        role="<?= $alertType === 'success' ? 'status' : 'alert' ?>">
                        <?= $e($alertMessage) ?>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST" id="loginForm">
                    <div class="input-box anim" style="--D:2; --S:19;">
                        <input type="email" id="loginEmail" name="email" placeholder=" " required
                            autocomplete="<?= $isAdmin ? 'username' : 'email' ?>" />
                        <label for="loginEmail"><?= $e($loginEmailLabel) ?></label>
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="4" width="20" height="16" rx="2" />
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                        </svg>
                    </div>

                    <div class="input-box anim" style="--D:3; --S:20;">
                        <input type="password" id="loginPassword" name="password" placeholder=" " required
                            autocomplete="current-password" />
                        <label for="loginPassword">Password</label>
                        <button type="button" class="toggle-pw" data-target="loginPassword"
                            aria-label="Tampilkan password" aria-pressed="false">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                        </button>
                    </div>

                    <button type="submit" class="btn-submit anim" style="--D:4; --S:21;"><?= $e($loginSubmitLabel) ?></button>

                    <p class="switch-row anim" style="--D:5; --S:22;">
                        <?= $e($loginSwitchPrompt) ?>
                        <a href="registrasi.php" class="switch-btn" id="toRegister"><?= $e($loginSwitchCta) ?></a>
                    </p>
                </form>
            </section>

            <aside class="info-content login" aria-hidden="<?= $isRegister ? 'true' : 'false' ?>">
                <span class="gold-badge anim" style="--D:0; --S:17;"><?= $e($loginBadge) ?></span>
                <h2 class="gold-heading anim" style="--D:1; --S:18;"><?= $loginHeading ?></h2>
                <p class="info-copy anim" style="--D:2; --S:19;"><?= $e($loginCopy) ?></p>
            </aside>

            <section class="form-box register" aria-label="<?= $e($regTitle) ?>"<?= $isRegister ? '' : ' inert' ?>>
                <span class="eyebrow anim" style="--D:17; --S:0;"><?= $e($regEyebrow) ?></span>
                <h1 class="form-title anim" style="--D:18; --S:1;"><?= $e($regTitle) ?></h1>

                <?php if ($isRegister && $alertMessage !== ''): ?>
                    <div class="auth-alert <?= $alertType === 'success' ? 'auth-alert-success' : 'auth-alert-error' ?> anim"
                        style="--D:18; --S:1;"
                        role="<?= $alertType === 'success' ? 'status' : 'alert' ?>">
                        <?= $e($alertMessage) ?>
                    </div>
                <?php endif; ?>

                <form action="registrasi.php" method="POST" id="form-registrasi">
                    <?php if (!$isAdmin): ?>
                        <div class="input-box anim" style="--D:19; --S:2;">
                            <input type="text" id="namalengkap" name="namalengkap" placeholder=" " required
                                autocomplete="name" />
                            <label for="namalengkap">Nama Lengkap</label>
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 21a8 8 0 0 0-16 0" />
                                <circle cx="12" cy="7" r="4" />
                            </svg>
                        </div>
                    <?php endif; ?>

                    <div class="input-box anim" style="--D:<?= $isAdmin ? '19' : '20' ?>; --S:<?= $isAdmin ? '2' : '3' ?>;">
                        <input type="email" id="regEmail" name="email" placeholder=" " required autocomplete="email" />
                        <label for="regEmail"><?= $e($regEmailLabel) ?></label>
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="4" width="20" height="16" rx="2" />
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                        </svg>
                    </div>

                    <?php if (!$isAdmin): ?>
                        <div class="input-box anim" style="--D:21; --S:4;">
                            <input type="text" id="nohp" name="nohp" placeholder=" " required autocomplete="tel" />
                            <label for="nohp">Nomor WhatsApp Aktif</label>
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path
                                    d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                            </svg>
                        </div>
                    <?php endif; ?>

                    <div class="input-box anim" style="--D:<?= $isAdmin ? '20' : '22' ?>; --S:<?= $isAdmin ? '3' : '5' ?>;">
                        <input type="password" id="password" name="password" placeholder=" " minlength="8" required
                            autocomplete="new-password" />
                        <label for="password">Password (min. 8 karakter)</label>
                        <button type="button" class="toggle-pw" data-target="password"
                            aria-label="Tampilkan password" aria-pressed="false">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                        </button>
                    </div>

                    <div class="input-box anim" style="--D:<?= $isAdmin ? '21' : '23' ?>; --S:<?= $isAdmin ? '4' : '6' ?>;">
                        <input type="password" id="ulangipassword" name="ulangipassword" placeholder=" " minlength="8"
                            required autocomplete="new-password" />
                        <label for="ulangipassword">Konfirmasi Password</label>
                        <button type="button" class="toggle-pw" data-target="ulangipassword"
                            aria-label="Tampilkan password" aria-pressed="false">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                        </button>
                    </div>

                    <p id="pesanPassword" class="pw-msg anim" style="--D:<?= $isAdmin ? '21' : '23' ?>; --S:<?= $isAdmin ? '4' : '6' ?>;" role="alert"></p>

                    <button type="submit" class="btn-submit anim" style="--D:<?= $isAdmin ? '22' : '24' ?>; --S:<?= $isAdmin ? '5' : '7' ?>;"><?= $e($regSubmitLabel) ?></button>

                    <p class="switch-row anim" style="--D:<?= $isAdmin ? '23' : '25' ?>; --S:<?= $isAdmin ? '6' : '8' ?>;">
                        <?= $e($regSwitchPrompt) ?>
                        <a href="login.php" class="switch-btn" id="toLogin"><?= $e($regSwitchCta) ?></a>
                    </p>
                </form>
            </section>

            <aside class="info-content register" aria-hidden="<?= $isRegister ? 'false' : 'true' ?>">
                <span class="gold-badge anim" style="--D:17; --S:0;"><?= $e($regBadge) ?></span>
                <h2 class="gold-heading anim" style="--D:18; --S:1;"><?= $regHeading ?></h2>
                <p class="info-copy anim" style="--D:19; --S:2;"><?= $e($regCopy) ?></p>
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
