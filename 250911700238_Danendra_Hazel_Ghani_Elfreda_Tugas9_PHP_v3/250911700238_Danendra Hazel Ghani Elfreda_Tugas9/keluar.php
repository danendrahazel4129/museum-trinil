<?php
// keluar.php - mengakhiri sesi dan kembali ke halaman masuk
session_start();
$_SESSION = [];
session_destroy();
header('Location: masuk.php');
exit;
