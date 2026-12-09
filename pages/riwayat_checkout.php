<?php
require '../config/koneksi.php';
require_once __DIR__ . '/../auth/cek_login.php';
require_once __DIR__ . '/../partials/layout.php';
require_once __DIR__ . '/../partials/checkout_helper.php';

$id_user = id_user_login($koneksi);

if ($id_user <= 0) {
    header('Location: ../auth/login.php');
    exit;
}

$namaLogin = nama_pengguna_login($koneksi);

// riwayat checkout milik pengguna yang sedang login (terbaru di atas)
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT c.id_checkout, c.id_barang, c.namabarang, c.pemilik, c.waktucheckout,
            b.foto, b.kategori, b.statusbarang,
            (SELECT nohp FROM tbl_users WHERE namalengkap = c.pemilik LIMIT 1) AS nohp
     FROM tbl_checkout c
     LEFT JOIN tbl_barang b ON b.id_barang = c.id_barang
     WHERE c.id_user = ?
     ORDER BY c.id_checkout DESC"
);
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$riwayat = [];
while ($r = mysqli_fetch_assoc($hasil)) {
    $riwayat[] = $r;
}

$total = count($riwayat);

// checkout yang sudah dikonfirmasi pemilik (query terpisah agar halaman tetap jalan sebelum migrasi)
$dikonfirmasi = [];
try {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id_checkout FROM tbl_checkout WHERE id_user = ? AND dikonfirmasi_at IS NOT NULL"
    );
    mysqli_stmt_bind_param($stmt, 'i', $id_user);
    mysqli_stmt_execute($stmt);
    $rs = mysqli_stmt_get_result($stmt);
    while ($k = mysqli_fetch_assoc($rs)) {
        $dikonfirmasi[(int) $k['id_checkout']] = true;
    }
} catch (Throwable $e) {
    // kolom dikonfirmasi_at belum ada
}
$terpakai = jumlah_checkout_bulan_ini($koneksi, $id_user);
$sisa_kuota = sisa_kuota_checkout($koneksi, $id_user);

/** Contoh hasil: "3 Desember 2026, 14:05 WIB" */
function format_waktu_checkout(string $waktu): string
{
    $w = new DateTime($waktu, zona_waktu_wib());

    return $w->format('j') . ' ' . nama_bulan_indonesia((int) $w->format('n')) . ' '
        . $w->format('Y') . ', ' . $w->format('H:i') . ' WIB';
}

layout_open('Riwayat Checkout', 'user', 'riwayat');
?>

<div class="page-head">
    <div>
        <h1>Riwayat Checkout</h1>
        <p>Daftar barang yang sudah kamu checkout. Hubungi pemilik lewat WhatsApp untuk mengatur pengambilan.</p>
    </div>
</div>

<div class="stat-row">
    <div class="stat-card"><span class="stat-ico"><?= icon('check', 22) ?></span>
        <div><strong><?= $sisa_kuota ?></strong><span>Sisa kuota (dari <?= BATAS_CHECKOUT_BULANAN ?>)</span></div>
    </div>
    <div class="stat-card"><span class="stat-ico grey"><?= icon('calendar', 22) ?></span>
        <div><strong><?= $terpakai ?></strong><span>Dipakai bulan <?= e(label_bulan_ini()) ?></span></div>
    </div>
    <div class="stat-card"><span class="stat-ico grey"><?= icon('clock', 22) ?></span>
        <div><strong><?= $total ?></strong><span>Total riwayat</span></div>
    </div>
</div>

<div class="alert alert-info"><?= icon('info', 18) ?>Kuota checkout kembali penuh pada <?= e(tanggal_reset_kuota()) ?>.</div>

<?php if ($total > 0): ?>
    <div class="row-list">
        <?php foreach ($riwayat as $r):
            $foto = url_foto($r['foto'] ?? '');
            $barang_ada = !empty($r['id_barang']);
            $nomor_wa = nomor_whatsapp($r['nohp'] ?? '');
            $teks_wa = 'Halo ' . $r['pemilik'] . ', saya ' . $namaLogin
                . ' sudah checkout barang "' . $r['namabarang']
                . '" di ReUsePoli. Kapan dan di mana saya bisa mengambilnya?'; ?>
            <article class="row-card">
                <?php if ($barang_ada): ?>
                    <a class="row-thumb" href="detail_barang.php?id=<?= (int) $r['id_barang'] ?>">
                        <?php if ($foto): ?><img src="<?= e($foto) ?>" alt="<?= e($r['namabarang']) ?>"><?php else: ?><?= icon('image', 30) ?><?php endif; ?>
                    </a>
                <?php else: ?>
                    <span class="row-thumb"><?= icon('image', 30) ?></span>
                <?php endif; ?>

                <div class="row-info">
                    <h3>
                        <?php if ($barang_ada): ?>
                            <a href="detail_barang.php?id=<?= (int) $r['id_barang'] ?>"><?= e($r['namabarang']) ?></a>
                        <?php else: ?>
                            <?= e($r['namabarang']) ?>
                        <?php endif; ?>
                    </h3>
                    <div class="row-meta">
                        <span><?= icon('user', 14) ?> Pemilik: <?= e($r['pemilik']) ?></span>
                        <span>· <?= icon('calendar', 14) ?> <?= e(format_waktu_checkout($r['waktucheckout'])) ?></span>
                        <?php if (!$barang_ada): ?>
                            <span>· Barang sudah dihapus pemilik</span>
                        <?php endif; ?>
                        <?php if (isset($dikonfirmasi[(int) $r['id_checkout']])): ?>
                            <span class="badge st-tersedia"><i class="dot"></i>Pengambilan dikonfirmasi</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row-actions">
                    <?php if ($nomor_wa !== ''): ?>
                        <a href="https://wa.me/<?= e($nomor_wa) ?>?text=<?= rawurlencode($teks_wa) ?>"
                            target="_blank" rel="noopener"
                            class="btn btn-sm btn-green btn-block"><?= icon('chat', 15) ?> WhatsApp</a>
                    <?php endif; ?>
                    <?php if ($barang_ada): ?>
                        <a href="detail_barang.php?id=<?= (int) $r['id_barang'] ?>"
                            class="btn btn-sm btn-outline"><?= icon('arrow', 15) ?> Lihat</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="empty">
        <div class="empty-ico"><?= icon('gift', 32) ?></div>
        <h3>Belum ada riwayat checkout</h3>
        <p>Barang yang kamu checkout akan muncul di sini, lengkap dengan tombol untuk menghubungi pemiliknya.</p>
        <a href="beranda.php" class="btn btn-amber"><?= icon('search', 18) ?> Jelajahi Barang</a>
    </div>
<?php endif; ?>

<?php layout_close(); ?>