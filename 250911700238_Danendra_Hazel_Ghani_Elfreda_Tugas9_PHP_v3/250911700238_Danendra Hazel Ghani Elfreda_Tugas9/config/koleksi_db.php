<?php
/**
 * config/koleksi_db.php
 * Fungsi akses database (CRUD & query) untuk tabel kategori dan koleksi
 * pada database db_glam_museum_trinil.
 */

require_once __DIR__ . '/koneksi.php';

/**
 * Mengambil seluruh kategori beserta jumlah koleksinya.
 */
function ambilSemuaKategori(PDO $pdo): array
{
    $sql = "SELECT kat.id_kategori, kat.nama_kategori, COUNT(k.id_koleksi) AS jumlah_koleksi
            FROM kategori kat
            LEFT JOIN koleksi k ON k.id_kategori_fk = kat.id_kategori
            GROUP BY kat.id_kategori, kat.nama_kategori
            ORDER BY kat.id_kategori ASC";
    return $pdo->query($sql)->fetchAll();
}

/**
 * Mengambil daftar koleksi dengan filter opsional kata kunci dan kategori.
 */
function ambilDaftarKoleksi(PDO $pdo, string $kataKunci = '', int $idKategori = 0): array
{
    $kondisi = [];
    $params  = [];

    if ($kataKunci !== '') {
        $kondisi[] = "(k.nama_koleksi LIKE :q1
                       OR k.nomor_inventaris LIKE :q2
                       OR COALESCE(k.masa_keberadaan, '') LIKE :q3
                       OR kat.nama_kategori LIKE :q4
                       OR COALESCE(k.deskripsi, '') LIKE :q5)";
        $like = '%' . $kataKunci . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
        $params[':q5'] = $like;
    }

    if ($idKategori > 0) {
        $kondisi[] = "k.id_kategori_fk = :id_kategori";
        $params[':id_kategori'] = $idKategori;
    }

    $where = $kondisi ? ('WHERE ' . implode(' AND ', $kondisi)) : '';
    $sql = "SELECT k.*, kat.nama_kategori
            FROM koleksi k
            INNER JOIN kategori kat ON k.id_kategori_fk = kat.id_kategori
            {$where}
            ORDER BY k.id_koleksi ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Mengambil satu data koleksi berdasarkan id_koleksi.
 */
function ambilDetailKoleksi(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $sql = "SELECT k.*, kat.nama_kategori
            FROM koleksi k
            INNER JOIN kategori kat ON k.id_kategori_fk = kat.id_kategori
            WHERE k.id_koleksi = :id
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $hasil = $stmt->fetch();

    return $hasil ?: null;
}

/**
 * Mengambil ringkasan statistik koleksi untuk halaman Beranda.
 */
function ambilStatistikKoleksi(PDO $pdo): array
{
    $ringkas = $pdo->query(
        "SELECT COUNT(*) AS total_koleksi,
                MIN(tahun_perolehan) AS tahun_awal,
                MAX(tahun_perolehan) AS tahun_akhir
         FROM koleksi"
    )->fetch();

    $perKategori = ambilSemuaKategori($pdo);

    return [
        'total_koleksi'  => (int) ($ringkas['total_koleksi'] ?? 0),
        'total_kategori' => count($perKategori),
        'tahun_awal'     => $ringkas['tahun_awal'] ?? null,
        'tahun_akhir'    => $ringkas['tahun_akhir'] ?? null,
        'per_kategori'   => $perKategori,
    ];
}

/**
 * Validasi input formulir koleksi sebelum simpan/ubah.
 */
