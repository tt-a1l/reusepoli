<?php
/**
 * ReUsePoli — helper Flyout Notification System.
 *
 * Prinsip:
 *  - Setiap notifikasi milik satu akun (kolom id_user) dan hanya boleh dibaca akun itu.
 *  - Satu aktivitas = satu notifikasi per penerima (kolom dedupe_key bersifat UNIQUE,
 *    dipakai bersama INSERT IGNORE).
 *  - Semua fungsi "pembuat" notifikasi tidak pernah melempar error: jika tabel belum
 *    dimigrasi atau database bermasalah, alur utama (checkout, ubah status, dll.) tetap jalan.
 *
 * Tautan disimpan relatif terhadap folder /pages, contoh: "detail_barang.php?id=7".
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/checkout_helper.php';

/** Notifikasi ke pemohon hanya dikirim untuk pengajuan yang masih "menggantung" dalam rentang ini */
const NOTIF_JENDELA_HARI = 30;
/** Jumlah notifikasi yang ditampilkan di flyout */
const NOTIF_BATAS_TAMPIL = 15;

/* ------------------------------------------------------------------
 * Dasar: buat, hitung, ambil, tandai dibaca
 * ---------------------------------------------------------------- */

/**
 * Simpan satu notifikasi. Mengembalikan true jika baris baru benar-benar dibuat
 * (false jika sudah ada — duplikat — atau gagal).
 */
function notif_buat(mysqli $koneksi, int $id_user, string $tipe, string $judul, string $pesan, ?string $tautan, string $kunci): bool
{
    if ($id_user <= 0) {
        return false;
    }

    try {
        $judul = mb_substr($judul, 0, 120);
        $pesan = mb_substr($pesan, 0, 300);
        $kunci = mb_substr($kunci, 0, 120);
        $waktu = waktu_sekarang_wib();

        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT IGNORE INTO tbl_notifikasi (id_user, tipe, judul, pesan, tautan, dedupe_key, dibuat_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, 'issssss', $id_user, $tipe, $judul, $pesan, $tautan, $kunci, $waktu);
        mysqli_stmt_execute($stmt);

        return mysqli_stmt_affected_rows($stmt) === 1;
    } catch (Throwable $e) {
        return false;
    }
}

function notif_jumlah_belum_dibaca(mysqli $koneksi, int $id_user): int
{
    if ($id_user <= 0) {
        return 0;
    }

    try {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT COUNT(*) AS total FROM tbl_notifikasi WHERE id_user = ? AND dibaca_at IS NULL"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_user);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        return (int) ($row['total'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

/** Notifikasi terbaru milik satu akun (terbaru di atas). */
function notif_ambil(mysqli $koneksi, int $id_user, int $batas = NOTIF_BATAS_TAMPIL): array
{
    if ($id_user <= 0) {
        return [];
    }

    try {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_notifikasi, tipe, judul, pesan, tautan, dibaca_at, dibuat_at
             FROM tbl_notifikasi
             WHERE id_user = ?
             ORDER BY id_notifikasi DESC
             LIMIT ?"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $id_user, $batas);
        mysqli_stmt_execute($stmt);
        $hasil = mysqli_stmt_get_result($stmt);

        $daftar = [];
        while ($r = mysqli_fetch_assoc($hasil)) {
            $daftar[] = $r;
        }

        return $daftar;
    } catch (Throwable $e) {
        return [];
    }
}

/** Tandai satu notifikasi sebagai dibaca. Mengembalikan tautan tujuan, atau null jika bukan milik akun ini. */
function notif_buka(mysqli $koneksi, int $id_user, int $id_notifikasi): ?string
{
    try {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT tautan FROM tbl_notifikasi WHERE id_notifikasi = ? AND id_user = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 'ii', $id_notifikasi, $id_user);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$row) {
            return null;
        }

        $waktu = waktu_sekarang_wib();
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE tbl_notifikasi SET dibaca_at = ?
             WHERE id_notifikasi = ? AND id_user = ? AND dibaca_at IS NULL"
        );
        mysqli_stmt_bind_param($stmt, 'sii', $waktu, $id_notifikasi, $id_user);
        mysqli_stmt_execute($stmt);

        return (string) ($row['tautan'] ?? '');
    } catch (Throwable $e) {
        return null;
    }
}

function notif_tandai_semua_dibaca(mysqli $koneksi, int $id_user): bool
{
    try {
        $waktu = waktu_sekarang_wib();
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE tbl_notifikasi SET dibaca_at = ? WHERE id_user = ? AND dibaca_at IS NULL"
        );
        mysqli_stmt_bind_param($stmt, 'si', $waktu, $id_user);

        return mysqli_stmt_execute($stmt);
    } catch (Throwable $e) {
        return false;
    }
}

