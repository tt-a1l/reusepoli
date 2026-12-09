<?php
/**
 * Proses checkout barang.
 * - Hanya menerima POST dari pengguna yang sudah login.
 * - Semua pengecekan dan penyimpanan dilakukan dalam satu transaksi database.
 * - Baris user dan baris barang dikunci (FOR UPDATE) agar tidak terjadi
 *   checkout ganda atau kuota terlewati saat dua permintaan datang bersamaan.
 */
require '../config/koneksi.php';
require_once __DIR__ . '/../auth/cek_login.php';
require_once __DIR__ . '/../partials/checkout_helper.php';
require_once __DIR__ . '/../partials/notifikasi_helper.php';

function kembali_ke_detail(int $id_barang, string $hasil): void
{
    // pengajuan yang tidak berhasil diproses diberitahukan ke pengaju (transaksi sudah di-rollback)
    global $koneksi, $id_user;
    if (isset($id_user) && in_array($hasil, ['tidak_tersedia', 'kuota_habis', 'gagal'], true)) {
        notif_checkout_gagal($koneksi, (int) $id_user, $id_barang, $hasil);
    }

    header("Location: detail_barang.php?id=$id_barang&checkout=$hasil");
    exit;
}

// pastikan data dikirim melalui form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: beranda.php');
    exit;
}

$id_barang = (int) ($_POST['id_barang'] ?? 0);

if ($id_barang <= 0) {
    header('Location: beranda.php');
    exit;
}

$id_user = id_user_login($koneksi);

if ($id_user <= 0) {
    header('Location: ../auth/login.php');
    exit;
}

try {
    mysqli_begin_transaction($koneksi);

    // 1. kunci baris user (mencegah satu akun melewati kuota lewat permintaan bersamaan)
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT namalengkap FROM tbl_users WHERE id_user = ? FOR UPDATE"
    );
    mysqli_stmt_bind_param($stmt, 'i', $id_user);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$user) {
        mysqli_rollback($koneksi);
        header('Location: ../auth/login.php');
        exit;
    }

    // 2. kunci baris barang (mencegah dua orang mengambil barang yang sama)
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT namabarang, pemilik, statusbarang
         FROM tbl_barang
         WHERE id_barang = ? FOR UPDATE"
    );
    mysqli_stmt_bind_param($stmt, 'i', $id_barang);
    mysqli_stmt_execute($stmt);
    $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$barang) {
        mysqli_rollback($koneksi);
        header('Location: beranda.php');
        exit;
    }

    // 3. tidak boleh checkout barang milik sendiri
    if ($barang['pemilik'] === $user['namalengkap']) {
        mysqli_rollback($koneksi);
        kembali_ke_detail($id_barang, 'milik_sendiri');
    }

    // 4. barang harus masih tersedia
    if ($barang['statusbarang'] !== 'Tersedia') {
        mysqli_rollback($koneksi);
        kembali_ke_detail($id_barang, 'tidak_tersedia');
    }

    // 5. cek kuota bulan ini (maksimal 5 per bulan kalender)
    if (jumlah_checkout_bulan_ini($koneksi, $id_user) >= BATAS_CHECKOUT_BULANAN) {
        mysqli_rollback($koneksi);
        kembali_ke_detail($id_barang, 'kuota_habis');
    }

    // 6. ubah status barang (hanya berhasil jika statusnya masih 'Tersedia')
    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE tbl_barang
         SET statusbarang = 'Tidak Tersedia'
         WHERE id_barang = ? AND statusbarang = 'Tersedia'"
    );
    mysqli_stmt_bind_param($stmt, 'i', $id_barang);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) !== 1) {
        mysqli_rollback($koneksi);
        kembali_ke_detail($id_barang, 'tidak_tersedia');
    }

    // 7. simpan riwayat checkout
    $waktu = waktu_sekarang_wib();
    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO tbl_checkout (id_user, id_barang, namabarang, pemilik, waktucheckout)
         VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $stmt,
        'iisss',
        $id_user,
        $id_barang,
        $barang['namabarang'],
        $barang['pemilik'],
        $waktu
    );
    mysqli_stmt_execute($stmt);
    $id_checkout = (int) mysqli_insert_id($koneksi);

    // semua langkah berhasil, simpan permanen
    mysqli_commit($koneksi);
} catch (Throwable $e) {
    // ada langkah yang gagal, batalkan semua perubahan
    mysqli_rollback($koneksi);
    kembali_ke_detail($id_barang, 'gagal');
}

// notifikasi dibuat setelah commit; kegagalan notifikasi tidak memengaruhi checkout
notif_checkout_berhasil(
    $koneksi,
    $id_checkout,
    $id_user,
    $user['namalengkap'],
    $id_barang,
    $barang['namabarang'],
    $barang['pemilik']
);

kembali_ke_detail($id_barang, 'sukses');