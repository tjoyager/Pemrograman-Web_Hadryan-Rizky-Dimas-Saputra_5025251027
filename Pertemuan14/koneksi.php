<?php
/**
 * Konfigurasi koneksi MySQLi prosedural ke database tutorial.
 */

mysqli_report(MYSQLI_REPORT_OFF);

$host = 'localhost';
$user = 'admin';
$pass = 'SandiKuat123';
$db   = 'tutorial';

$connect = mysqli_connect($host, $user, $pass, $db);

if (mysqli_connect_errno()) {
    http_response_code(500);
    die('Koneksi database gagal (' . mysqli_connect_errno() . '): ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8'));
}

mysqli_set_charset($connect, 'utf8mb4');
