<?php
/**
 * Menampilkan seluruh data pendaftar siswa baru beserta tautan Cetak & Unduh Bukti PDF.
 */

require_once __DIR__ . '/koneksi.php';

$siswaList = [];
$query = 'SELECT id, nama, email, telepon, alamat, tanggal_lahir, jenis_kelamin, foto, tanggal_daftar FROM siswa ORDER BY id DESC';
$result = mysqli_query($connect, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $siswaList[] = $row;
    }
    mysqli_free_result($result);
}

$status = (string) ($_GET['status'] ?? '');
$highlightId = (int) ($_GET['id'] ?? 0);
$errorMsg = trim((string) ($_GET['error'] ?? ''));

function format_no_registrasi(int $id): string
{
    return 'REG-' . date('Y') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pendaftar Siswa Baru - Pertemuan 14</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand-group">
                <img src="assets/logo.png" alt="Logo SMK Negeri 2 Langsa" class="brand-logo">
                <div>
                    <div class="brand-title">SMK Negeri 2 Langsa</div>
                    <div class="brand-subtitle">Daftar Pendaftar Siswa Baru &amp; Cetak Bukti PDF</div>
                </div>
            </div>
            <nav class="nav-links" aria-label="Navigasi Utama">
                <a href="index.php" class="nav-link">Portal Utama</a>
                <a href="daftar.php" class="nav-link active">Daftar Pendaftar</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if ($status === 'sukses' && $highlightId > 0): ?>
            <div class="alert alert-success" role="alert">
                <span>
                    Pendaftaran berhasil disimpan dengan Nomor Registrasi
                    <strong><?php echo htmlspecialchars(format_no_registrasi($highlightId), ENT_QUOTES, 'UTF-8'); ?></strong>.
                </span>
                <div class="action-group">
                    <a href="cetak_bukti.php?id=<?php echo $highlightId; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                        Cetak Bukti PDF
                    </a>
                    <a href="cetak_bukti.php?id=<?php echo $highlightId; ?>&amp;mode=download" class="btn btn-outline btn-sm">
                        Unduh PDF
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg !== ''): ?>
            <div class="alert alert-danger" role="alert">
                <span><?php echo htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php endif; ?>

        <section class="panel" aria-labelledby="daftar-title">
            <div class="panel-header">
                <div>
                    <span class="panel-tag">Data PPDB</span>
                    <h1 id="daftar-title" class="panel-title">Daftar Pendaftar Siswa Baru</h1>
                    <p class="panel-subtitle">Total pendaftar tercatat: <strong><?php echo count($siswaList); ?></strong> siswa.</p>
                </div>
                <div class="action-group">
                    <a href="index.php" class="btn btn-primary">+ Tambah Pendaftar Baru</a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pas Foto</th>
                            <th>No. Registrasi</th>
                            <th>Nama Lengkap</th>
                            <th>Kontak</th>
                            <th>Jenis Kelamin</th>
                            <th>Status</th>
                            <th>Aksi Bukti PDF</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($siswaList)): ?>
                            <tr>
                                <td colspan="7" class="empty-state">Belum ada data pendaftar siswa.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($siswaList as $row): ?>
                                <?php
                                $id = (int) $row['id'];
                                $noReg = format_no_registrasi($id);
                                $fotoFile = basename((string) ($row['foto'] ?? ''));
                                $fotoAbs = $fotoFile !== '' ? __DIR__ . '/uploads/' . $fotoFile : '';
                                $fotoWeb = ($fotoAbs !== '' && is_file($fotoAbs))
                                    ? 'uploads/' . rawurlencode($fotoFile)
                                    : 'uploads/default-foto.png';
                                ?>
                                <tr class="<?php echo ($id === $highlightId) ? 'is-highlighted' : ''; ?>">
                                    <td>
                                        <img
                                            src="<?php echo htmlspecialchars($fotoWeb, ENT_QUOTES, 'UTF-8'); ?>"
                                            alt="Pas foto <?php echo htmlspecialchars((string) $row['nama'], ENT_QUOTES, 'UTF-8'); ?>"
                                            class="thumb-photo"
                                        >
                                    </td>
                                    <td><span class="reg-code"><?php echo htmlspecialchars($noReg, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars((string) $row['nama'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                        <span class="form-help">Lahir: <?php echo htmlspecialchars(date('d-m-Y', strtotime((string) $row['tanggal_lahir'])), ENT_QUOTES, 'UTF-8'); ?></span>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars((string) $row['email'], ENT_QUOTES, 'UTF-8'); ?><br>
                                        <span class="form-help"><?php echo htmlspecialchars((string) $row['telepon'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars((string) $row['jenis_kelamin'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><span class="badge-status">TERDAFTAR</span></td>
                                    <td>
                                        <div class="action-group">
                                            <a href="cetak_bukti.php?id=<?php echo $id; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                                                Cetak Bukti PDF
                                            </a>
                                            <a href="cetak_bukti.php?id=<?php echo $id; ?>&amp;mode=download" class="btn btn-outline btn-sm">
                                                Unduh PDF
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="footer-note">
        SMK Negeri 2 Langsa &mdash; Modul Praktikum Pertemuan 14 (PHP 8.3, MySQLi, FPDF 1.86)
    </footer>
</body>
</html>
