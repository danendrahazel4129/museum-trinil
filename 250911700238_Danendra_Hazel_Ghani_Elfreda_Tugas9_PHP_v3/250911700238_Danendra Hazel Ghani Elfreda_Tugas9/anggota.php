<?php
// anggota.php - Daftar dan Manajemen Anggota Museum Trinil Ngawi (khusus Admin)
require_once __DIR__ . '/layout/auth.php';
requireAdmin();
require_once __DIR__ . '/config/anggota_db.php';

$usia_minimal    = 10;
$daftar_kategori = daftarKategoriAnggota();

$aksi       = $_GET['aksi'] ?? 'daftar';
$kataKunci  = trim($_GET['q'] ?? '');
$filterKat  = trim($_GET['kategori'] ?? '');
if ($filterKat !== '' && !in_array($filterKat, $daftar_kategori, true)) {
    $filterKat = '';
}

$pesan      = '';
$kelasPesan = '';

if (isset($_SESSION['flash_anggota'])) {
    $pesan      = $_SESSION['flash_anggota']['pesan'] ?? '';
    $kelasPesan = $_SESSION['flash_anggota']['kelas'] ?? '';
    unset($_SESSION['flash_anggota']);
}

$form = [
    'nama'          => '',
    'email'         => '',
    'tanggal_lahir' => '',
    'kategori'      => $daftar_kategori[0],
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $tindakan = $_POST['tindakan'] ?? '';

    if ($tindakan === 'tambah_anggota') {
        $form = [
            'nama'          => trim($_POST['nama'] ?? ''),
            'email'         => strtolower(trim($_POST['email'] ?? '')),
            'tanggal_lahir' => trim($_POST['tanggal_lahir'] ?? ''),
            'kategori'      => trim($_POST['kategori'] ?? ''),
        ];
        $aksi = 'tambah';

        $validasi = validasiDataAnggota($_POST, $usia_minimal);
        if (!$validasi['ok']) {
            $pesan      = $validasi['pesan'];
            $kelasPesan = 'ditolak';
        } elseif (cariAnggotaByEmail($pdo, $form['email'])) {
            $pesan      = 'Email sudah terdaftar di database.';
            $kelasPesan = 'ditolak';
        } else {
            $hasil = daftarAnggota($pdo, $validasi['data']);
            if ($hasil['ok']) {
                $_SESSION['flash_anggota'] = [
                    'pesan' => "Anggota \"{$form['nama']}\" berhasil ditambahkan ke database.",
                    'kelas' => 'diterima',
                ];
                header('Location: anggota.php');
                exit;
            }
            $pesan      = $hasil['pesan'];
            $kelasPesan = 'ditolak';
        }
    } elseif ($tindakan === 'hapus_anggota') {
        $idTarget = (int) ($_POST['id_anggota'] ?? 0);
        $emailSesi = strtolower($_SESSION['email'] ?? '');
        $target   = cariAnggotaById($pdo, $idTarget);
        if ($target && $emailSesi !== '' && strtolower($target['email']) === $emailSesi) {
            $_SESSION['flash_anggota'] = [
                'pesan' => 'Akun yang sedang aktif login tidak dapat dihapus.',
                'kelas' => 'ditolak',
            ];
        } else {
            $hasil = hapusAnggota($pdo, $idTarget);
            $_SESSION['flash_anggota'] = [
                'pesan' => $hasil['pesan'],
                'kelas' => $hasil['ok'] ? 'diterima' : 'ditolak',
            ];
        }
        header('Location: anggota.php');
        exit;
    }
}

$statistik     = ambilStatistikAnggota($pdo);
$daftarAnggota = ambilDaftarAnggota($pdo, $kataKunci, $filterKat);
$emailSesi     = $_SESSION['email'] ?? '';
$akunAktif     = $emailSesi !== '' ? cariAnggotaByEmail($pdo, $emailSesi) : null;

$judul_halaman   = "Daftar Anggota";
$judul_header    = "DATA ANGGOTA MUSEUM TRINIL";
$subjudul_header = "Kelola dan pantau data anggota terdaftar pada database db_glam_museum_trinil";
include "layout/header.php";
?>
<?php if ($pesan !== ''): ?>
                <p class="pesan <?= htmlspecialchars($kelasPesan) ?>" role="status"><?= htmlspecialchars($pesan) ?></p>
<?php endif; ?>

<?php if ($akunAktif): ?>
                <section class="information" aria-labelledby="judul-profil">
                    <div class="section-head">
                        <h2 id="judul-profil">Akun Sedang Masuk</h2>
                        <span class="badge-ada"><?= htmlspecialchars($akunAktif['kategori_anggota']) ?></span>
                    </div>
                    <p>
                        <strong><?= htmlspecialchars($akunAktif['nama_lengkap']) ?></strong>
                        (<?= htmlspecialchars($akunAktif['email']) ?>) &middot;
                        Terdaftar sejak <?= htmlspecialchars($akunAktif['created_at']) ?>
                    </p>
                </section>
<?php endif; ?>

