<?php
/**
 * Halaman Dashboard khusus level Pengurus.
 */

session_start();

if (empty($_SESSION['level'])) {
    header('Location: index.php?pesan=belum_login');
    exit;
}

if ($_SESSION['level'] !== 'pengurus') {
    header('Location: index.php?pesan=akses_ditolak');
    exit;
}

$nama     = htmlspecialchars((string) ($_SESSION['nama'] ?? ''), ENT_QUOTES, 'UTF-8');
$username = htmlspecialchars((string) ($_SESSION['username'] ?? ''), ENT_QUOTES, 'UTF-8');
$level    = htmlspecialchars((string) ($_SESSION['level'] ?? ''), ENT_QUOTES, 'UTF-8');

$securityMatrix = [
    [
        'modul'      => 'Manajemen User',
        'create'     => false,
        'read'       => true,
        'update'     => false,
        'delete'     => false,
        'keterangan' => 'Hanya dapat melihat daftar akun tanpa ubah atau hapus.',
    ],
    [
        'modul'      => 'E-Commerce / Produk',
        'create'     => true,
        'read'       => true,
        'update'     => true,
        'delete'     => false,
        'keterangan' => 'Dapat menambah dan memperbarui katalog produk.',
    ],
    [
        'modul'      => 'Inventory',
        'create'     => true,
        'read'       => true,
        'update'     => true,
        'delete'     => false,
        'keterangan' => 'Dapat mencatat dan memperbarui data stok operasional.',
    ],
    [
        'modul'      => 'Accounting',
        'create'     => false,
        'read'       => true,
        'update'     => false,
        'delete'     => false,
        'keterangan' => 'Dapat memantau laporan dan rekapitulasi keuangan.',
    ],
    [
        'modul'      => 'Sales',
        'create'     => true,
        'read'       => true,
        'update'     => true,
        'delete'     => false,
        'keterangan' => 'Dapat mengelola transaksi dan pembaruan status penjualan.',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Pengurus - Multi User Level</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dashboard-body">
    <header class="topbar">
        <div class="topbar-inner">
            <div>
                <div class="brand-title">Dashboard Pengurus</div>
                <div class="brand-subtitle">Sistem Informasi Multi User Level</div>
            </div>
            <div class="topbar-actions">
                <span class="user-pill">Login sebagai <strong><?php echo $nama; ?></strong></span>
                <span class="role-badge badge-pengurus"><?php echo $level; ?></span>
                <a href="logout.php" class="btn-logout">LOGOUT</a>
            </div>
        </div>
    </header>

    <main class="dashboard-container">
        <section class="panel">
            <div class="welcome-header">
                <div>
                    <h1 class="welcome-title">Halo, <?php echo $nama; ?></h1>
                    <p class="welcome-desc">
                        Anda berhasil login sebagai <strong><?php echo $level; ?></strong>. Anda memiliki akses pemantauan dan pengelolaan operasional tingkat pengurus.
                    </p>
                </div>
                <span class="role-badge badge-pengurus">Level: <?php echo $level; ?></span>
            </div>

            <div class="info-grid">
                <div class="info-card">
                    <div class="info-label">Nama Lengkap</div>
                    <div class="info-value"><?php echo $nama; ?></div>
                </div>
                <div class="info-card">
                    <div class="info-label">Username</div>
                    <div class="info-value"><code><?php echo $username; ?></code></div>
                </div>
                <div class="info-card">
                    <div class="info-label">Level Akses</div>
                    <div class="info-value"><?php echo $level; ?></div>
                </div>
            </div>
        </section>

        <section class="panel">
            <h2 class="panel-title">Security Matrix Hak Akses (Pengurus)</h2>
            <p class="panel-subtitle">Ringkasan izin operasi Create, Read, Update, dan Delete untuk level <strong>pengurus</strong>.</p>

            <div class="table-responsive">
                <table class="matrix-table">
                    <thead>
                        <tr>
                            <th>Modul Sistem</th>
                            <th>Create</th>
                            <th>Read</th>
                            <th>Update</th>
                            <th>Delete</th>
                            <th>Keterangan Hak Akses</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($securityMatrix as $row): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($row['modul'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                <td><span class="<?php echo $row['create'] ? 'perm-yes' : 'perm-no'; ?>"><?php echo $row['create'] ? 'Ya' : 'Tidak'; ?></span></td>
                                <td><span class="<?php echo $row['read'] ? 'perm-yes' : 'perm-no'; ?>"><?php echo $row['read'] ? 'Ya' : 'Tidak'; ?></span></td>
                                <td><span class="<?php echo $row['update'] ? 'perm-yes' : 'perm-no'; ?>"><?php echo $row['update'] ? 'Ya' : 'Tidak'; ?></span></td>
                                <td><span class="<?php echo $row['delete'] ? 'perm-yes' : 'perm-no'; ?>"><?php echo $row['delete'] ? 'Ya' : 'Tidak'; ?></span></td>
                                <td class="access-note"><?php echo htmlspecialchars($row['keterangan'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <h2 class="panel-title">Uji Proteksi Halaman Berdasarkan Level</h2>
            <p class="panel-subtitle">Tautan berikut dapat digunakan untuk menguji validasi otorisasi URL langsung.</p>
            <div class="route-links">
                <a href="halaman_admin.php" class="route-btn">Uji Akses Halaman Admin</a>
                <a href="halaman_pegawai.php" class="route-btn">Uji Akses Halaman Pegawai</a>
                <a href="halaman_pengurus.php" class="route-btn is-current">Halaman Pengurus (Aktif)</a>
            </div>
        </section>
    </main>
</body>
</html>
