<?php
// index.php - Beranda Museum Trinil Ngawi (terintegrasi dengan db_glam_museum_trinil)
require_once __DIR__ . '/layout/auth.php';
require_once __DIR__ . '/config/koleksi_db.php';
if (isAdmin()) {
    require_once __DIR__ . '/config/anggota_db.php';
    $statistikAnggota = ambilStatistikAnggota($pdo);
}

$statistik     = ambilStatistikKoleksi($pdo);
$koleksiUnggul = array_slice(ambilDaftarKoleksi($pdo), 0, 3);

$judul_halaman = "Beranda";
include "layout/header.php";
?>
                <section class="information" aria-labelledby="judul-ringkasan">
                    <div class="section-head">
                        <h2 id="judul-ringkasan">Ringkasan Koleksi Museum Trinil</h2>
                        <div class="aksi-grup">
                            <a href="katalog.php" class="btn btn-download btn-kecil">Lihat Semua Katalog</a>
<?php if (isAdmin()): ?>
                            <a href="kelola_koleksi.php?aksi=tambah" class="btn btn-kecil">+ Tambah Koleksi</a>
<?php endif; ?>
                        </div>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <span class="stat-label">Total Koleksi</span>
                            <strong class="stat-angka"><?= $statistik['total_koleksi'] ?></strong>
                            <span class="stat-ket">Tersimpan di database</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Kategori Koleksi</span>
                            <strong class="stat-angka"><?= $statistik['total_kategori'] ?></strong>
                            <span class="stat-ket">Klasifikasi utama</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Tahun Perolehan</span>
                            <strong class="stat-angka"><?= $statistik['tahun_awal'] && $statistik['tahun_akhir'] ? "{$statistik['tahun_awal']}–{$statistik['tahun_akhir']}" : '-' ?></strong>
                            <span class="stat-ket">Rentang tahun temuan</span>
                        </div>
<?php if (isAdmin()): ?>
                        <a class="stat-card stat-card-link" href="anggota.php">
                            <span class="stat-label">Anggota Terdaftar</span>
                            <strong class="stat-angka"><?= $statistikAnggota['total_anggota'] ?></strong>
                            <span class="stat-ket">Kelola data anggota</span>
                        </a>
<?php endif; ?>
                    </div>
                    <div class="filter-kategori" aria-label="Kategori koleksi">
<?php foreach ($statistik['per_kategori'] as $kat): ?>
                        <a class="filter-pill" href="katalog.php?kategori=<?= (int) $kat['id_kategori'] ?>">
                            <?= htmlspecialchars($kat['nama_kategori']) ?> (<?= (int) $kat['jumlah_koleksi'] ?>)
                        </a>
<?php endforeach; ?>
                    </div>
<?php if (!empty($koleksiUnggul)): ?>
                    <div class="aset-koleksi aset-ringkas">
<?php foreach ($koleksiUnggul as $k): ?>
                        <article class="koleksi-item">
                            <a class="koleksi-link" href="katalog.php?id=<?= (int) $k['id_koleksi'] ?>">
                                <?= renderVisualKoleksi($k) ?>
                                <div class="koleksi-nama">
                                    <strong><?= htmlspecialchars($k['nama_koleksi']) ?></strong>
                                    <span class="koleksi-meta"><?= htmlspecialchars($k['masa_keberadaan'] ?? 'Masa belum dicatat') ?> &middot; <?= (int) $k['tahun_perolehan'] ?></span>
                                </div>
                            </a>
                        </article>
<?php endforeach; ?>
                    </div>
<?php endif; ?>
                </section>
<?php
include "layout/jam_buka.php";
include "layout/footer.php";