function validasiDataKoleksi(array $input, array $daftarIdKategori): array
{
    $nomorInventaris = strtoupper(trim($input['nomor_inventaris'] ?? ''));
    $namaKoleksi     = trim($input['nama_koleksi'] ?? '');
    $idKategoriFk    = (int) ($input['id_kategori_fk'] ?? 0);
    $masaKeberadaan  = trim($input['masa_keberadaan'] ?? '');
    $tahunRaw        = trim((string) ($input['tahun_perolehan'] ?? ''));
    $deskripsi       = trim($input['deskripsi'] ?? '');
    $ringkasanVideo  = trim($input['ringkasan_video'] ?? '');
    $asetGambar      = trim($input['aset_gambar'] ?? '', " \t\n\r\0\x0B\"'");

    $tahunSekarang = (int) date('Y') + 1;

    if ($nomorInventaris === '' || $namaKoleksi === '' || $idKategoriFk <= 0 || $tahunRaw === '') {
        return ['ok' => false, 'pesan' => 'Nomor inventaris, nama koleksi, kategori, dan tahun perolehan wajib diisi.'];
    }
    if (strlen($nomorInventaris) > 30) {
        return ['ok' => false, 'pesan' => 'Nomor inventaris maksimal 30 karakter.'];
    }
    if (strlen($namaKoleksi) > 150) {
        return ['ok' => false, 'pesan' => 'Nama koleksi maksimal 150 karakter.'];
    }
    if (strlen($asetGambar) > 255) {
        return ['ok' => false, 'pesan' => 'Lokasi/URL aset gambar maksimal 255 karakter.'];
    }
    if (!in_array($idKategoriFk, $daftarIdKategori, true)) {
        return ['ok' => false, 'pesan' => 'Kategori yang dipilih tidak valid.'];
    }
    if (!ctype_digit($tahunRaw) || (int) $tahunRaw < 1800 || (int) $tahunRaw > $tahunSekarang) {
        return ['ok' => false, 'pesan' => "Tahun perolehan harus berupa angka antara 1800 hingga {$tahunSekarang}."];
    }

    return [
        'ok'   => true,
        'data' => [
            'nomor_inventaris' => $nomorInventaris,
            'nama_koleksi'     => $namaKoleksi,
            'masa_keberadaan'  => $masaKeberadaan !== '' ? $masaKeberadaan : null,
            'id_kategori_fk'   => $idKategoriFk,
            'tahun_perolehan'  => (int) $tahunRaw,
            'deskripsi'        => $deskripsi !== '' ? $deskripsi : null,
            'ringkasan_video'  => $ringkasanVideo !== '' ? $ringkasanVideo : null,
            'aset_gambar'      => $asetGambar !== '' ? $asetGambar : null,
        ],
    ];
}

/**
 * Menyimpan koleksi baru ke tabel koleksi.
 */
function tambahKoleksi(PDO $pdo, array $data): array
{
    try {
        $sql = "INSERT INTO koleksi
                (nomor_inventaris, nama_koleksi, masa_keberadaan, id_kategori_fk, tahun_perolehan, deskripsi, ringkasan_video, aset_gambar)
                VALUES
                (:nomor_inventaris, :nama_koleksi, :masa_keberadaan, :id_kategori_fk, :tahun_perolehan, :deskripsi, :ringkasan_video, :aset_gambar)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nomor_inventaris' => $data['nomor_inventaris'],
            ':nama_koleksi'     => $data['nama_koleksi'],
            ':masa_keberadaan'  => $data['masa_keberadaan'],
            ':id_kategori_fk'   => $data['id_kategori_fk'],
            ':tahun_perolehan'  => $data['tahun_perolehan'],
            ':deskripsi'        => $data['deskripsi'],
            ':ringkasan_video'  => $data['ringkasan_video'],
            ':aset_gambar'      => $data['aset_gambar'] ?? null,
        ]);
        return ['ok' => true, 'id' => (int) $pdo->lastInsertId(), 'pesan' => 'Koleksi baru berhasil ditambahkan ke database.'];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'pesan' => 'Nomor inventaris sudah terdaftar. Gunakan nomor inventaris yang berbeda.'];
        }
        return ['ok' => false, 'pesan' => 'Gagal menyimpan koleksi ke database.'];
    }
}

/**
 * Memperbarui data koleksi yang sudah ada.
 */
function perbaruiKoleksi(PDO $pdo, int $id, array $data): array
{
    try {
        $sql = "UPDATE koleksi
                SET nomor_inventaris = :nomor_inventaris,
                    nama_koleksi     = :nama_koleksi,
                    masa_keberadaan  = :masa_keberadaan,
                    id_kategori_fk   = :id_kategori_fk,
                    tahun_perolehan  = :tahun_perolehan,
                    deskripsi        = :deskripsi,
                    ringkasan_video  = :ringkasan_video,
                    aset_gambar      = :aset_gambar
                WHERE id_koleksi = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nomor_inventaris' => $data['nomor_inventaris'],
            ':nama_koleksi'     => $data['nama_koleksi'],
            ':masa_keberadaan'  => $data['masa_keberadaan'],
            ':id_kategori_fk'   => $data['id_kategori_fk'],
            ':tahun_perolehan'  => $data['tahun_perolehan'],
            ':deskripsi'        => $data['deskripsi'],
            ':ringkasan_video'  => $data['ringkasan_video'],
            ':aset_gambar'      => $data['aset_gambar'] ?? null,
            ':id'               => $id,
        ]);
        return ['ok' => true, 'pesan' => 'Data koleksi berhasil diperbarui.'];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'pesan' => 'Nomor inventaris sudah digunakan oleh koleksi lain.'];
        }
        return ['ok' => false, 'pesan' => 'Gagal memperbarui data koleksi.'];
    }
}

