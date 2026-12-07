<?php
// kelola_koleksi.php - Manajemen Data Koleksi & Kategori (CRUD) khusus Admin
require_once __DIR__ . '/layout/auth.php';
requireAdmin();
require_once __DIR__ . '/config/koleksi_db.php';

$daftarKategori   = ambilSemuaKategori($pdo);
$daftarIdKategori = array_map(static fn($kat) => (int) $kat['id_kategori'], $daftarKategori);

$aksi        = $_GET['aksi'] ?? 'daftar';
$idEdit      = (int) ($_GET['id'] ?? 0);
$pesan       = '';
$kelasPesan  = '';

if (isset($_SESSION['flash_kelola'])) {
    $pesan      = $_SESSION['flash_kelola']['pesan'] ?? '';
    $kelasPesan = $_SESSION['flash_kelola']['kelas'] ?? '';
    unset($_SESSION['flash_kelola']);
}

$form = [
    'id_koleksi'       => 0,
    'nomor_inventaris' => '',
    'nama_koleksi'     => '',
    'id_kategori_fk'   => $daftarIdKategori[0] ?? 0,
    'masa_keberadaan'  => '',
    'tahun_perolehan'  => date('Y'),
    'deskripsi'        => '',
    'ringkasan_video'  => '',
    'aset_gambar'      => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $tindakan = $_POST['tindakan'] ?? '';

    if ($tindakan === 'simpan_koleksi' || $tindakan === 'ubah_koleksi') {
        $idTarget = (int) ($_POST['id_koleksi'] ?? 0);
        $validasi = validasiDataKoleksi($_POST, $daftarIdKategori);

        // Pertahankan isi form jika validasi atau simpan gagal
        $form = [
            'id_koleksi'       => $idTarget,
            'nomor_inventaris' => trim($_POST['nomor_inventaris'] ?? ''),
            'nama_koleksi'     => trim($_POST['nama_koleksi'] ?? ''),
            'id_kategori_fk'   => (int) ($_POST['id_kategori_fk'] ?? 0),
            'masa_keberadaan'  => trim($_POST['masa_keberadaan'] ?? ''),
            'tahun_perolehan'  => trim((string) ($_POST['tahun_perolehan'] ?? '')),
            'deskripsi'        => trim($_POST['deskripsi'] ?? ''),
            'ringkasan_video'  => trim($_POST['ringkasan_video'] ?? ''),
            'aset_gambar'      => trim($_POST['aset_gambar'] ?? ''),
        ];
        $aksi = ($tindakan === 'ubah_koleksi') ? 'edit' : 'tambah';

        if (!$validasi['ok']) {
            $pesan      = $validasi['pesan'];
            $kelasPesan = 'ditolak';
        } else {
            $hasil = ($tindakan === 'ubah_koleksi')
                ? perbaruiKoleksi($pdo, $idTarget, $validasi['data'])
                : tambahKoleksi($pdo, $validasi['data']);

            if ($hasil['ok']) {
                $_SESSION['flash_kelola'] = ['pesan' => $hasil['pesan'], 'kelas' => 'diterima'];
                header('Location: kelola_koleksi.php');
                exit;
            }
            $pesan      = $hasil['pesan'];
            $kelasPesan = 'ditolak';
        }
    } elseif ($tindakan === 'hapus_koleksi') {
        $hasil = hapusKoleksi($pdo, (int) ($_POST['id_koleksi'] ?? 0));
        $_SESSION['flash_kelola'] = [
            'pesan' => $hasil['pesan'],
            'kelas' => $hasil['ok'] ? 'diterima' : 'ditolak',
        ];
        header('Location: kelola_koleksi.php');
        exit;
    } elseif ($tindakan === 'tambah_kategori') {
        $hasil = tambahKategori($pdo, $_POST['nama_kategori'] ?? '');
        $_SESSION['flash_kelola'] = [
            'pesan' => $hasil['pesan'],
            'kelas' => $hasil['ok'] ? 'diterima' : 'ditolak',
        ];
        header('Location: kelola_koleksi.php');
        exit;
    } elseif ($tindakan === 'hapus_kategori') {
        $hasil = hapusKategori($pdo, (int) ($_POST['id_kategori'] ?? 0));
        $_SESSION['flash_kelola'] = [
            'pesan' => $hasil['pesan'],
            'kelas' => $hasil['ok'] ? 'diterima' : 'ditolak',
        ];
        header('Location: kelola_koleksi.php');
        exit;
    }
} elseif ($aksi === 'edit' && $idEdit > 0) {
    $dataEdit = ambilDetailKoleksi($pdo, $idEdit);
    if ($dataEdit) {
        $form = [
            'id_koleksi'       => (int) $dataEdit['id_koleksi'],
            'nomor_inventaris' => $dataEdit['nomor_inventaris'],
            'nama_koleksi'     => $dataEdit['nama_koleksi'],
            'id_kategori_fk'   => (int) $dataEdit['id_kategori_fk'],
            'masa_keberadaan'  => $dataEdit['masa_keberadaan'] ?? '',
            'tahun_perolehan'  => (string) $dataEdit['tahun_perolehan'],
            'deskripsi'        => $dataEdit['deskripsi'] ?? '',
            'ringkasan_video'  => $dataEdit['ringkasan_video'] ?? '',
            'aset_gambar'      => $dataEdit['aset_gambar'] ?? '',
        ];
    } else {
        $pesan      = 'Data koleksi yang akan diubah tidak ditemukan.';
        $kelasPesan = 'ditolak';
        $aksi       = 'daftar';
    }
}