/** Hanya terima tautan internal sederhana seperti "detail_barang.php?id=3" (cegah open redirect). */
function notif_tautan_aman(?string $tautan): string
{
    $tautan = (string) $tautan;

    return preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9_=&.-]*)?$/', $tautan) ? $tautan : 'beranda.php';
}

/* ------------------------------------------------------------------
 * Tampilan (dirender di server agar teks selalu ter-escape)
 * ---------------------------------------------------------------- */

/** "Baru saja", "5 menit lalu", "2 jam lalu", "Kemarin", "3 Des" */
function notif_waktu_relatif(string $waktu): string
{
    try {
        $sekarang = new DateTime('now', zona_waktu_wib());
        $dibuat   = new DateTime($waktu, zona_waktu_wib());
    } catch (Throwable $e) {
        return '';
    }

    $selisih = $sekarang->getTimestamp() - $dibuat->getTimestamp();

    if ($selisih < 60) {
        return 'Baru saja';
    }
    if ($selisih < 3600) {
        return intdiv($selisih, 60) . ' menit lalu';
    }
    if ($selisih < 86400 && $sekarang->format('Y-m-d') === $dibuat->format('Y-m-d')) {
        return intdiv($selisih, 3600) . ' jam lalu';
    }

    $hariIni = new DateTime($sekarang->format('Y-m-d'), zona_waktu_wib());
    $hariItu = new DateTime($dibuat->format('Y-m-d'), zona_waktu_wib());
    $bedaHari = (int) $hariItu->diff($hariIni)->days;

    if ($bedaHari === 1) {
        return 'Kemarin';
    }
    if ($bedaHari < 7) {
        return $bedaHari . ' hari lalu';
    }

    $teks = $dibuat->format('j') . ' ' . mb_substr(nama_bulan_indonesia((int) $dibuat->format('n')), 0, 3);

    return $dibuat->format('Y') === $sekarang->format('Y') ? $teks : $teks . ' ' . $dibuat->format('Y');
}

/** [ikon, kelas warna] per tipe notifikasi */
function notif_gaya(string $tipe): array
{
    return match ($tipe) {
        'diajukan'      => ['gift', 'nt-hijau'],
        'berhasil'      => ['check', 'nt-hijau'],
        'dikonfirmasi'  => ['shield', 'nt-hijau'],
        'gagal'         => ['info', 'nt-merah'],
        'status'        => ['refresh', 'nt-biru'],
        'kuota'         => ['calendar', 'nt-amber'],
        default         => ['bell', 'nt-hijau'],
    };
}

/** HTML daftar notifikasi (atau empty state jika kosong). */
function notif_render_daftar(array $daftar): string
{
    if (!$daftar) {
        return '<div class="notif-empty">'
            . '<span class="notif-empty-ico">' . icon('bell', 28) . '</span>'
            . '<strong>Belum ada notifikasi</strong>'
            . '<p>Kabar tentang barangmu, pengajuan, dan kuota checkout akan muncul di sini.</p>'
            . '</div>';
    }

    $html = '<ul class="notif-list">';
    foreach ($daftar as $n) {
        [$ikon, $warna] = notif_gaya((string) $n['tipe']);
        $baru = $n['dibaca_at'] === null;
        $href = 'notifikasi.php?aksi=buka&id=' . (int) $n['id_notifikasi'];

        $html .= '<li><a class="notif-item' . ($baru ? ' is-unread' : '') . '" href="' . e($href) . '"'
            . ($baru ? ' aria-label="Belum dibaca: ' . e($n['judul']) . '"' : '') . '>'
            . '<span class="notif-ico ' . $warna . '">' . icon($ikon, 18) . '</span>'
            . '<span class="notif-body">'
            . '<span class="notif-title">' . e($n['judul']) . '</span>'
            . '<span class="notif-msg">' . e($n['pesan']) . '</span>'
            . '<span class="notif-time">' . e(notif_waktu_relatif((string) $n['dibuat_at'])) . '</span>'
            . '</span>'
            . ($baru ? '<span class="notif-dot" aria-hidden="true"></span>' : '')
            . '</a></li>';
    }

    return $html . '</ul>';
}

/* ------------------------------------------------------------------
 * Pencarian data pendukung
 * ---------------------------------------------------------------- */

