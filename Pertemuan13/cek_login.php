<?php
/**
 * Proses autentikasi login multi-user menggunakan MySQLi Prepared Statement.
 */

session_start();
require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    header('Location: index.php?pesan=gagal');
    exit;
}

$sql = 'SELECT id, nama, username, password, level FROM `user` WHERE username = ? LIMIT 1';
$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    header('Location: index.php?pesan=gagal');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$data) {
    header('Location: index.php?pesan=gagal');
    exit;
}

$storedPassword = (string) $data['password'];
$passwordValid = password_verify($password, $storedPassword);

// Fallback aman jika ada data lama non-hash di database
if (!$passwordValid && password_get_info($storedPassword)['algo'] === null) {
    $passwordValid = hash_equals($storedPassword, $password);
}

$roleRedirects = [
    'admin'    => 'halaman_admin.php',
    'pegawai'  => 'halaman_pegawai.php',
    'pengurus' => 'halaman_pengurus.php',
];

$level = (string) $data['level'];

if ($passwordValid && isset($roleRedirects[$level])) {
    session_regenerate_id(true);

    $_SESSION['id']       = (int) $data['id'];
    $_SESSION['nama']     = (string) $data['nama'];
    $_SESSION['username'] = (string) $data['username'];
    $_SESSION['level']    = $level;

    header('Location: ' . $roleRedirects[$level]);
    exit;
}

header('Location: index.php?pesan=gagal');
exit;
