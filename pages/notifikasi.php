<?php
/**
 * Endpoint Flyout Notification (khusus pengguna yang sudah login).
 *
 *  GET  ?aksi=daftar        -> JSON {unread, html}  (isi flyout)
 *  GET  ?aksi=hitung        -> JSON {unread}        (angka badge)
 *  GET  ?aksi=buka&id=N     -> tandai dibaca lalu arahkan ke halaman terkait
 *  POST aksi=baca_semua     -> JSON {ok, unread}    (tandai semua dibaca)
 *
 * Setiap query dibatasi id_user akun yang sedang login, sehingga pengguna
 * tidak dapat membaca atau mengubah notifikasi milik akun lain.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../partials/notifikasi_helper.php';

function notif_json(array $data, int $kode = 200): void
{
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$aksi = $_GET['aksi'] ?? ($_POST['aksi'] ?? '');

if (!isset($_SESSION['user'])) {
    if ($aksi === 'buka') {
        header('Location: ../auth/login.php');
        exit;
    }
    notif_json(['ok' => false, 'pesan' => 'Belum login'], 401);
}

$id_user = id_user_login($koneksi);
if ($id_user <= 0) {
    if ($aksi === 'buka') {
        header('Location: ../auth/login.php');
        exit;
    }
    notif_json(['ok' => false, 'pesan' => 'Akun tidak ditemukan'], 401);
}

if ($aksi === 'daftar' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    notif_sinkron_kuota_bulanan($koneksi, $id_user);

    notif_json([
        'ok'     => true,
        'unread' => notif_jumlah_belum_dibaca($koneksi, $id_user),
        'html'   => notif_render_daftar(notif_ambil($koneksi, $id_user)),
    ]);
}

if ($aksi === 'hitung' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    notif_json(['ok' => true, 'unread' => notif_jumlah_belum_dibaca($koneksi, $id_user)]);
}

if ($aksi === 'buka' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $tautan = notif_buka($koneksi, $id_user, (int) ($_GET['id'] ?? 0));
    header('Location: ' . notif_tautan_aman($tautan));
    exit;
}

if ($aksi === 'baca_semua' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // hanya permintaan dari JavaScript aplikasi (formulir lintas situs tidak membawa header ini)
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch') {
        notif_json(['ok' => false, 'pesan' => 'Permintaan tidak valid'], 400);
    }
    $ok = notif_tandai_semua_dibaca($koneksi, $id_user);
    notif_json(['ok' => $ok, 'unread' => notif_jumlah_belum_dibaca($koneksi, $id_user)]);
}

notif_json(['ok' => false, 'pesan' => 'Aksi tidak dikenal'], 400);