$daftarKategori = ambilSemuaKategori($pdo);
$daftarKoleksi  = ambilDaftarKoleksi($pdo);
$daftarAsetFoto = daftarFileAsetGambar();

$judul_halaman   = "Kelola Koleksi";
$judul_header    = "KELOLA DATA KOLEKSI MUSEUM TRINIL";
$subjudul_header = "Tambah, ubah, dan hapus data koleksi serta kategori pada database db_glam_museum_trinil";
include "layout/header.php";
?>
<?php if ($pesan !== ''): ?>
                <p class="pesan <?= htmlspecialchars($kelasPesan) ?>" role="status"><?= htmlspecialchars($pesan) ?></p>
<?php endif; ?>

<?php if ($aksi === 'tambah' || $aksi === 'edit'): ?>
                <section class="information" aria-labelledby="judul-form-koleksi">
                    <div class="section-head">
                        <h2 id="judul-form-koleksi"><?= $aksi === 'edit' ? 'Ubah Data Koleksi' : 'Tambah Koleksi Baru' ?></h2>
                        <a href="kelola_koleksi.php" class="btn btn-download btn-kecil">Batal &amp; Kembali</a>
                    </div>
                    <form action="kelola_koleksi.php?aksi=<?= $aksi ?><?= $aksi === 'edit' ? '&amp;id=' . (int) $form['id_koleksi'] : '' ?>" method="post" class="form-container">
                        <input type="hidden" name="tindakan" value="<?= $aksi === 'edit' ? 'ubah_koleksi' : 'simpan_koleksi' ?>">
<?php if ($aksi === 'edit'): ?>
                        <input type="hidden" name="id_koleksi" value="<?= (int) $form['id_koleksi'] ?>">
<?php endif; ?>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nomor_inventaris">Nomor Inventaris:</label>
                                <input type="text" id="nomor_inventaris" name="nomor_inventaris" maxlength="30" placeholder="Contoh: TRN-013" value="<?= htmlspecialchars($form['nomor_inventaris']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="tahun_perolehan">Tahun Perolehan:</label>
                                <input type="number" id="tahun_perolehan" name="tahun_perolehan" min="1800" max="<?= (int) date('Y') + 1 ?>" value="<?= htmlspecialchars((string) $form['tahun_perolehan']) ?>" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nama_koleksi">Nama Koleksi:</label>
                                <input type="text" id="nama_koleksi" name="nama_koleksi" maxlength="150" placeholder="Contoh: Fosil Gigi Stegodon" value="<?= htmlspecialchars($form['nama_koleksi']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="id_kategori_fk">Kategori:</label>
                                <select id="id_kategori_fk" name="id_kategori_fk" required>
<?php foreach ($daftarKategori as $kat): ?>
                                    <option value="<?= (int) $kat['id_kategori'] ?>"<?= (int) $form['id_kategori_fk'] === (int) $kat['id_kategori'] ? ' selected' : '' ?>>
                                        <?= htmlspecialchars($kat['nama_kategori']) ?>
                                    </option>
<?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="masa_keberadaan">Masa Keberadaan (opsional):</label>
                            <input type="text" id="masa_keberadaan" name="masa_keberadaan" maxlength="100" placeholder="Contoh: Pleistosen Tengah" value="<?= htmlspecialchars($form['masa_keberadaan']) ?>">
                        </div>
                        <div class="form-group">
                            <label for="aset_gambar">Lokasi / Path Foto Koleksi (opsional):</label>
                            <input type="text" id="aset_gambar" name="aset_gambar" list="daftar-aset-gambar" maxlength="255" placeholder="Contoh: aset gambar/fosil fauna/Stegodon_ganesaDB.jpg atau salin path Windows" value="<?= htmlspecialchars($form['aset_gambar']) ?>">
                            <datalist id="daftar-aset-gambar">
<?php foreach ($daftarAsetFoto as $fileFoto): ?>
                                <option value="<?= htmlspecialchars($fileFoto) ?>">