/** id_user pemilik barang (kepemilikan di project ini memakai nama lengkap pemilik). */
function notif_id_pemilik(mysqli $koneksi, string $nama_pemilik): int
{
    try {
        $stmt = mysqli_prepare($koneksi, "SELECT id_user FROM tbl_users WHERE namalengkap = ? ORDER BY id_user LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $nama_pemilik);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        return (int) ($row['id_user'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

/** Kutip nama barang di dalam pesan. */
function notif_kutip(string $nama): string
{
    return '"' . mb_substr($nama, 0, 60) . '"';
}

/* ------------------------------------------------------------------
 * Peristiwa 1: barang diajukan / checkout berhasil / kuota diperbarui
 * ---------------------------------------------------------------- */

/**
 * Dipanggil setelah transaksi checkout BERHASIL di-commit.
 * - pemilik barang  : barangmu diajukan (+ status otomatis berubah)
 * - pengaju         : checkout berhasil
 * - pengaju         : kuota diperbarui
 */
function notif_checkout_berhasil(
    mysqli $koneksi,
    int $id_checkout,
    int $id_pengaju,
    string $nama_pengaju,
    int $id_barang,
    string $nama_barang,
    string $nama_pemilik
): void {
    try {
        $barang = notif_kutip($nama_barang);

        // 1. pemilik barang
        $id_pemilik = notif_id_pemilik($koneksi, $nama_pemilik);
        if ($id_pemilik > 0 && $id_pemilik !== $id_pengaju) {
            notif_buat(
                $koneksi,
                $id_pemilik,
                'diajukan',
                'Barangmu diajukan untuk diambil',
                $nama_pengaju . ' mengajukan pengambilan ' . $barang
                    . '. Status barang otomatis menjadi Tidak Tersedia. Konfirmasi di Barang Saya setelah barang diambil.',
                'barang_saya.php',
                'co:' . $id_checkout . ':pemilik'
            );
        }

        // 2. pengaju: berhasil
        notif_buat(
            $koneksi,
            $id_pengaju,
            'berhasil',
            'Checkout berhasil',
            $barang . ' berhasil kamu ajukan. Hubungi ' . $nama_pemilik . ' lewat WhatsApp untuk mengatur pengambilan.',
            'detail_barang.php?id=' . $id_barang,
            'co:' . $id_checkout . ':berhasil'
        );

        // 3. pengaju: kuota diperbarui
        $sisa = sisa_kuota_checkout($koneksi, $id_pengaju);
        notif_buat(
            $koneksi,
            $id_pengaju,
            'kuota',
            'Kuota checkout diperbarui',
            'Sisa kuota ' . label_bulan_ini() . ': ' . $sisa . ' dari ' . BATAS_CHECKOUT_BULANAN . '.',
            'riwayat_checkout.php',
            'co:' . $id_checkout . ':kuota'
        );
    } catch (Throwable $e) {
        // notifikasi tidak boleh menggagalkan checkout
    }
}

/* ------------------------------------------------------------------
 * Peristiwa 2: pengajuan tidak berhasil diproses
 * ---------------------------------------------------------------- */

/** $sebab: 'tidak_tersedia' | 'kuota_habis' | 'gagal' (sama dengan kode hasil di proses_checkout.php) */
function notif_checkout_gagal(mysqli $koneksi, int $id_pengaju, int $id_barang, string $sebab): void
{
    try {
        if ($id_pengaju <= 0 || !in_array($sebab, ['tidak_tersedia', 'kuota_habis', 'gagal'], true)) {
            return;
        }

        $stmt = mysqli_prepare($koneksi, "SELECT namabarang FROM tbl_barang WHERE id_barang = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'i', $id_barang);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $barang = notif_kutip((string) ($row['namabarang'] ?? 'barang ini'));

        [$judul, $pesan] = match ($sebab) {
            'tidak_tersedia' => [
                'Pengajuan belum berhasil',
                $barang . ' sudah tidak tersedia, mungkin baru saja diambil pengguna lain.',
            ],
            'kuota_habis' => [
                'Kuota checkout habis',
                'Pengajuan ' . $barang . ' tidak diproses. Kuota kembali penuh pada ' . tanggal_reset_kuota() . '.',
            ],
            default => [
                'Pengajuan gagal diproses',
                'Terjadi kendala saat memproses ' . $barang . '. Silakan coba lagi.',
            ],
        };

        // kunci per menit: kirim ulang formulir yang sama tidak menghasilkan notifikasi ganda
        $kunci = 'gagal:' . $id_pengaju . ':' . $id_barang . ':' . $sebab . ':'
            . (new DateTime('now', zona_waktu_wib()))->format('YmdHi');

        notif_buat($koneksi, $id_pengaju, 'gagal', $judul, $pesan, 'detail_barang.php?id=' . $id_barang, $kunci);
    } catch (Throwable $e) {
        // diabaikan
    }
}

/* ------------------------------------------------------------------
 * Peristiwa 3: pengambilan dikonfirmasi pemilik
 * ---------------------------------------------------------------- */

function notif_pengambilan_dikonfirmasi(
    mysqli $koneksi,
    int $id_checkout,
    int $id_pengaju,
    string $nama_barang,
    string $nama_pemilik
): void {
    notif_buat(
        $koneksi,
        $id_pengaju,
        'dikonfirmasi',
        'Pengambilan dikonfirmasi',
        $nama_pemilik . ' mengonfirmasi bahwa ' . notif_kutip($nama_barang) . ' sudah kamu ambil.',
        'riwayat_checkout.php',
        'ambil:' . $id_checkout
    );
}

/* ------------------------------------------------------------------
 * Peristiwa 4: status barang berubah
 * ---------------------------------------------------------------- */

/**
 * Dipanggil hanya jika status benar-benar berubah.
 * $oleh_admin = true  : pemilik diberi tahu (admin yang mengubah)
 * $oleh_admin = false : pemilik sendiri yang mengubah, jadi tidak diberi notifikasi
 * Pengaju yang pengambilannya belum dikonfirmasi selalu diberi tahu.
 */
function notif_status_berubah(mysqli $koneksi, int $id_barang, string $status_baru, bool $oleh_admin): void
{
    try {
        $stmt = mysqli_prepare($koneksi, "SELECT namabarang, pemilik FROM tbl_barang WHERE id_barang = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'i', $id_barang);
        mysqli_stmt_execute($stmt);
        $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$barang) {
            return;
        }

        $nama     = notif_kutip($barang['namabarang']);
        $id_pemilik = notif_id_pemilik($koneksi, $barang['pemilik']);
        $stempel  = (new DateTime('now', zona_waktu_wib()))->format('YmdHis');
        $kunciDasar = 'status:' . $id_barang . ':' . $status_baru . ':' . $stempel . ':';

        if ($oleh_admin && $id_pemilik > 0) {
            notif_buat(
                $koneksi,
                $id_pemilik,
                'status',
                'Status barangmu diubah admin',
                $nama . ' kini berstatus ' . $status_baru . '.',
                'barang_saya.php',
                $kunciDasar . $id_pemilik
            );
        }

        // pengaju terakhir yang pengambilannya belum dikonfirmasi (dan masih dalam jendela waktu)
        $batasWaktu = (new DateTime('-' . NOTIF_JENDELA_HARI . ' days', zona_waktu_wib()))->format('Y-m-d H:i:s');
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_user, dikonfirmasi_at, waktucheckout
             FROM tbl_checkout
             WHERE id_barang = ?
             ORDER BY id_checkout DESC LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id_barang);
        mysqli_stmt_execute($stmt);
        $co = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($co && $co['dikonfirmasi_at'] === null && $co['waktucheckout'] >= $batasWaktu
            && (int) $co['id_user'] !== $id_pemilik) {
            notif_buat(
                $koneksi,
                (int) $co['id_user'],
                'status',
                'Status barang berubah',
                'Status ' . $nama . ' yang kamu ajukan kini ' . $status_baru . '.',
                'detail_barang.php?id=' . $id_barang,
                $kunciDasar . (int) $co['id_user']
            );
        }
    } catch (Throwable $e) {
        // diabaikan
    }
}

/* ------------------------------------------------------------------
 * Peristiwa 5: kuota bulanan diperbarui (awal bulan)
 * ---------------------------------------------------------------- */

/**
 * Dipanggil saat halaman dimuat. Membuat satu notifikasi per bulan bagi pengguna yang
 * sudah pernah checkout di bulan-bulan sebelumnya (kuota mereka benar-benar "kembali").
 * Hasil pengecekan disimpan di sesi supaya tidak menambah query pada tiap halaman.
 */
function notif_sinkron_kuota_bulanan(mysqli $koneksi, int $id_user): void
{
    try {
        [$awalBulan] = rentang_bulan_ini();
        $bulan = substr($awalBulan, 0, 7); // 2026-12

        if (($_SESSION['notif_kuota_bulan'] ?? '') === $bulan) {
            return;
        }

        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT COUNT(*) AS total FROM tbl_checkout WHERE id_user = ? AND waktucheckout < ?"
        );
        mysqli_stmt_bind_param($stmt, 'is', $id_user, $awalBulan);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ((int) ($row['total'] ?? 0) > 0) {
            notif_buat(
                $koneksi,
                $id_user,
                'kuota',
                'Kuota checkout diperbarui',
                'Kuota ' . label_bulan_ini() . ' sudah kembali penuh: ' . BATAS_CHECKOUT_BULANAN . ' barang bisa kamu checkout.',
                'beranda.php',
                'kuota-bulan:' . $id_user . ':' . $bulan
            );
        }

        $_SESSION['notif_kuota_bulan'] = $bulan;
    } catch (Throwable $e) {
        // diabaikan
    }
}
