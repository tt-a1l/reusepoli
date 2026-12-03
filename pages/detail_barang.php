<?php
require '../config/koneksi.php';
require_once __DIR__ . '/../auth/cek_login.php';
require_once __DIR__ . '/../partials/layout.php';
require_once __DIR__ . '/../partials/checkout_helper.php';

// ambil ID barang dari URL
$id_barang = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_barang <= 0) {
    header('Location: beranda.php');
    exit;
}

// ambil detail barang dan kontak pemilik
$query = mysqli_query(
    $koneksi,
    "SELECT tbl_barang.*, tbl_users.nohp
     FROM tbl_barang
     LEFT JOIN tbl_users
        ON tbl_barang.pemilik = tbl_users.namalengkap
     WHERE tbl_barang.id_barang = $id_barang
     LIMIT 1"
);

$barang = mysqli_fetch_assoc($query);

if (!$barang) {
    header('Location: beranda.php');
    exit;
}

$namaLogin = nama_pengguna_login($koneksi);
$milikku = $namaLogin !== '' && $namaLogin === $barang['pemilik'];
$tersedia = $barang['statusbarang'] === 'Tersedia';
$foto = url_foto($barang['foto'] ?? '');
// data fitur checkout
$id_user = id_user_login($koneksi);
$sisa_kuota = sisa_kuota_checkout($koneksi, $id_user);

// pengguna terakhir yang checkout barang ini
$stmt_co = mysqli_prepare(
    $koneksi,
    "SELECT id_user FROM tbl_checkout
     WHERE id_barang = ? ORDER BY id_checkout DESC LIMIT 1"
);
mysqli_stmt_bind_param($stmt_co, 'i', $id_barang);
mysqli_stmt_execute($stmt_co);
$checkout_terakhir = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_co));
$sudah_checkout_saya = $checkout_terakhir && (int) $checkout_terakhir['id_user'] === $id_user;

$pesan_checkout_error = [
    'milik_sendiri'  => 'Kamu tidak dapat checkout barang milikmu sendiri.',
    'tidak_tersedia' => 'Barang ini sudah tidak tersedia, mungkin baru saja diambil pengguna lain.',
    'kuota_habis'    => 'Kuota checkout bulan ini sudah habis (maksimal ' . BATAS_CHECKOUT_BULANAN
                        . ' barang per bulan). Kuota kembali penuh pada ' . tanggal_reset_kuota() . '.',
    'gagal'          => 'Checkout gagal diproses. Silakan coba lagi.',
];

// barang serupa (kategori sama, tersedia, selain barang ini)
$serupa = [];
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM tbl_barang
     WHERE kategori = ? AND id_barang <> ? AND statusbarang = 'Tersedia'
     ORDER BY id_barang DESC LIMIT 4"
);
mysqli_stmt_bind_param($stmt, 'si', $barang['kategori'], $id_barang);
mysqli_stmt_execute($stmt);
$rs = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($rs)) {
    $serupa[] = $r;
}

layout_open($barang['namabarang'], 'user', 'beranda');
?>

<nav class="crumbs" aria-label="Breadcrumb">
    <a href="beranda.php">Beranda</a> <span>/</span>
    <a href="beranda.php?kategori=<?= urlencode($barang['kategori']) ?>#katalog"><?= e($barang['kategori']) ?></a>
    <span>/</span>
    <span><?= e($barang['namabarang']) ?></span>
</nav>

<?php $hasil_checkout = $_GET['checkout'] ?? ''; ?>
<?php if ($hasil_checkout === 'sukses'): ?>
    <div class="alert alert-success"><?= icon('check', 18) ?>Checkout berhasil! Hubungi pemilik lewat WhatsApp untuk mengatur pengambilan barang.</div>
<?php elseif (isset($pesan_checkout_error[$hasil_checkout])): ?>
    <div class="alert alert-error"><?= icon('info', 18) ?><?= e($pesan_checkout_error[$hasil_checkout]) ?></div>
<?php endif; ?>

