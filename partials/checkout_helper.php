<?php
/**
 * ReUsePoli — helper fitur checkout.
 * Berisi fungsi kuota checkout bulanan, waktu WIB, dan nomor WhatsApp.
 * File ini hanya menambah fungsi baru, tidak mengubah fitur lama.
 */

// batas checkout per akun dalam satu bulan kalender
const BATAS_CHECKOUT_BULANAN = 5;

/** Zona waktu Batam (WIB), dipakai agar pergantian bulan tepat pukul 00:00 WIB */
function zona_waktu_wib(): DateTimeZone
{
    return new DateTimeZone('Asia/Jakarta');
}

/** Waktu sekarang (WIB) dalam format yang cocok untuk kolom DATETIME */
function waktu_sekarang_wib(): string
{
    return (new DateTime('now', zona_waktu_wib()))->format('Y-m-d H:i:s');
}

/** Awal bulan ini dan awal bulan depan, contoh: ['2026-12-01 00:00:00', '2027-01-01 00:00:00'] */
function rentang_bulan_ini(): array
{
    $awal  = new DateTime('first day of this month 00:00:00', zona_waktu_wib());
    $akhir = (clone $awal)->modify('+1 month');

    return [$awal->format('Y-m-d H:i:s'), $akhir->format('Y-m-d H:i:s')];
}

function nama_bulan_indonesia(int $bulan): string
{
    static $nama = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    return $nama[$bulan] ?? '';
}

/** Contoh hasil: "Desember 2026" */
function label_bulan_ini(): string
{
    $sekarang = new DateTime('now', zona_waktu_wib());

    return nama_bulan_indonesia((int) $sekarang->format('n')) . ' ' . $sekarang->format('Y');
}

/** Tanggal kuota kembali penuh, contoh hasil: "1 Januari 2027" */
function tanggal_reset_kuota(): string
{
    $awal = new DateTime('first day of next month 00:00:00', zona_waktu_wib());

    return '1 ' . nama_bulan_indonesia((int) $awal->format('n')) . ' ' . $awal->format('Y');
}

/** Ambil id_user pengguna yang sedang login (0 jika tidak ditemukan). */
function id_user_login(mysqli $koneksi): int
{
    $email = $_SESSION['user'] ?? '';
    if ($email === '') {
        return 0;
    }

    $stmt = mysqli_prepare($koneksi, "SELECT id_user FROM tbl_users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    return (int) ($row['id_user'] ?? 0);
}

/** Jumlah checkout milik user pada bulan kalender berjalan. */
function jumlah_checkout_bulan_ini(mysqli $koneksi, int $id_user): int
{
    [$awal, $akhir] = rentang_bulan_ini();

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT COUNT(*) AS total
         FROM tbl_checkout
         WHERE id_user = ? AND waktucheckout >= ? AND waktucheckout < ?"
    );
    mysqli_stmt_bind_param($stmt, 'iss', $id_user, $awal, $akhir);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    return (int) ($row['total'] ?? 0);
}

/** Sisa kuota checkout bulan ini (tidak pernah di bawah 0). */
function sisa_kuota_checkout(mysqli $koneksi, int $id_user): int
{
    return max(0, BATAS_CHECKOUT_BULANAN - jumlah_checkout_bulan_ini($koneksi, $id_user));
}

/**
 * Ubah nomor HP menjadi format WhatsApp (awalan 62, hanya angka).
 * 081234567890 / 81234567890 / +62 812-3456-7890  =>  6281234567890
 */
function nomor_whatsapp($nohp): string
{
    $angka = preg_replace('/\D+/', '', (string) $nohp);

    if ($angka === '') {
        return '';
    }
    if (str_starts_with($angka, '62')) {
        return $angka;
    }
    if (str_starts_with($angka, '0')) {
        return '62' . substr($angka, 1);
    }

    return '62' . $angka;
}