<?php if ($aksi === 'tambah'): ?>
                <section class="information" aria-labelledby="judul-tambah-anggota">
                    <div class="section-head">
                        <h2 id="judul-tambah-anggota">Tambah Anggota Baru</h2>
                        <a href="anggota.php" class="btn btn-download btn-kecil">Batal &amp; Kembali</a>
                    </div>
                    <form action="anggota.php?aksi=tambah" method="post" class="form-container">
                        <input type="hidden" name="tindakan" value="tambah_anggota">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nama">Nama Lengkap:</label>
                                <input type="text" id="nama" name="nama" maxlength="150" value="<?= htmlspecialchars($form['nama']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Alamat Email:</label>
                                <input type="email" id="email" name="email" maxlength="150" placeholder="contoh@email.com" value="<?= htmlspecialchars($form['email']) ?>" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tanggal_lahir">Tanggal Lahir:</label>
                                <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= htmlspecialchars($form['tanggal_lahir']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="kategori">Kategori Anggota:</label>
                                <select id="kategori" name="kategori" required>
<?php foreach ($daftar_kategori as $kat): ?>
                                    <option value="<?= htmlspecialchars($kat) ?>"<?= $form['kategori'] === $kat ? ' selected' : '' ?>><?= htmlspecialchars($kat) ?></option>
<?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">Password:</label>
                                <input type="password" id="password" name="password" required>
                                <small class="bantuan">Minimal 6 karakter. Usia minimal <?= $usia_minimal ?> tahun.</small>
                            </div>
                            <div class="form-group">
                                <label for="konfirmasi">Konfirmasi Password:</label>
                                <input type="password" id="konfirmasi" name="konfirmasi" required>
                            </div>
                        </div>
                        <div class="form-actions aksi-grup">
                            <button type="submit" class="btn">Simpan Anggota</button>
                            <a href="anggota.php" class="btn btn-download">Batal</a>
                        </div>
                    </form>
                </section>
<?php endif; ?>

                <section class="information" aria-labelledby="judul-daftar-anggota">
                    <div class="section-head">
                        <h2 id="judul-daftar-anggota">Daftar Anggota Terdaftar (<?= $statistik['total_anggota'] ?>)</h2>
                        <a href="anggota.php?aksi=tambah" class="btn btn-kecil">+ Tambah Anggota</a>
                    </div>

                    <div class="katalog-kontrol">
                        <div class="filter-kategori" role="navigation" aria-label="Filter kategori anggota">
                            <a class="filter-pill<?= $filterKat === '' ? ' aktif' : '' ?>" href="anggota.php<?= $kataKunci !== '' ? '?q=' . urlencode($kataKunci) : '' ?>">
                                Semua (<?= $statistik['total_anggota'] ?>)
                            </a>
<?php
$jumlahPerKat = [];
foreach ($statistik['per_kategori'] as $rowStat) {
    $jumlahPerKat[$rowStat['kategori_anggota']] = (int) $rowStat['jumlah'];
}
foreach ($daftar_kategori as $kat):
    $urlKat = 'anggota.php?kategori=' . urlencode($kat);
    if ($kataKunci !== '') {
        $urlKat .= '&q=' . urlencode($kataKunci);
    }
?>
                            <a class="filter-pill<?= $filterKat === $kat ? ' aktif' : '' ?>" href="<?= htmlspecialchars($urlKat) ?>">
                                <?= htmlspecialchars($kat) ?> (<?= $jumlahPerKat[$kat] ?? 0 ?>)
                            </a>
<?php endforeach; ?>
                        </div>
                        <form action="anggota.php" method="get" class="form-inline input-dengan-tombol">
<?php if ($filterKat !== ''): ?>
                            <input type="hidden" name="kategori" value="<?= htmlspecialchars($filterKat) ?>">
<?php endif; ?>
                            <label class="sr-only" for="cari-anggota">Cari anggota</label>
                            <input type="text" id="cari-anggota" name="q" placeholder="Cari nama atau email..." value="<?= htmlspecialchars($kataKunci) ?>">
                            <button type="submit" class="btn btn-kecil">Cari</button>
                        </form>
                    </div>

                    <div class="tabel-wrap">
                        <table class="tabel-data">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Lengkap</th>
                                    <th>Email</th>
                                    <th>Tanggal Lahir</th>
                                    <th>Kategori</th>
                                    <th>Terdaftar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
<?php
$emailSesi = strtolower($_SESSION['email'] ?? '');
foreach ($daftarAnggota as $row):
    $sedangAktif = $emailSesi !== '' && strtolower($row['email']) === $emailSesi;
?>
                                <tr>
                                    <td><?= (int) $row['id_anggota'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($row['nama_lengkap']) ?></strong>
<?php if ($sedangAktif): ?>
                                        <span class="badge-ada">Anda</span>
<?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td><?= htmlspecialchars($row['tanggal_lahir']) ?></td>
                                    <td><?= htmlspecialchars($row['kategori_anggota']) ?></td>
                                    <td><?= htmlspecialchars($row['created_at']) ?></td>
                                    <td>
<?php if (!$sedangAktif): ?>
                                        <form action="anggota.php" method="post" class="form-inline" onsubmit="return confirm('Hapus anggota <?= htmlspecialchars(addslashes($row['nama_lengkap'])) ?>?');">
                                            <input type="hidden" name="tindakan" value="hapus_anggota">
                                            <input type="hidden" name="id_anggota" value="<?= (int) $row['id_anggota'] ?>">
                                            <button type="submit" class="btn btn-bahaya btn-kecil">Hapus</button>
                                        </form>
<?php else: ?>
                                        <span class="kosong">Sedang aktif</span>
<?php endif; ?>
                                    </td>
                                </tr>
<?php endforeach; ?>
<?php if (count($daftarAnggota) === 0): ?>
                                <tr>
                                    <td colspan="7" class="kosong">Tidak ada data anggota yang sesuai.</td>
                                </tr>
<?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
<?php include "layout/footer.php";