<div class="detail">

    <!-- FOTO -->
    <div class="detail-photo <?= $tersedia ? '' : 'is-unavailable' ?>">
        <?php if ($foto): ?>
            <img src="<?= e($foto) ?>" alt="<?= e($barang['namabarang']) ?>">
        <?php else: ?>
            <div class="media-empty" style="height:100%"><?= icon('image', 48) ?>Foto belum tersedia</div>
        <?php endif; ?>
    </div>

    <!-- INFORMASI -->
    <div class="detail-main">
        <span class="eyebrow"
            style="color:var(--g600);margin-bottom:0"><?= icon(ikon_kategori($barang['kategori']), 16) ?>
            <?= e($barang['kategori']) ?></span>
        <h1><?= e($barang['namabarang']) ?></h1>

        <div class="detail-badges">
            <span class="badge <?= kelas_status($barang['statusbarang']) ?>"><i
                    class="dot"></i><?= e($barang['statusbarang']) ?></span>
            <span class="badge <?= kelas_kondisi($barang['kondisibarang']) ?>">Kondisi:
                <?= e($barang['kondisibarang']) ?></span>
        </div>

        <section class="panel">
            <h2>Informasi Barang</h2>
            <div class="facts">
                <div class="fact">
                    <span>Kategori</span><b><?= icon(ikon_kategori($barang['kategori']), 16) ?><?= e($barang['kategori']) ?></b>
                </div>
                <div class="fact"><span>Kondisi</span><b><?= e($barang['kondisibarang']) ?></b></div>
                <div class="fact"><span>Status ketersediaan</span><b><?= e($barang['statusbarang']) ?></b></div>
                <div class="fact"><span>Diberikan oleh</span><b><?= e($barang['pemilik']) ?></b></div>
            </div>
            <div class="kondisi-note"><?= icon('info', 18) ?><span><b><?= e($barang['kondisibarang']) ?>:</b>
                    <?= e(arti_kondisi($barang['kondisibarang'])) ?></span></div>
        </section>

        <section class="panel">
            <h2>Deskripsi</h2>
            <p class="desc">
                <?= !empty($barang['deskripsi'])
                    ? nl2br(e($barang['deskripsi']))
                    : '<em>Tidak ada deskripsi.</em>' ?>
            </p>
        </section>

        <section class="panel">
            <h2>Pemilik Barang</h2>
            <div class="owner-card">
                <span class="avatar"><?= e(inisial($barang['pemilik'])) ?></span>
                <div class="meta">
                    <b><?= e($barang['pemilik']) ?></b>
                    <span><?= icon('phone', 14) ?>
                        <?= !empty($barang['nohp']) ? e($barang['nohp']) : '<em>Kontak belum tersedia</em>' ?>
                    </span>
                </div>
            </div>
        </section>

        <!-- AKSI BARANG -->
        <?php if ($milikku): ?>
            <div class="cta-box muted">
                <h2>Ini barang yang kamu bagikan</h2>
                <p>Kelola informasi dan status ketersediaannya dari halaman Barang Saya.</p>
                <a href="edit_barang.php?id=<?= (int) $barang['id_barang'] ?>"
                    class="btn btn-green btn-block"><?= icon('pen', 16) ?> Edit Barang</a>
            </div>
                    <?php elseif (!$tersedia && $sudah_checkout_saya):
            $nomor_wa = nomor_whatsapp($barang['nohp'] ?? '');
            $teks_wa = 'Halo ' . $barang['pemilik'] . ', saya ' . $namaLogin
                . ' sudah checkout barang "' . $barang['namabarang']
                . '" di ReUsePoli. Kapan dan di mana saya bisa mengambilnya?'; ?>
            <div class="cta-box">
                <h2>Kamu sudah checkout barang ini</h2>
                <p>Hubungi pemilik lewat WhatsApp untuk mengatur waktu dan tempat pengambilan.
                    Sisa kuota checkout bulan ini: <b><?= $sisa_kuota ?></b> dari <?= BATAS_CHECKOUT_BULANAN ?>.</p>
                <?php if ($nomor_wa !== ''): ?>
                    <a href="https://wa.me/<?= e($nomor_wa) ?>?text=<?= rawurlencode($teks_wa) ?>"
                        target="_blank" rel="noopener"
                        class="btn btn-green btn-block"><?= icon('chat', 16) ?> Hubungi via WhatsApp</a>
                <?php else: ?>
                    <p><em>Kontak pemilik belum tersedia.</em></p>
                <?php endif; ?>
            </div>   
        <?php elseif (!$tersedia): ?>
            <div class="cta-box muted">
                <h2>Barang ini sedang tidak tersedia</h2>
                <p>Sedang dipakai atau sudah diambil. Cari barang serupa di bawah atau kembali ke katalog.</p>
                <a href="beranda.php?kategori=<?= urlencode($barang['kategori']) ?>#katalog"
                    class="btn btn-green btn-block">Lihat barang lain</a>
            </div>
             <?php else: ?>
            <div class="cta-box">
                <h2>Ambil barang ini</h2>
                <p>Sisa kuota checkout bulan <?= e(label_bulan_ini()) ?>:
                    <b><?= $sisa_kuota ?></b> dari <?= BATAS_CHECKOUT_BULANAN ?>.
                    Kuota kembali penuh pada <?= e(tanggal_reset_kuota()) ?>.</p>
                <?php if ($sisa_kuota > 0): ?>
                    <form action="proses_checkout.php" method="POST"
                        data-confirm="<?= e('Checkout "' . $barang['namabarang'] . '"? Sisa kuota bulan ini akan berkurang dari '
                            . $sisa_kuota . ' menjadi ' . ($sisa_kuota - 1) . '.') ?>">
                        <input type="hidden" name="id_barang" value="<?= (int) $barang['id_barang'] ?>">
                        <button type="submit" class="btn btn-amber btn-block"><?= icon('gift', 16) ?> Checkout Barang</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning"><?= icon('info', 18) ?>Kuota checkout bulan ini sudah habis. Kamu bisa checkout lagi mulai <?= e(tanggal_reset_kuota()) ?>.</div>
                    <button type="button" class="btn btn-outline btn-block" disabled>Checkout tidak tersedia</button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($serupa): ?>
    <section style="margin-top:46px">
        <div class="section-head">
            <div>
                <h2>Barang Serupa</h2>
                <p>Lainnya di kategori <?= e($barang['kategori']) ?></p>
            </div>
        </div>
        <div class="item-grid">
            <?php foreach ($serupa as $s): ?>        <?= kartu_barang($s, $namaLogin) ?>    <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php layout_close();