/**
 * Menghapus koleksi berdasarkan id_koleksi.
 */
function hapusKoleksi(PDO $pdo, int $id): array
{
    if ($id <= 0) {
        return ['ok' => false, 'pesan' => 'ID koleksi tidak valid.'];
    }
    $stmt = $pdo->prepare("DELETE FROM koleksi WHERE id_koleksi = :id");
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        return ['ok' => false, 'pesan' => 'Koleksi tidak ditemukan atau sudah dihapus.'];
    }
    return ['ok' => true, 'pesan' => 'Koleksi berhasil dihapus dari database.'];
}

/**
 * Menambahkan kategori baru ke tabel kategori.
 */
function tambahKategori(PDO $pdo, string $namaKategori): array
{
    $nama = trim($namaKategori);
    if ($nama === '') {
        return ['ok' => false, 'pesan' => 'Nama kategori tidak boleh kosong.'];
    }
    if (strlen($nama) > 100) {
        return ['ok' => false, 'pesan' => 'Nama kategori maksimal 100 karakter.'];
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori) VALUES (:nama)");
        $stmt->execute([':nama' => $nama]);
        return ['ok' => true, 'pesan' => "Kategori \"{$nama}\" berhasil ditambahkan."];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'pesan' => "Kategori \"{$nama}\" sudah ada."];
        }
        return ['ok' => false, 'pesan' => 'Gagal menambahkan kategori.'];
    }
}

/**
 * Menghapus kategori jika tidak sedang dipakai oleh data koleksi.
 */
function hapusKategori(PDO $pdo, int $id): array
{
    if ($id <= 0) {
        return ['ok' => false, 'pesan' => 'ID kategori tidak valid.'];
    }
    try {
        $stmt = $pdo->prepare("DELETE FROM kategori WHERE id_kategori = :id");
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() === 0) {
            return ['ok' => false, 'pesan' => 'Kategori tidak ditemukan.'];
        }
        return ['ok' => true, 'pesan' => 'Kategori berhasil dihapus.'];
    } catch (PDOException $e) {
        return ['ok' => false, 'pesan' => 'Kategori tidak dapat dihapus karena masih digunakan oleh koleksi.'];
    }
}

/**
 * Mengubah path relatif file lokal menjadi URL aman untuk tag <img>.
 */
function encodePathUrl(string $relPath): string
{
    $segmen = array_map('rawurlencode', explode('/', ltrim($relPath, '/')));
    return implode('/', $segmen);
}

/**
 * Mendaftar seluruh file gambar yang ada di folder "aset gambar".
 */
function daftarFileAsetGambar(): array
{
    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $asetDir = $appRoot . '/aset gambar';
    if (!is_dir($asetDir)) {
        return [];
    }

    $hasil = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($asetDir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $ext = strtolower($file->getExtension());
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $full = str_replace('\\', '/', $file->getPathname());
            $hasil[] = ltrim(substr($full, strlen($appRoot)), '/');
        }
    }
    sort($hasil);
    return $hasil;
}

/**
 * Mengonversi nilai kolom aset_gambar (path Windows, path folder, path relatif, atau URL)
 * menjadi URL yang dapat dimuat oleh browser.
 */
