<?php
/**
 * Portal Utama Pertemuan 14: Laporan PDF Mahasiswa (A5 Landscape) & Pendaftaran Siswa Baru.
 */

require_once __DIR__ . '/koneksi.php';

$mahasiswaList = [];
$query = 'SELECT nim, nama_lengkap, tanggal_lahir, no_hp FROM mahasiswa ORDER BY nim ASC';
$result = mysqli_query($connect, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $mahasiswaList[] = $row;
    }
    mysqli_free_result($result);
}

$errorMsg = trim((string) ($_GET['error'] ?? ''));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Laporan PDF &amp; Pendaftaran Siswa - Pertemuan 14</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand-group">
                <img src="assets/logo.png" alt="Logo SMK Negeri 2 Langsa" class="brand-logo">
                <div>
                    <div class="brand-title">SMK Negeri 2 Langsa</div>
                    <div class="brand-subtitle">Pertemuan 14 - Laporan PDF Dinamis (PHP 8.3, MySQLi &amp; FPDF)</div>
                </div>
            </div>
            <nav class="nav-links" aria-label="Navigasi Utama">
                <a href="index.php" class="nav-link active">Portal Utama</a>
                <a href="daftar.php" class="nav-link">Daftar Pendaftar</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if ($errorMsg !== ''): ?>
            <div class="alert alert-danger" role="alert">
                <span><?php echo htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        <?php endif; ?>

        <!-- Bagian 1: Laporan Dasar (Tabel Data Mahasiswa) -->
        <section class="panel" aria-labelledby="section-laporan">
            <div class="panel-header">
                <div>
                    <span class="panel-tag">Bagian 1 - Laporan Dasar</span>
                    <h1 id="section-laporan" class="panel-title">Tabel Data Mahasiswa</h1>
                    <p class="panel-subtitle">Pratinjau data dari tabel <code>mahasiswa</code> pada database <code>tutorial</code>.</p>
                </div>
                <div class="action-group">
                    <a href="laporan_mahasiswa.php" target="_blank" rel="noopener noreferrer" class="btn btn-primary">
                        Cetak Laporan PDF (A5 Landscape)
                    </a>
                    <a href="laporan_mahasiswa.php?mode=download" class="btn btn-outline">
                        Unduh PDF
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIM</th>
                            <th>Nama Lengkap</th>
                            <th>Tanggal Lahir</th>
                            <th>No. HP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($mahasiswaList)): ?>
                            <tr>
                                <td colspan="5" class="empty-state">Belum ada data mahasiswa di database.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($mahasiswaList as $index => $mhs): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><code><?php echo htmlspecialchars((string) $mhs['nim'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                                    <td><strong><?php echo htmlspecialchars((string) $mhs['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                    <td><?php echo htmlspecialchars(date('d-m-Y', strtotime((string) $mhs['tanggal_lahir'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars((string) $mhs['no_hp'], ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Bagian 2: Studi Kasus (Pendaftaran Siswa Baru & Bukti Pendaftaran PDF) -->
        <section class="panel" aria-labelledby="section-ppdb">
            <div class="panel-header">
                <div>
                    <span class="panel-tag">Bagian 2 - Studi Kasus</span>
                    <h2 id="section-ppdb" class="panel-title">Pendaftaran Siswa Baru &amp; Bukti Pendaftaran PDF</h2>
                    <p class="panel-subtitle">Lengkapi formulir berikut untuk menyimpan data pendaftar dan mencetak bukti pendaftaran PDF ber-QR Code.</p>
                </div>
                <div class="action-group">
                    <a href="daftar.php" class="btn btn-secondary">Lihat Daftar Pendaftar</a>
                </div>
            </div>

            <form action="simpan.php" method="POST" enctype="multipart/form-data" class="form-grid">
                <div class="form-group">
                    <label for="nama" class="form-label">Nama Lengkap <span class="required-mark">*</span></label>
                    <input type="text" id="nama" name="nama" class="form-control" maxlength="100" placeholder="Masukkan nama lengkap siswa" required>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Alamat Email <span class="required-mark">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" maxlength="100" placeholder="nama@contoh.com" required>
                </div>

                <div class="form-group">
                    <label for="telepon" class="form-label">Nomor Telepon / WA <span class="required-mark">*</span></label>
                    <input type="text" id="telepon" name="telepon" class="form-control" maxlength="20" placeholder="0812xxxxxxxx" required>
                </div>

                <div class="form-group">
                    <label for="tanggal_lahir" class="form-label">Tanggal Lahir <span class="required-mark">*</span></label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="jenis_kelamin" class="form-label">Jenis Kelamin <span class="required-mark">*</span></label>
                    <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="foto" class="form-label">Upload Pas Foto (JPG/PNG)</label>
                    <input type="file" id="foto" name="foto" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                    <span class="form-help">Opsional. Format JPG atau PNG, ukuran maksimal 2 MB.</span>
                </div>

                <div class="form-group full-width">
                    <label for="alamat" class="form-label">Alamat Lengkap <span class="required-mark">*</span></label>
                    <textarea id="alamat" name="alamat" class="form-control" placeholder="Masukkan alamat lengkap tempat tinggal" required></textarea>
                </div>

                <div class="form-actions">
                    <a href="daftar.php" class="btn btn-outline">Daftar Pendaftar &amp; Cetak Bukti</a>
                    <button type="submit" class="btn btn-primary">Simpan Pendaftaran</button>
                </div>
            </form>
        </section>
    </main>

    <footer class="footer-note">
        SMK Negeri 2 Langsa &mdash; Modul Praktikum Pertemuan 14 (PHP 8.3, MySQLi, FPDF 1.86)
    </footer>
</body>
</html>
