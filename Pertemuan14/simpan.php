<?php
/**
 * Memproses pendaftaran siswa baru dengan validasi input, upload pas foto aman,
 * dan penyimpanan ke database menggunakan MySQLi Prepared Statement.
 */

require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

function redirect_with_error(string $message): never
{
    header('Location: index.php?error=' . urlencode($message));
    exit;
}

$nama         = trim((string) ($_POST['nama'] ?? ''));
$email        = trim((string) ($_POST['email'] ?? ''));
$telepon      = trim((string) ($_POST['telepon'] ?? ''));
$alamat       = trim((string) ($_POST['alamat'] ?? ''));
$tanggalLahir = trim((string) ($_POST['tanggal_lahir'] ?? ''));
$jenisKelamin = trim((string) ($_POST['jenis_kelamin'] ?? ''));

if ($nama === '' || mb_strlen($nama) > 100) {
    redirect_with_error('Nama lengkap wajib diisi (maksimal 100 karakter).');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
    redirect_with_error('Format alamat email tidak valid.');
}

if ($telepon === '' || mb_strlen($telepon) > 20 || !preg_match('/^[0-9+\-\s()]{6,20}$/', $telepon)) {
    redirect_with_error('Nomor telepon tidak valid (gunakan 6-20 karakter angka/tanda hubung).');
}

if ($alamat === '') {
    redirect_with_error('Alamat lengkap wajib diisi.');
}

$parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $tanggalLahir);
$dateErrors = DateTimeImmutable::getLastErrors();
if (
    $parsedDate === false
    || $parsedDate->format('Y-m-d') !== $tanggalLahir
    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
) {
    redirect_with_error('Format tanggal lahir tidak valid.');
}

if (!in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true)) {
    redirect_with_error('Jenis kelamin harus dipilih antara Laki-laki atau Perempuan.');
}

$fotoFilename = null;
$uploadedPath = null;

if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['foto'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        redirect_with_error('Terjadi kesalahan saat mengunggah pas foto (kode: ' . (int) $file['error'] . ').');
    }

    $maxBytes = 2 * 1024 * 1024;
    if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
        redirect_with_error('Ukuran pas foto harus lebih dari 0 byte dan maksimal 2 MB.');
    }

    $tmpPath = (string) $file['tmp_name'];
    if (!is_uploaded_file($tmpPath)) {
        redirect_with_error('Sumber file unggahan tidak valid.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo ? finfo_file($finfo, $tmpPath) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];

    if ($mimeType === false || !isset($allowedMimes[$mimeType])) {
        redirect_with_error('Format pas foto harus berupa gambar JPG atau PNG yang valid.');
    }

    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        redirect_with_error('File yang diunggah bukan gambar JPG/PNG yang valid.');
    }

    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $extension = $allowedMimes[$mimeType];
    $fotoFilename = 'foto_' . bin2hex(random_bytes(12)) . '.' . $extension;
    $uploadedPath = $uploadDir . '/' . $fotoFilename;

    if (!move_uploaded_file($tmpPath, $uploadedPath)) {
        redirect_with_error('Gagal menyimpan pas foto ke direktori uploads.');
    }
}

$sql = 'INSERT INTO siswa (nama, email, telepon, alamat, tanggal_lahir, jenis_kelamin, foto) VALUES (?, ?, ?, ?, ?, ?, ?)';
$stmt = mysqli_prepare($connect, $sql);

if (!$stmt) {
    if ($uploadedPath !== null && is_file($uploadedPath)) {
        unlink($uploadedPath);
    }
    redirect_with_error('Gagal menyiapkan kueri penyimpanan data siswa.');
}

mysqli_stmt_bind_param(
    $stmt,
    'sssssss',
    $nama,
    $email,
    $telepon,
    $alamat,
    $tanggalLahir,
    $jenisKelamin,
    $fotoFilename
);

$executed = mysqli_stmt_execute($stmt);
$newId = $executed ? (int) mysqli_insert_id($connect) : 0;
mysqli_stmt_close($stmt);

if (!$executed || $newId <= 0) {
    if ($uploadedPath !== null && is_file($uploadedPath)) {
        unlink($uploadedPath);
    }
    redirect_with_error('Gagal menyimpan data pendaftaran ke database.');
}

header('Location: daftar.php?status=sukses&id=' . $newId);
exit;
