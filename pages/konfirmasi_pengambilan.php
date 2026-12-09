<?php
/**
 * Pemilik mengonfirmasi bahwa barangnya sudah diambil oleh pengaju terakhir.
 * - Hanya pemilik barang (login) yang boleh mengonfirmasi.
 * - Hanya mengisi tbl_checkout.dikonfirmasi_at; status barang tidak diubah.
 * - UPDATE bersyarat (dikonfirmasi_at IS NULL) mencegah konfirmasi & notifikasi ganda.
 */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../auth/cek_login.php';
require_once __DIR__ . '/../partials/notifikasi_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: barang_saya.php');
    exit;
}

$id_barang = (int) ($_POST['id_barang'] ?? 0);
$id_user   = id_user_login($koneksi);
$nama      = nama_pengguna_login($koneksi);

if ($id_barang <= 0 || $id_user <= 0 || $nama === '') {
    header('Location: barang_saya.php?error=invalid');
    exit;
}

try {
    // barang harus milik pengguna yang sedang login
    $stmt = mysqli_prepare($koneksi, "SELECT namabarang FROM tbl_barang WHERE id_barang = ? AND pemilik = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'is', $id_barang, $nama);
    mysqli_stmt_execute($stmt);
    $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$barang) {
        header('Location: barang_saya.php?error=gagal');
        exit;
    }

    // pengajuan terakhir untuk barang ini
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id_checkout, id_user FROM tbl_checkout
         WHERE id_barang = ? AND dikonfirmasi_at IS NULL
         ORDER BY id_checkout DESC LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'i', $id_barang);
    mysqli_stmt_execute($stmt);
    $co = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$co) {
        header('Location: barang_saya.php?error=gagal');
        exit;
    }

    $waktu = waktu_sekarang_wib();
    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE tbl_checkout SET dikonfirmasi_at = ?
         WHERE id_checkout = ? AND dikonfirmasi_at IS NULL"
    );
    mysqli_stmt_bind_param($stmt, 'si', $waktu, $co['id_checkout']);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) === 1) {
        notif_pengambilan_dikonfirmasi(
            $koneksi,
            (int) $co['id_checkout'],
            (int) $co['id_user'],
            $barang['namabarang'],
            $nama
        );
    }
} catch (Throwable $e) {
    header('Location: barang_saya.php?error=gagal');
    exit;
}

header('Location: barang_saya.php?ambil=ok');
exit;