function resolusiUrlGambar(array $koleksi): ?string
{
    $raw = trim((string) ($koleksi['aset_gambar'] ?? ''), " \t\n\r\0\x0B\"'");
    if ($raw === '') {
        return null;
    }

    if (preg_match('#^https?://#i', $raw)) {
        return $raw;
    }

    $norm    = str_replace('\\', '/', $raw);
    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));

    // Potong prefix direktori aplikasi jika pengguna menyalin full path Windows (C:\xampp\htdocs\...\...)
    if (stripos($norm, $appRoot . '/') === 0) {
        $relPath = substr($norm, strlen($appRoot) + 1);
    } elseif (strcasecmp(rtrim($norm, '/'), $appRoot) === 0) {
        $relPath = '';
    } elseif (preg_match('#(?:^|/)(aset gambar(?:/.*)?)$#i', $norm, $m)) {
        $relPath = $m[1];
    } else {
        $relPath = ltrim($norm, '/');
    }

    $relPath = rtrim($relPath, '/');
    $absPath = $relPath !== '' ? ($appRoot . '/' . $relPath) : $appRoot;

    if (is_file($absPath)) {
        return encodePathUrl($relPath);
    }

    // Jika pengguna menyalin lokasi folder, cari file gambar di dalam folder tersebut
    if (is_dir($absPath)) {
        $kandidat = [];
        foreach (scandir($absPath) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $subAbs = $absPath . '/' . $item;
            if (is_file($subAbs) && preg_match('/\.(jpe?g|png|webp|gif)$/i', $item)) {
                $kandidat[] = $item;
            }
        }
        if (!empty($kandidat)) {
            $kataCari = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) ($koleksi['nama_koleksi'] ?? '')));
            $kodeCari = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) ($koleksi['nomor_inventaris'] ?? '')));
            $terpilih = $kandidat[0];
            foreach ($kandidat as $fileNama) {
                $namaBersih = strtolower(preg_replace('/[^a-z0-9]+/i', '', pathinfo($fileNama, PATHINFO_FILENAME)));
                if (($kataCari !== '' && strpos($namaBersih, $kataCari) !== false)
                    || ($kodeCari !== '' && strpos($namaBersih, $kodeCari) !== false)) {
                    $terpilih = $fileNama;
                    break;
                }
            }
            $relDipilih = ($relPath !== '' ? $relPath . '/' : '') . $terpilih;
            return encodePathUrl($relDipilih);
        }
    }

    return null;
}

/**
 * Menghasilkan tampilan foto dari kolom aset_gambar (jika valid)
 * atau visual ilustrasi SVG museum sesuai kategori koleksi sebagai cadangan.
 */
function renderVisualKoleksi(array $koleksi): string
{
    $kode     = htmlspecialchars($koleksi['nomor_inventaris'] ?? '');
    $nama     = htmlspecialchars($koleksi['nama_koleksi'] ?? 'Koleksi Museum Trinil');
    $kategori = htmlspecialchars($koleksi['nama_kategori'] ?? '');
    $urlFoto  = resolusiUrlGambar($koleksi);

    if ($urlFoto !== null) {
        $src = htmlspecialchars($urlFoto);
        return <<<HTML
<div class="koleksi-foto-wrap">
    <span class="koleksi-kode">{$kode}</span>
    <img src="{$src}" alt="{$nama}" loading="lazy">
</div>
HTML;
    }

    $idKat = (int) ($koleksi['id_kategori_fk'] ?? 0);

    // Pilih ikon SVG sederhana sesuai kategori
    if ($idKat === 1) {
        // Fosil Manusia Purba (siluet tengkorak)
        $ikon = '<path d="M32 12c-11 0-19 8-19 18 0 6 3 11 7 14v5h24v-5c4-3 7-8 7-14 0-10-8-18-19-18zm-7 21a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm14 0a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm-10 10h6v4h-6v-4z" fill="currentColor"/>';
    } elseif ($idKat === 2) {
        // Fosil Fauna (siluet gading / tanduk purba)
        $ikon = '<path d="M14 42c6-2 11-7 13-15 2-7 8-13 18-15-4 6-4 13 1 19 4 5 4 12-1 17H14v-6zm19-20a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" fill="currentColor"/>';
    } else {
        // Alat Batu & Artefak (siluet kapak batu)
        $ikon = '<path d="M32 10l14 14-6 22H24L18 24 32 10zm0 8l-6 7 3 13h6l3-13-6-7z" fill="currentColor"/>';
    }

    return <<<HTML
<div class="koleksi-visual" aria-hidden="true">
    <span class="koleksi-kode">{$kode}</span>
    <svg viewBox="0 0 64 64" class="koleksi-ikon" focusable="false">{$ikon}</svg>
    <span class="koleksi-kat-label">{$kategori}</span>
</div>
HTML;
}
