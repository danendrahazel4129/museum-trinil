<?php
/**
 * test-koneksi.php
 * Pengujian koneksi PHP ke database MySQL db_glam_museum_trinil
 */

require_once __DIR__ . '/250911700238_Danendra Hazel Ghani Elfreda_Tugas9/config/koneksi.php';

$jumlahKategori = (int) $pdo->query("SELECT COUNT(*) FROM kategori")->fetchColumn();
$jumlahKoleksi  = (int) $pdo->query("SELECT COUNT(*) FROM koleksi")->fetchColumn();
$jumlahAnggota  = (int) $pdo->query("SELECT COUNT(*) FROM anggota")->fetchColumn();
$jumlahAdmin    = (int) $pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn();

echo "Koneksi PHP dengan MySQL (db_glam_museum_trinil) berhasil!<br>";
echo "Jumlah kategori: {$jumlahKategori} | Jumlah koleksi: {$jumlahKoleksi} | Jumlah anggota: {$jumlahAnggota} | Jumlah admin: {$jumlahAdmin}";
