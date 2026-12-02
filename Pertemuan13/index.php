<?php
/**
 * Halaman Login Tunggal untuk Multi User Level (Admin, Pegawai, Pengurus).
 */

session_start();

$roleRedirects = [
    'admin'    => 'halaman_admin.php',
    'pegawai'  => 'halaman_pegawai.php',
    'pengurus' => 'halaman_pengurus.php',
];

if (!empty($_SESSION['level']) && isset($roleRedirects[$_SESSION['level']])) {
    header('Location: ' . $roleRedirects[$_SESSION['level']]);
    exit;
}

$alerts = [
    'gagal' => [
        'class' => 'alert-danger',
        'text'  => 'Username dan Password tidak sesuai !',
    ],
    'belum_login' => [
        'class' => 'alert-warning',
        'text'  => 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.',
    ],
    'akses_ditolak' => [
        'class' => 'alert-danger',
        'text'  => 'Anda tidak memiliki hak akses ke halaman tersebut.',
    ],
    'logout' => [
        'class' => 'alert-success',
        'text'  => 'Anda telah berhasil logout.',
    ],
];

$pesanKey = (string) ($_GET['pesan'] ?? '');
$activeAlert = $alerts[$pesanKey] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Multi User Level - PHP &amp; MySQLi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
    <main class="login-wrapper">
        <section class="login-card" aria-labelledby="login-title">
            <header class="login-header">
                <p class="login-subtitle">Sistem Informasi Multi User Level</p>
                <h1 id="login-title" class="login-title">SILAHKAN LOGIN</h1>
            </header>

            <?php if ($activeAlert !== null): ?>
                <div class="alert <?php echo htmlspecialchars($activeAlert['class'], ENT_QUOTES, 'UTF-8'); ?>" role="alert">
                    <?php echo htmlspecialchars($activeAlert['text'], ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form action="cek_login.php" method="POST" class="login-form" autocomplete="on">
                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        placeholder="Masukkan username"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn-login">LOGIN</button>

                <div class="login-footer">
                    <a href="index.php" class="back-link">kembali</a>
                </div>
            </form>
        </section>

        <section class="credentials-card" aria-label="Informasi Akun Uji">
            <h2 class="credentials-title">Akun Uji Tersedia</h2>
            <table class="credentials-table">
                <thead>
                    <tr>
                        <th>Level</th>
                        <th>Username</th>
                        <th>Password</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="role-badge badge-admin">admin</span></td>
                        <td><code>admin</code></td>
                        <td><code>admin123</code></td>
                    </tr>
                    <tr>
                        <td><span class="role-badge badge-pegawai">pegawai</span></td>
                        <td><code>diki</code></td>
                        <td><code>diki123</code></td>
                    </tr>
                    <tr>
                        <td><span class="role-badge badge-pengurus">pengurus</span></td>
                        <td><code>jamal</code></td>
                        <td><code>jamal123</code></td>
                    </tr>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