<?php endforeach; ?>
                            </datalist>
                            <small class="bantuan">Bisa diisi path relatif, path file/folder Windows (hasil Copy as path), atau URL gambar.</small>
                        </div>
                        <div class="form-group">
                            <label for="deskripsi">Deskripsi (opsional):</label>
                            <textarea id="deskripsi" name="deskripsi" rows="4" placeholder="Penjelasan ringkas mengenai sejarah, ciri fisik, atau temuan koleksi..."><?= htmlspecialchars($form['deskripsi']) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="ringkasan_video">Ringkasan Video (opsional):</label>
                            <textarea id="ringkasan_video" name="ringkasan_video" rows="2" placeholder="Ringkasan materi video penjelasan koleksi..."><?= htmlspecialchars($form['ringkasan_video']) ?></textarea>
                        </div>
                        <div class="form-actions aksi-grup">
                            <button type="submit" class="btn"><?= $aksi === 'edit' ? 'Simpan Perubahan' : 'Simpan Koleksi' ?></button>
                            <a href="kelola_koleksi.php" class="btn btn-download">Batal</a>
                        </div>
                    </form>
                </section>
<?php endif; ?>

                <section class="information" aria-labelledby="judul-tabel-koleksi">
                    <div class="section-head">
                        <h2 id="judul-tabel-koleksi">Daftar Koleksi (<?= count($daftarKoleksi) ?>)</h2>
                        <a href="kelola_koleksi.php?aksi=tambah" class="btn btn-kecil">+ Tambah Koleksi</a>
                    </div>
                    <div class="tabel-wrap">
                        <table class="tabel-data">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Koleksi</th>
                                    <th>Kategori</th>
                                    <th>Masa Keberadaan</th>
                                    <th>Tahun</th>
                                    <th>Foto</th>
                                    <th>Deskripsi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
<?php foreach ($daftarKoleksi as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['nomor_inventaris']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['nama_koleksi']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
                                    <td><?= $row['masa_keberadaan'] ? htmlspecialchars($row['masa_keberadaan']) : '<span class="kosong">-</span>' ?></td>
                                    <td><?= (int) $row['tahun_perolehan'] ?></td>
                                    <td><?= resolusiUrlGambar($row) !== null ? '<span class="badge-ada">Ada</span>' : '<span class="kosong">Kosong</span>' ?></td>
                                    <td><?= $row['deskripsi'] ? '<span class="badge-ada">Terisi</span>' : '<span class="kosong">Kosong</span>' ?></td>
                                    <td>
                                        <div class="aksi-grup">
                                            <a href="katalog.php?id=<?= (int) $row['id_koleksi'] ?>" class="btn btn-download btn-kecil">Detail</a>
                                            <a href="kelola_koleksi.php?aksi=edit&amp;id=<?= (int) $row['id_koleksi'] ?>" class="btn btn-kecil">Edit</a>
                                            <form action="kelola_koleksi.php" method="post" class="form-inline" onsubmit="return confirm('Hapus koleksi <?= htmlspecialchars(addslashes($row['nama_koleksi'])) ?>?');">
                                                <input type="hidden" name="tindakan" value="hapus_koleksi">
                                                <input type="hidden" name="id_koleksi" value="<?= (int) $row['id_koleksi'] ?>">
                                                <button type="submit" class="btn btn-bahaya btn-kecil">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
<?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="information" aria-labelledby="judul-kategori">
                    <h2 id="judul-kategori">Kelola Kategori Koleksi (<?= count($daftarKategori) ?>)</h2>
                    <form action="kelola_koleksi.php" method="post" class="form-kategori-baru">
                        <input type="hidden" name="tindakan" value="tambah_kategori">
                        <div class="form-group">
                            <label for="nama_kategori">Tambah Kategori Baru:</label>
                            <div class="input-dengan-tombol">
                                <input type="text" id="nama_kategori" name="nama_kategori" maxlength="100" placeholder="Nama kategori baru..." required>
                                <button type="submit" class="btn">Tambah Kategori</button>
                            </div>
                        </div>
                    </form>
                    <div class="tabel-wrap">
                        <table class="tabel-data">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Kategori</th>
                                    <th>Jumlah Koleksi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
<?php foreach ($daftarKategori as $kat): ?>
                                <tr>
                                    <td><?= (int) $kat['id_kategori'] ?></td>
                                    <td><?= htmlspecialchars($kat['nama_kategori']) ?></td>
                                    <td><?= (int) $kat['jumlah_koleksi'] ?> koleksi</td>
                                    <td>
<?php if ((int) $kat['jumlah_koleksi'] === 0): ?>
                                        <form action="kelola_koleksi.php" method="post" class="form-inline" onsubmit="return confirm('Hapus kategori <?= htmlspecialchars(addslashes($kat['nama_kategori'])) ?>?');">
                                            <input type="hidden" name="tindakan" value="hapus_kategori">
                                            <input type="hidden" name="id_kategori" value="<?= (int) $kat['id_kategori'] ?>">
                                            <button type="submit" class="btn btn-bahaya btn-kecil">Hapus</button>
                                        </form>
<?php else: ?>
                                        <span class="kosong">Dipakai koleksi</span>
<?php endif; ?>
                                    </td>
                                </tr>
<?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
<?php include "layout/footer.php";
