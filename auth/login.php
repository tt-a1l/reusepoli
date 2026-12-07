<?php
session_start();
require '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT email FROM tbl_users
         WHERE email = ? AND password = ?"
    );

    mysqli_stmt_bind_param($stmt, "ss", $email, $password);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $_SESSION['user'] = $email;

        // Login pengguna biasa
        header("Location: ../pages/beranda.php");
        exit();
    }

    header("Location: login.php?error=1");
    exit();
}

$authMode = 'login';
$alertType = '';
$alertMessage = '';

if (isset($_GET['error']) && $_GET['error'] == '1') {
    $alertType = 'error';
    $alertMessage = 'Email atau password salah. Silakan coba lagi.';
} elseif (isset($_GET['success']) && $_GET['success'] == '1') {
    $alertType = 'success';
    $alertMessage = 'Akun berhasil dibuat! Silakan masuk.';
}

require '../partials/auth_view.php';
