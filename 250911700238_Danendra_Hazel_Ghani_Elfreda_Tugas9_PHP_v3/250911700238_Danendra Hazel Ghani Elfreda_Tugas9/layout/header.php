<?php
// layout/header.php - bagian <head>, branding Museum Trinil Ngawi, dan menu navigasi (dipakai semua halaman)
// Variabel yang dapat diisi halaman pemanggil:
//   $judul_halaman    judul tab browser
//   $judul_header     judul besar pada header (opsional)
//   $subjudul_header  kalimat di bawah judul header (opsional)
//   $pakai_sidebar    true jika halaman memakai sidebar (khusus Sejarah Koleksi)
// Semua halaman yang memakai header ini wajib masuk terlebih dahulu (lihat layout/auth.php).
include_once __DIR__ . "/auth.php";
$judul_halaman   = isset($judul_halaman)   ? $judul_halaman   : "Museum Trinil Ngawi";
$judul_header    = isset($judul_header)    ? $judul_header    : "Museum Trinil Ngawi";
$subjudul_header = isset($subjudul_header) ? $subjudul_header : "Tempat sejarah penting tentang keberadaan manusia purba";
$pakai_sidebar   = isset($pakai_sidebar)   ? $pakai_sidebar   : false;
$halaman_ini     = basename($_SERVER['SCRIPT_NAME']);

// Daftar menu utama: [teks, tautan]. Menu manajemen hanya tampil untuk admin.
$menu_utama = [
    ["Beranda",         "index.php"],
    ["Katalog Koleksi", "katalog.php"],
];
if (isAdmin()) {
    $menu_utama[] = ["Kelola Koleksi", "kelola_koleksi.php"];
    $menu_utama[] = ["Daftar Anggota", "anggota.php"];
}
$menu_utama[] = ["Sejarah Koleksi",      "sejarah.php"];
$menu_utama[] = ["Lokasi Museum Trinil", "https://maps.app.goo.gl/E1zftFxtFSkXuSqBA"];
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= htmlspecialchars($judul_halaman) ?> - Museum Trinil Ngawi</title>
        <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . "/../style.css") ?>">
    </head>
    <body>
        <a class="skip-link" href="#konten">Lewati ke konten</a>
        <div class="container<?= $pakai_sidebar ? ' dengan-sidebar' : '' ?>">
<?php if ($pakai_sidebar) { include "layout/sidebar.php"; } ?>
            <main class="main-content" id="konten">
                <header class="site-header">
                    <div class="header-top">
                        <div class="header-teks">
                            <h1><?= htmlspecialchars($judul_header) ?></h1>
                            <p><?= htmlspecialchars($subjudul_header) ?></p>
                        </div>
                        <div class="header-pencarian">
                            <form action="katalog.php" method="get" role="search">
                                <label class="sr-only" for="cari">Cari koleksi</label>
                                <input type="text" id="cari" name="q" placeholder="Cari koleksi..." value="<?= htmlspecialchars(trim($_GET['q'] ?? '')) ?>">
                                <button type="submit">Cari</button>
                            </form>
                        </div>
                    </div>
                    <nav class="menu-utama" aria-label="Menu utama">
<?php foreach ($menu_utama as $item): ?>
                        <a href="<?= htmlspecialchars($item[1]) ?>"<?= ($item[1] === $halaman_ini) ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item[0]) ?></a>
<?php endforeach; ?>
                        <a href="keluar.php">Keluar (<?= htmlspecialchars($_SESSION['nama']) ?>)</a>
                    </nav>
                </header>
