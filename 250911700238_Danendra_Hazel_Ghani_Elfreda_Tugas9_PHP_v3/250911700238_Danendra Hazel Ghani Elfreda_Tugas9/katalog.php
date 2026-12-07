<?php
// katalog.php - Katalog Koleksi (daftar & filter) dan Detail Koleksi dari db_glam_museum_trinil
//   katalog.php                  -> daftar semua koleksi dari database
//   katalog.php?kategori=2       -> daftar koleksi berdasarkan id_kategori
//   katalog.php?q=kata           -> daftar koleksi hasil pencarian
//   katalog.php?id=1             -> detail koleksi dengan id_koleksi = 1
require_once __DIR__ . '/config/koleksi_db.php';

$kata_kunci  = trim($_GET['q'] ?? '');
$id_kategori = (int) ($_GET['kategori'] ?? 0);
$id          = (int) ($_GET['id'] ?? 0);
$mode_detail = $id > 0;
$detail      = $mode_detail ? ambilDetailKoleksi($pdo, $id) : null;

if ($mode_detail) {
    $judul_halaman = $detail ? $detail['nama_koleksi'] : "Koleksi Tidak Ditemukan";
} else {
    $judul_halaman = "Katalog Koleksi";
    $daftarKategori = ambilSemuaKategori($pdo);
    $daftarKoleksi  = ambilDaftarKoleksi($pdo, $kata_kunci, $id_kategori);
    $totalSemua     = 0;
    $namaKategoriAktif = '';
    foreach ($daftarKategori as $kat) {
        $totalSemua += (int) $kat['jumlah_koleksi'];
        if ((int) $kat['id_kategori'] === $id_kategori) {
            $namaKategoriAktif = $kat['nama_kategori'];
        }
    }
}

$judul_header    = "MACAM MACAM KOLEKSI DI MUSEUM TRINIL";
$subjudul_header = "Kenali berbagai fosil dan peninggalan kehidupan purba yang menjadi bagian dari sejarah Situs Trinil";
include "layout/header.php";

if ($mode_detail):
    if ($detail):
?>
                <article class="content-container">
                    <nav class="breadcrumb" aria-label="Breadcrumb">
                        <a href="index.php">Beranda</a>
                        <a href="katalog.php">Katalog Koleksi</a>
                        <a href="katalog.php?kategori=<?= (int) $detail['id_kategori_fk'] ?>"><?= htmlspecialchars($detail['nama_kategori']) ?></a>
                        <span aria-current="page"><?= htmlspecialchars($detail['nama_koleksi']) ?></span>
                    </nav>
                    <h2 class="title-koleksi"><?= htmlspecialchars($detail['nama_koleksi']) ?></h2>
                    <div class="detail-grid">
                        <figure class="image-box">
                            <?= renderVisualKoleksi($detail) ?>
                            <figcaption class="caption-image">
                                <strong><?= htmlspecialchars($detail['nomor_inventaris']) ?></strong>: <?= htmlspecialchars($detail['nama_koleksi']) ?>
                            </figcaption>
                        </figure>
                        <div class="detail-info">
                            <dl>
                                <div class="baris"><dt>Nomor Inventaris :</dt><dd><?= htmlspecialchars($detail['nomor_inventaris']) ?></dd></div>
                                <div class="baris"><dt>Nama Koleksi :</dt><dd><?= htmlspecialchars($detail['nama_koleksi']) ?></dd></div>
                                <div class="baris"><dt>Kategori :</dt><dd><?= htmlspecialchars($detail['nama_kategori']) ?></dd></div>
                                <div class="baris"><dt>Masa Keberadaan :</dt><dd><?= $detail['masa_keberadaan'] !== null && $detail['masa_keberadaan'] !== '' ? htmlspecialchars($detail['masa_keberadaan']) : '<span class="kosong">Belum tersedia</span>' ?></dd></div>
                                <div class="baris"><dt>Tahun Perolehan :</dt><dd><?= (int) $detail['tahun_perolehan'] ?></dd></div>
                                <div class="baris"><dt>Deskripsi :</dt><dd><?= $detail['deskripsi'] !== null && $detail['deskripsi'] !== '' ? nl2br(htmlspecialchars($detail['deskripsi'])) : '<span class="kosong">Informasi deskripsi koleksi ini belum tersedia.</span>' ?></dd></div>
                                <div class="baris"><dt>Ringkasan Video :</dt><dd><?= $detail['ringkasan_video'] !== null && $detail['ringkasan_video'] !== '' ? nl2br(htmlspecialchars($detail['ringkasan_video'])) : '<span class="kosong">Belum tersedia</span>' ?></dd></div>
                                <div class="baris"><dt>Tanggal Input :</dt><dd><?= htmlspecialchars($detail['tanggal_input']) ?></dd></div>
                            </dl>
                            <div class="aksi-grup">
