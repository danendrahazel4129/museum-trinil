<?php
/**
 * config/anggota_db.php
 * Fungsi akses database untuk tabel anggota pada db_glam_museum_trinil.
 */

require_once __DIR__ . '/koneksi.php';

/**
 * Mengambil satu data anggota berdasarkan alamat email.
 */
function cariAnggotaByEmail(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id_anggota, nama_lengkap, email, tanggal_lahir, kategori_anggota, password, created_at
         FROM anggota
         WHERE email = :email
         LIMIT 1"
    );
    $stmt->execute([':email' => strtolower(trim($email))]);
    $hasil = $stmt->fetch();

    return $hasil ?: null;
}

/**
 * Mengambil satu data anggota berdasarkan id_anggota.
 */
function cariAnggotaById(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT id_anggota, nama_lengkap, email, tanggal_lahir, kategori_anggota, created_at
         FROM anggota
         WHERE id_anggota = :id
         LIMIT 1"
    );
    $stmt->execute([':id' => $id]);
    $hasil = $stmt->fetch();

    return $hasil ?: null;
}

/**
 * Daftar kategori anggota yang valid sesuai ENUM tabel anggota.
 */
function daftarKategoriAnggota(): array
{
    return ['Pelajar/Mahasiswa', 'Umum', 'Peneliti'];
}

/**
 * Validasi input pendaftaran anggota baru.
 */
function validasiDataAnggota(array $input, int $usiaMinimal = 10): array
{
    $nama          = trim($input['nama'] ?? '');
    $email         = strtolower(trim($input['email'] ?? ''));
    $tanggalLahir  = trim($input['tanggal_lahir'] ?? '');
    $kategori      = trim($input['kategori'] ?? '');
    $password      = $input['password'] ?? '';
    $konfirmasi    = $input['konfirmasi'] ?? '';
    $daftarKat     = daftarKategoriAnggota();

    $lahir      = DateTime::createFromFormat('Y-m-d', $tanggalLahir);
    $hariIni    = new DateTime('today');
    $lahirValid = $lahir !== false && $lahir->format('Y-m-d') === $tanggalLahir && $lahir <= $hariIni;
    $usia       = $lahirValid ? $lahir->diff($hariIni)->y : 0;

    if ($nama === '' || $email === '' || $tanggalLahir === '' || $kategori === '' || $password === '' || $konfirmasi === '') {
        return ['ok' => false, 'pesan' => 'Semua kolom wajib diisi.'];
    }
    if (strlen($nama) > 150) {
        return ['ok' => false, 'pesan' => 'Nama lengkap maksimal 150 karakter.'];
    }
    if (!$lahirValid) {
        return ['ok' => false, 'pesan' => 'Tanggal lahir tidak valid.'];
    }
    if ($usia < $usiaMinimal) {
        return ['ok' => false, 'pesan' => "Usia pendaftar minimal {$usiaMinimal} tahun."];
    }
    if (!in_array($kategori, $daftarKat, true)) {
        return ['ok' => false, 'pesan' => 'Kategori anggota tidak valid.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        return ['ok' => false, 'pesan' => 'Format alamat email tidak valid.'];
    }
    if (strlen($password) < 6) {
        return ['ok' => false, 'pesan' => 'Password minimal 6 karakter.'];
    }
    if ($password !== $konfirmasi) {
        return ['ok' => false, 'pesan' => 'Konfirmasi password tidak sama.'];
    }

    return [
        'ok'   => true,
        'data' => [
            'nama_lengkap'     => $nama,
            'email'            => $email,
            'tanggal_lahir'    => $tanggalLahir,
            'kategori_anggota' => $kategori,
            'password'         => $password,
        ],
    ];
}

/**
 * Mendaftarkan anggota baru ke tabel anggota.
 */
function daftarAnggota(PDO $pdo, array $data): array
{
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO anggota (nama_lengkap, email, tanggal_lahir, kategori_anggota, password)
             VALUES (:nama_lengkap, :email, :tanggal_lahir, :kategori_anggota, :password)"
        );
        $stmt->execute([
            ':nama_lengkap'     => $data['nama_lengkap'],
            ':email'            => strtolower(trim($data['email'])),
            ':tanggal_lahir'    => $data['tanggal_lahir'],
            ':kategori_anggota' => $data['kategori_anggota'],
            ':password'         => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);
        return [
            'ok'    => true,
            'id'    => (int) $pdo->lastInsertId(),
            'pesan' => 'Pendaftaran diterima. Silakan masuk dengan akun Anda.',
        ];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'pesan' => 'Email sudah terdaftar. Silakan masuk.'];
        }
        return ['ok' => false, 'pesan' => 'Gagal menyimpan data anggota ke database.'];
    }
}

/**
 * Mengambil daftar anggota dengan filter opsional kata kunci dan kategori_anggota.
 */
function ambilDaftarAnggota(PDO $pdo, string $kataKunci = '', string $kategori = ''): array
{
    $kondisi = [];
    $params  = [];

    if ($kataKunci !== '') {
        $kondisi[] = "(nama_lengkap LIKE :q1 OR email LIKE :q2 OR kategori_anggota LIKE :q3)";
        $like = '%' . $kataKunci . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }

    if ($kategori !== '') {
        $kondisi[] = "kategori_anggota = :kategori";
        $params[':kategori'] = $kategori;
    }

    $where = $kondisi ? ('WHERE ' . implode(' AND ', $kondisi)) : '';
    $sql = "SELECT id_anggota, nama_lengkap, email, tanggal_lahir, kategori_anggota, created_at
            FROM anggota
            {$where}
            ORDER BY id_anggota DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Mengambil ringkasan jumlah anggota total dan per kategori.
 */
function ambilStatistikAnggota(PDO $pdo): array
{
    $total = (int) $pdo->query("SELECT COUNT(*) FROM anggota")->fetchColumn();
    $rows  = $pdo->query(
        "SELECT kategori_anggota, COUNT(*) AS jumlah
         FROM anggota
         GROUP BY kategori_anggota
         ORDER BY kategori_anggota ASC"
    )->fetchAll();

    return [
        'total_anggota' => $total,
        'per_kategori'  => $rows,
    ];
}

/**
 * Menghapus anggota berdasarkan id_anggota.
 */
function hapusAnggota(PDO $pdo, int $id): array
{
    if ($id <= 0) {
        return ['ok' => false, 'pesan' => 'ID anggota tidak valid.'];
    }

    $stmt = $pdo->prepare("DELETE FROM anggota WHERE id_anggota = :id");
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        return ['ok' => false, 'pesan' => 'Data anggota tidak ditemukan.'];
    }
    return ['ok' => true, 'pesan' => 'Data anggota berhasil dihapus dari database.'];
}
