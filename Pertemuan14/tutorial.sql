-- Database: tutorial
-- Tugas Pertemuan 14: Laporan PDF Dinamis dengan PHP, MySQLi, dan Library FPDF

CREATE DATABASE IF NOT EXISTS `tutorial`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `tutorial`;

CREATE TABLE IF NOT EXISTS `mahasiswa` (
  `nim` VARCHAR(10) NOT NULL PRIMARY KEY,
  `nama_lengkap` VARCHAR(50) NOT NULL,
  `tanggal_lahir` DATE NOT NULL,
  `no_hp` VARCHAR(13) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mahasiswa` (`nim`, `nama_lengkap`, `tanggal_lahir`, `no_hp`) VALUES
  ('2024010001', 'Ahmad Fauzan Pratama', '2005-03-14', '081234567801'),
  ('2024010002', 'Nadia Putri Maharani', '2005-07-22', '081234567802'),
  ('2024010003', 'Rizky Ramadhan Hidayat', '2004-11-08', '081234567803'),
  ('2024010004', 'Siti Rahmawati', '2005-01-30', '081234567804'),
  ('2024010005', 'Bagus Santoso Wibowo', '2004-09-19', '081234567805'),
  ('2024010006', 'Dewi Lestari Kusuma', '2005-05-11', '081234567806')
ON DUPLICATE KEY UPDATE
  `nama_lengkap` = VALUES(`nama_lengkap`),
  `tanggal_lahir` = VALUES(`tanggal_lahir`),
  `no_hp` = VALUES(`no_hp`);

CREATE TABLE IF NOT EXISTS `siswa` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `telepon` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  `tanggal_lahir` DATE NOT NULL,
  `jenis_kelamin` VARCHAR(20) NOT NULL,
  `foto` VARCHAR(100) DEFAULT NULL,
  `tanggal_daftar` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `siswa` (`id`, `nama`, `email`, `telepon`, `alamat`, `tanggal_lahir`, `jenis_kelamin`, `foto`) VALUES
  (1, 'Alya Kartika Sari', 'alya.kartika@example.com', '085211223344', 'Jl. Merdeka No. 18, Kec. Langsa Kota, Kota Langsa', '2009-04-12', 'Perempuan', NULL),
  (2, 'Muhammad Fajar Nugroho', 'fajar.nugroho@example.com', '085299887766', 'Jl. Ahmad Yani No. 45, Kec. Langsa Barat, Kota Langsa', '2009-08-25', 'Laki-laki', NULL)
ON DUPLICATE KEY UPDATE
  `nama` = VALUES(`nama`),
  `email` = VALUES(`email`),
  `telepon` = VALUES(`telepon`),
  `alamat` = VALUES(`alamat`),
  `tanggal_lahir` = VALUES(`tanggal_lahir`),
  `jenis_kelamin` = VALUES(`jenis_kelamin`),
  `foto` = VALUES(`foto`);
