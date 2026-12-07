<?php
require '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namalengkap = trim($_POST['namalengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ulangipassword = $_POST['ulangipassword'] ?? '';
    $nohp = trim($_POST['nohp'] ?? '');


    // cek input
    if (
        $namalengkap === '' ||
        $email === '' ||
        $password === '' ||
        $ulangipassword === '' ||
        $nohp === ''
    ) {
        header("Location: registrasi.php?error=kosong");
        exit();
    }

    // cek kesamaan password
    if ($password !== $ulangipassword) {
        header("Location: registrasi.php?error=password");
        exit();
    }

    // cek email yang sudah ada
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT email FROM tbl_users WHERE email = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        header("Location: registrasi.php?error=email");
        exit();
    }

    // Simpan data pengguna
    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO tbl_users
        (namalengkap, email, password, ulangipassword, nohp)
        VALUES (?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sssss",
        $namalengkap,
        $email,
        $password,
        $ulangipassword,
        $nohp
    );

    if (mysqli_stmt_execute($stmt)) {
        header("Location: login.php?success=1");
        exit();
    } else {
        echo "Pendaftaran gagal: " . mysqli_error($koneksi);
    }
}

$authMode = 'register';
$alertType = '';
$alertMessage = '';

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'kosong') {
        $alertType = 'error';
        $alertMessage = 'Semua kolom wajib diisi.';
    } elseif ($_GET['error'] === 'password') {
        $alertType = 'error';
        $alertMessage = 'Konfirmasi password tidak cocok.';
    } elseif ($_GET['error'] === 'email') {
        $alertType = 'error';
        $alertMessage = 'Email ini sudah terdaftar. Silakan gunakan email lain.';
    }
}

require '../partials/auth_view.php';
