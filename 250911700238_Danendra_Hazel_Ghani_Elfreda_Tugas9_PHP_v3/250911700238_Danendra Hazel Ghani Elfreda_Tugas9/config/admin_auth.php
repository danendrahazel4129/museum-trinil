<?php
/**
 * config/admin_auth.php
 * Fungsi autentikasi admin yang terhubung ke tabel admin pada db_glam_museum_trinil.
 */

require_once __DIR__ . '/koneksi.php';

/**
 * Memeriksa kredensial login admin (nama_admin dan password) dari tabel admin.
 * Mengembalikan data baris admin jika valid, atau null jika gagal.
 */
function verifikasiLoginAdmin(PDO $pdo, string $namaAdmin, string $password): ?array
{
    $nama = trim($namaAdmin);
    if ($nama === '' || $password === '') {
        return null;
    }

    $stmt = $pdo->prepare(
        "SELECT id_admin, nama_admin, password, created_at
         FROM admin
         WHERE nama_admin = :nama
         LIMIT 1"
    );
    $stmt->execute([':nama' => $nama]);
    $admin = $stmt->fetch();

    if (!$admin) {
        return null;
    }

    $stored = $admin['password'];
    $info   = password_get_info($stored);

    if (!empty($info['algo'])) {
        if (!password_verify($password, $stored)) {
            return null;
        }
    } else {
        // Mendukung input password manual dari phpMyAdmin yang belum di-hash, lalu otomatis upgrade ke hash
        if (!hash_equals($stored, $password)) {
            return null;
        }
        $upd = $pdo->prepare("UPDATE admin SET password = :hash WHERE id_admin = :id");
        $upd->execute([
            ':hash' => password_hash($password, PASSWORD_DEFAULT),
            ':id'   => (int) $admin['id_admin'],
        ]);
    }

    return $admin;
}
