# Pertemuan 13 - Login Multi User Level (PHP 8.3 & MySQLi)

Aplikasi login multi-user berbasis PHP 8.3 dan MySQLi prosedural dengan 3 level peran (`admin`, `pegawai`, dan `pengurus`).

## Daftar File

- `multi_user.sql`: Skema database `multi_user`, tabel `user`, dan data awal (password di-hash dengan bcrypt).
- `koneksi.php`: Koneksi MySQLi prosedural ke database `multi_user` dengan penanganan galat `mysqli_connect_errno()` / `mysqli_connect_error()`.
- `index.php`: Halaman login tunggal, redirect otomatis jika sudah memiliki session, serta notifikasi alert berdasarkan parameter `pesan`.
- `cek_login.php`: Validasi kredensial menggunakan MySQLi Prepared Statement, `password_verify()`, `session_regenerate_id(true)`, dan pengalihan berdasarkan level.
- `halaman_admin.php`: Dashboard terproteksi untuk level `admin` beserta Security Matrix CRUD.
- `halaman_pegawai.php`: Dashboard terproteksi untuk level `pegawai` beserta Security Matrix CRUD.
- `halaman_pengurus.php`: Dashboard terproteksi untuk level `pengurus` beserta Security Matrix CRUD.
- `logout.php`: Pembersihan session, penghapusan cookie session, `session_destroy()`, dan redirect ke `index.php?pesan=logout`.
- `style.css`: Stylesheet terpadu untuk halaman login dan dashboard.

## Kredensial Akun Uji

| Nama | Username | Password | Level | Halaman Tujuan |
| --- | --- | --- | --- | --- |
| Administrator | `admin` | `admin123` | `admin` | `halaman_admin.php` |
| Diki Alfarabi Hadi | `diki` | `diki123` | `pegawai` | `halaman_pegawai.php` |
| Jamaludin | `jamal` | `jamal123` | `pengurus` | `halaman_pengurus.php` |

## Menjalankan Secara Lokal

1. Impor database:
   ```bash
   mysql -h localhost -u admin -pSandiKuat123 < Pertemuan13/multi_user.sql
   ```
2. Jalankan PHP built-in server dari dalam folder `Pertemuan13`:
   ```bash
   cd Pertemuan13
   php -S localhost:8080
   ```
3. Buka `http://localhost:8080/` di browser.
