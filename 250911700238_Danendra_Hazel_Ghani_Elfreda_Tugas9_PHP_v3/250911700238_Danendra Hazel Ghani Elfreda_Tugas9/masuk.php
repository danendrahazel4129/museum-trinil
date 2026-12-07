<?php
// masuk.php - Halaman awal: pemisahan Masuk Pengunjung, Daftar Pengunjung, dan Masuk Admin
session_start();
if (isset($_SESSION['role']) || isset($_SESSION['email'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/config/anggota_db.php';
require_once __DIR__ . '/config/admin_auth.php';

// ---------- SEQUENCE: inisialisasi variabel ----------
$usia_minimal    = 10; // usia minimal pendaftar (tahun)
$daftar_kategori = daftarKategoriAnggota();

$aksiGet = $_GET['aksi'] ?? 'masuk';
$aksi    = in_array($aksiGet, ['masuk', 'daftar', 'admin'], true) ? $aksiGet : 'masuk';

$pesan         = '';
$kelas_pesan   = '';   // diterima | ditolak
$nama          = '';
$nama_admin    = '';
$email         = '';
$kategori      = '';
$tanggal_lahir = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $aksiPost = $_POST['aksi'] ?? 'masuk';
    $aksi     = in_array($aksiPost, ['masuk', 'daftar', 'admin'], true) ? $aksiPost : 'masuk';
    $password = $_POST['password'] ?? '';

    if ($aksi === 'admin') {
        $nama_admin = trim($_POST['nama_admin'] ?? '');
        if ($nama_admin === '' || $password === '') {
            $pesan = "Nama admin dan password wajib diisi.";
            $kelas_pesan = "ditolak";
        } else {
            $admin = verifikasiLoginAdmin($pdo, $nama_admin, $password);
            if (!$admin) {
                $pesan = "Nama admin atau password salah.";
                $kelas_pesan = "ditolak";
            } else {
                session_regenerate_id(true);
                $_SESSION['role']       = 'admin';
                $_SESSION['id_admin']   = (int) $admin['id_admin'];
                $_SESSION['nama']       = $admin['nama_admin'];
                $_SESSION['admin_nama'] = $admin['nama_admin'];
                header('Location: index.php');
                exit;
            }
        }
    } elseif ($aksi === 'masuk') {
        $email   = strtolower(trim($_POST['email'] ?? ''));
        $anggota = ($email !== '') ? cariAnggotaByEmail($pdo, $email) : null;

        if ($email === '' || $password === '') {
            $pesan = "Email dan password wajib diisi.";
            $kelas_pesan = "ditolak";
        } elseif (!$anggota) {
            $pesan = "Email belum terdaftar. Silakan daftar terlebih dahulu.";
            $kelas_pesan = "ditolak";
        } elseif (!password_verify($password, $anggota['password'])) {
            $pesan = "Password salah. Silakan coba lagi.";
            $kelas_pesan = "ditolak";
        } else {
            session_regenerate_id(true);
            $_SESSION['role']       = 'pengunjung';
            $_SESSION['id_anggota'] = (int) $anggota['id_anggota'];
            $_SESSION['email']      = $anggota['email'];
            $_SESSION['nama']       = $anggota['nama_lengkap'];
            $_SESSION['kategori']   = $anggota['kategori_anggota'];
            header('Location: index.php');
            exit;
        }
    } else { // aksi daftar (khusus pengunjung)
        $nama          = trim($_POST['nama'] ?? '');
        $email         = strtolower(trim($_POST['email'] ?? ''));
        $kategori      = trim($_POST['kategori'] ?? '');
        $tanggal_lahir = trim($_POST['tanggal_lahir'] ?? '');
        $anggota       = ($email !== '') ? cariAnggotaByEmail($pdo, $email) : null;

        $validasi = validasiDataAnggota($_POST, $usia_minimal);
        if (!$validasi['ok']) {
            $pesan = $validasi['pesan'];
            $kelas_pesan = "ditolak";
        } elseif ($anggota) {
            $pesan = "Email sudah terdaftar. Silakan masuk.";
            $kelas_pesan = "ditolak";
        } else {
            $hasil = daftarAnggota($pdo, $validasi['data']);
            if ($hasil['ok']) {
                $pesan = $hasil['pesan'];
                $kelas_pesan = "diterima";
                $aksi = 'masuk'; // arahkan ke formulir masuk pengunjung, email tetap terisi
                $nama = $kategori = $tanggal_lahir = '';
            } else {
                $pesan = $hasil['pesan'];
                $kelas_pesan = "ditolak";
            }
        }
    }
}

$judulMap = [
    'masuk'  => 'Masuk Pengunjung',
    'daftar' => 'Daftar Pengunjung Baru',
    'admin'  => 'Masuk Admin',
];
?>
<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= htmlspecialchars($judulMap[$aksi]) ?> - Museum Trinil Ngawi</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <div class="container auth-wrap">
            <main class="main-content">
                <header class="site-header">
                    <div class="header-top">
                        <div class="header-teks">
                            <h1>Museum Trinil Ngawi</h1>
                            <p>Pilih masuk sebagai pengunjung, daftar anggota baru, atau masuk sebagai admin</p>
                        </div>
                    </div>
                </header>
                <section class="information">
                    <nav class="tab-auth" aria-label="Pilih jenis akses">
                        <a href="masuk.php?aksi=masuk"<?= $aksi === 'masuk' ? ' aria-current="page"' : '' ?>>Masuk Pengunjung</a>
                        <a href="masuk.php?aksi=daftar"<?= $aksi === 'daftar' ? ' aria-current="page"' : '' ?>>Daftar Pengunjung</a>
                        <a href="masuk.php?aksi=admin"<?= $aksi === 'admin' ? ' aria-current="page"' : '' ?>>Masuk Admin</a>
                    </nav>
                    <h2><?= htmlspecialchars($judulMap[$aksi]) ?></h2>
<?php if ($pesan !== ''): ?>
                    <p class="pesan <?= htmlspecialchars($kelas_pesan) ?>" role="status"><?= htmlspecialchars($pesan) ?></p>
<?php endif; ?>
                    <form action="masuk.php?aksi=<?= htmlspecialchars($aksi) ?>" method="post" class="form-container">
                        <input type="hidden" name="aksi" value="<?= htmlspecialchars($aksi) ?>">
<?php if ($aksi === 'admin'): ?>
                        <div class="form-group">
                            <label for="nama_admin">Nama Admin:</label>
                            <input type="text" id="nama_admin" name="nama_admin" value="<?= htmlspecialchars($nama_admin) ?>" placeholder="Masukkan nama admin" autocomplete="username" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password Admin:</label>
                            <input type="password" id="password" name="password" autocomplete="current-password" required>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-submit">Masuk sebagai Admin</button>
                        </div>
<?php else: ?>
<?php if ($aksi === 'daftar'): ?>
                        <div class="form-group">
                            <label for="nama">Nama Lengkap:</label>
                            <input type="text" id="nama" name="nama" maxlength="150" value="<?= htmlspecialchars($nama) ?>" autocomplete="name" required>
                        </div>
<?php endif; ?>
                        <div class="form-group">
                            <label for="email">Alamat Email:</label>
                            <input type="email" id="email" name="email" maxlength="150" value="<?= htmlspecialchars($email) ?>" placeholder="contoh@email.com" autocomplete="email" required>
                        </div>
<?php if ($aksi === 'daftar'): ?>
                        <div class="form-group">
                            <label for="tanggal_lahir">Tanggal Lahir:</label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= htmlspecialchars($tanggal_lahir) ?>" autocomplete="bday" required>
                        </div>
                        <fieldset class="form-group">
                            <legend>Kategori Anggota:</legend>
                            <div class="radio-group">
<?php foreach ($daftar_kategori as $kat): ?>
                                <label><input type="radio" name="kategori" value="<?= htmlspecialchars($kat) ?>"<?= $kategori === $kat ? ' checked' : '' ?> required> <?= htmlspecialchars($kat) ?></label>
<?php endforeach; ?>
                            </div>
                        </fieldset>
<?php endif; ?>
                        <div class="form-group">
                            <label for="password">Password:</label>
                            <input type="password" id="password" name="password" autocomplete="<?= $aksi === 'daftar' ? 'new-password' : 'current-password' ?>" required>
<?php if ($aksi === 'daftar'): ?>
                            <small class="bantuan">Minimal 6 karakter. Usia pendaftar minimal <?= $usia_minimal ?> tahun.</small>
<?php endif; ?>
                        </div>
<?php if ($aksi === 'daftar'): ?>
                        <div class="form-group">
                            <label for="konfirmasi">Konfirmasi Password:</label>
                            <input type="password" id="konfirmasi" name="konfirmasi" autocomplete="new-password" required>
                        </div>
<?php endif; ?>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-submit"><?= $aksi === 'daftar' ? 'Daftar Sekarang' : 'Masuk' ?></button>
                        </div>
<?php endif; ?>
                    </form>
<?php if ($aksi === 'admin'): ?>
                    <p class="catatan">Halaman khusus pengelola museum. Pengunjung? <a href="masuk.php?aksi=masuk">Masuk di sini</a>.</p>
<?php else: ?>
                    <p class="catatan"><?= $aksi === 'daftar'
                        ? 'Sudah punya akun pengunjung? <a href="masuk.php?aksi=masuk">Masuk di sini</a>.'
                        : 'Belum punya akun pengunjung? <a href="masuk.php?aksi=daftar">Daftar di sini</a>.' ?></p>
<?php endif; ?>
                </section>
                <footer>
                    <p>&copy; <?= date("Y") ?> Museum Trinil Ngawi</p>
                    <p>Website by Danendra Hazel Ghani Elfreda</p>
                    <p>NIM:250911700238</p>
                </footer>
            </main>
        </div>
    </body>
</html>
