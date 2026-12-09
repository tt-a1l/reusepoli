<?php
session_start();
require '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT email, password FROM tbl_users
         WHERE email = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    $passwordValid = false;
    if ($user) {
        $storedPassword = (string) ($user['password'] ?? '');
        if (!empty(password_get_info($storedPassword)['algo'])) {
            $passwordValid = password_verify($password, $storedPassword);
        } else {
            $passwordValid = hash_equals($storedPassword, $password);
        }
    }

    if ($passwordValid) {
        $_SESSION['user'] = $user['email'];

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
} elseif (isset($_GET['reset']) && $_GET['reset'] === 'success') {
    $alertType = 'success';
    $alertMessage = 'Password berhasil direset! Silakan masuk dengan password baru.';
}

require '../partials/auth_view.php';
