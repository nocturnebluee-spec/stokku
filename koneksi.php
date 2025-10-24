<?php
date_default_timezone_set('Asia/Jakarta');

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'stockku';

// Gunakan gaya OOP
$koneksi = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($koneksi->connect_error) {
    die("Koneksi ke database gagal: " . $koneksi->connect_error);
}

$koneksi->query("SET time_zone = '+07:00'");
$koneksi->set_charset("utf8mb4");
?>
