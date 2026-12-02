-- Database: multi_user
-- Tugas Pertemuan 13: Membuat Login Multi User Level Dengan PHP dan MySQLi

CREATE DATABASE IF NOT EXISTS `multi_user`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `multi_user`;

CREATE TABLE IF NOT EXISTS `user` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(255) NOT NULL,
  `username` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `level` VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user` (`nama`, `username`, `password`, `level`) VALUES
  ('Administrator', 'admin', '$2y$10$lujUuZ.UDjdF9u/jtf5zD.9Qqj/rVrGKkU9bk5juDF6Qdp6qAfsuS', 'admin'),
  ('Diki Alfarabi Hadi', 'diki', '$2y$10$ysdfMJV/tquuCU7G/P3QAeAB2YWT.17lenyT10qcK30rf4lrt.nAO', 'pegawai'),
  ('Jamaludin', 'jamal', '$2y$10$L2BrNonK3/qQgJTMICT7Q.CG.cSxh/XXaJRNClyy88.ggwyYwfwLG', 'pengurus')
ON DUPLICATE KEY UPDATE
  `nama` = VALUES(`nama`),
  `password` = VALUES(`password`),
  `level` = VALUES(`level`);