<?php if (isAdmin()): ?>
                                <a href="kelola_koleksi.php?aksi=edit&amp;id=<?= (int) $detail['id_koleksi'] ?>" class="btn">Edit Koleksi</a>
<?php endif; ?>
                                <a href="katalog.php" class="btn btn-download">Kembali ke Katalog</a>
                            </div>
                        </div>
                    </div>
                </article>
<?php else: ?>
                <section class="content-container">
                    <h2 class="title-koleksi">Koleksi Tidak Ditemukan</h2>
                    <p class="kosong">Data koleksi dengan ID tersebut tidak ditemukan di database.</p>
                    <a href="katalog.php" class="btn btn-download">Kembali ke Katalog</a>
                </section>
<?php
    endif;
else:
?>
                <section class="katalog-kontrol" aria-label="Filter dan manajemen katalog">
                    <div class="filter-kategori" role="navigation" aria-label="Filter kategori koleksi">
                        <a class="filter-pill<?= $id_kategori === 0 ? ' aktif' : '' ?>" href="katalog.php<?= $kata_kunci !== '' ? '?q=' . urlencode($kata_kunci) : '' ?>">
                            Semua (<?= $totalSemua ?>)
                        </a>
<?php foreach ($daftarKategori as $kat):
    $urlKat = 'katalog.php?kategori=' . (int) $kat['id_kategori'];
    if ($kata_kunci !== '') {
        $urlKat .= '&q=' . urlencode($kata_kunci);
    }
?>
                        <a class="filter-pill<?= $id_kategori === (int) $kat['id_kategori'] ? ' aktif' : '' ?>" href="<?= htmlspecialchars($urlKat) ?>">
                            <?= htmlspecialchars($kat['nama_kategori']) ?> (<?= (int) $kat['jumlah_koleksi'] ?>)
                        </a>
<?php endforeach; ?>
                    </div>
<?php if (isAdmin()): ?>
                    <a href="kelola_koleksi.php?aksi=tambah" class="btn btn-kecil">+ Tambah Koleksi</a>
<?php endif; ?>
                </section>

<?php if ($kata_kunci !== '' || $id_kategori > 0): ?>
                <p class="info-cari">
                    Menampilkan <strong><?= count($daftarKoleksi) ?></strong> koleksi
<?php if ($namaKategoriAktif !== ''): ?>
                    pada kategori <strong><?= htmlspecialchars($namaKategoriAktif) ?></strong>
<?php endif; ?>
<?php if ($kata_kunci !== ''): ?>
                    dengan kata kunci <strong><?= htmlspecialchars($kata_kunci) ?></strong>
<?php endif; ?>
                    (<a href="katalog.php">tampilkan semua</a>)
                </p>
<?php endif; ?>

                <section class="aset-koleksi" aria-label="Daftar koleksi">
<?php foreach ($daftarKoleksi as $k): ?>
                    <article class="koleksi-item">
                        <a class="koleksi-link" href="katalog.php?id=<?= (int) $k['id_koleksi'] ?>">
                            <?= renderVisualKoleksi($k) ?>
                            <div class="koleksi-nama">
                                <strong><?= htmlspecialchars($k['nama_koleksi']) ?></strong>
                                <span class="koleksi-meta">
                                    <?= htmlspecialchars($k['masa_keberadaan'] ?? 'Masa belum dicatat') ?> &middot; Perolehan <?= (int) $k['tahun_perolehan'] ?>
                                </span>
                            </div>
                        </a>
                    </article>
<?php endforeach; ?>
                </section>
<?php if (count($daftarKoleksi) === 0): ?>
                <p class="info-cari kosong">Tidak ada koleksi yang cocok dengan pencarian atau filter yang dipilih.</p>
<?php endif; ?>
<?php
endif;
include "layout/footer.php";
