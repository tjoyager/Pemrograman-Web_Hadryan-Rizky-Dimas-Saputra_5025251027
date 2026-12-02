# Pertemuan 14 - Laporan PDF Dinamis (PHP 8.3, MySQLi & FPDF 1.86)

Aplikasi laporan PDF dinamis berbasis PHP 8.3, MySQLi prosedural, dan library resmi FPDF 1.86.

## Struktur File

- `fpdf/`: Library resmi FPDF 1.86 (`fpdf.php` dan `font/`).
- `tutorial.sql`: Skema database `tutorial`, tabel `mahasiswa` (6 data awal) dan `siswa` (2 data awal).
- `koneksi.php`: Koneksi MySQLi (`$connect`) ke database `tutorial`.
- `index.php`: Portal utama (pratinjau tabel mahasiswa + form pendaftaran siswa baru).
- `laporan_mahasiswa.php`: Generator PDF A5 Landscape (`class PDF extends FPDF`) dengan Header, Footer `AliasNbPages()`, dan zebra striping.
- `simpan.php`: Proses simpan pendaftaran siswa baru dengan Prepared Statement dan validasi upload pas foto (`finfo` & `getimagesize()`, maks 2 MB).
- `daftar.php`: Daftar pendaftar siswa baru dengan nomor registrasi `REG-YYYY-XXXX` dan tombol cetak/unduh PDF.
- `cetak_bukti.php`: Generator Bukti Pendaftaran PDF A4 Portrait lengkap dengan logo sekolah, biodata, pas foto, QR Code verifikasi, status badge, dan area tanda tangan.
- `qr_code.php`: Encoder QR Code murni PHP 8.3 + GD (ISO/IEC 18004 Byte Mode, ECC Level M).
- `assets/logo.png`: Logo sekolah formal untuk kop dokumen PDF dan navbar.
- `uploads/`: Direktori penyimpanan pas foto pendaftar dan `qr/` sementara.
- `style.css`: Stylesheet formal dan responsif.
- `.gitignore`: Mengabaikan file unggahan pengguna dan QR sementara.

## Menjalankan Secara Lokal

1. Impor database:
   ```bash
   mysql -h localhost -u admin -pSandiKuat123 < Pertemuan14/tutorial.sql
   ```
2. Jalankan PHP built-in server:
   ```bash
   cd Pertemuan14
   php -S localhost:8080
   ```
3. Buka `http://localhost:8080/` di browser.
