<?php
require '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ulangipassword = $_POST['ulangipassword'] ?? '';

    // cek input
    if (
        $email === '' ||
        $password === '' ||
        $ulangipassword === ''
    ) {
        header("Location: registrasi.php?error=kosong");
        exit();
    }

    // cek kesamaan password
    if ($password !== $ulangipassword) {
        header("Location: registrasi.php?error=password");
        exit();
    }

    // cek email admin yang sudah ada
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT email FROM tbl_admin WHERE email = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        header("Location: registrasi.php?error=email");
        exit();
    }

    // Simpan data admin
    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO tbl_admin (email, password)
         VALUES (?, ?)"
    );

    mysqli_stmt_bind_param($stmt, "ss", $email, $password);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: login.php?success=1");
        exit();
    } else {
        echo "Pendaftaran admin gagal: " . mysqli_error($koneksi);
    }
}

$authRole = 'admin';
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
        $alertMessage = 'Email admin ini sudah terdaftar. Silakan gunakan email lain.';
    }
}

require '../partials/auth_view.php';
