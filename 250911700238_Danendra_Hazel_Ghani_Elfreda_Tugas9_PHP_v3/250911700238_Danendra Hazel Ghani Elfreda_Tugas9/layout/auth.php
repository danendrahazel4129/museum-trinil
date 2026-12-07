<?php
// layout/auth.php - penjaga akses: semua halaman website hanya bisa dibuka setelah masuk,
// dengan pemisahan peran pengunjung dan admin.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role']) && !isset($_SESSION['email'])) {
    header('Location: masuk.php');
    exit;
}

/**
 * Mengembalikan true jika sesi aktif adalah admin.
 */
function isAdmin(): bool
{
    return ($_SESSION['role'] ?? 'pengunjung') === 'admin';
}

/**
 * Membatasi akses halaman hanya untuk admin.
 */
function requireAdmin(): void
{
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}
