-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 30 Apr 2026 pada 11.59
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `harasa_presensi`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `aksi` varchar(100) NOT NULL,
  `detail` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `audit_log`
--

INSERT INTO `audit_log` (`id`, `user_id`, `aksi`, `detail`, `ip_address`, `created_at`) VALUES
(1, 2, 'LOGIN', 'Login berhasil sebagai karyawan', '::1', '2026-04-30 09:36:52');

-- --------------------------------------------------------

--
-- Struktur dari tabel `presensi`
--

CREATE TABLE `presensi` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `checkin_at` datetime DEFAULT NULL,
  `checkout_at` datetime DEFAULT NULL,
  `status` enum('belum','checkin','checkout') NOT NULL DEFAULT 'belum',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `qr_sessions`
--

CREATE TABLE `qr_sessions` (
  `id` int(10) UNSIGNED NOT NULL,
  `token` varchar(64) NOT NULL,
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expired_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `qr_sessions`
--

INSERT INTO `qr_sessions` (`id`, `token`, `is_used`, `created_at`, `expired_at`) VALUES
(1, 'MOJOLJV6U6U67Z0G', 0, '2026-04-29 06:36:00', '2026-04-29 02:06:00'),
(2, 'MOJOPD81N2LRUHM5', 0, '2026-04-29 06:38:58', '2026-04-29 02:08:58'),
(3, 'MOJOV3K9KH7EC7H6', 0, '2026-04-29 06:43:26', '2026-04-29 02:13:26'),
(4, 'MOJP2K6SHUJKA0DF', 0, '2026-04-29 06:49:13', '2026-04-29 02:19:13'),
(5, 'MOJPAQQX8XRAC48K', 0, '2026-04-29 06:55:35', '2026-04-29 02:25:35'),
(6, 'MOJPF9DCM22XSVV6', 0, '2026-04-29 06:59:06', '2026-04-29 02:29:06'),
(7, 'MOJPTDAQRWA887DI', 0, '2026-04-29 07:10:06', '2026-04-29 02:40:06'),
(8, 'MOJPYTIN6CRNCTFB', 0, '2026-04-29 07:14:30', '2026-04-29 02:44:30'),
(9, 'MOJQHBIGXLEU63GH', 0, '2026-04-29 07:28:45', '2026-04-29 02:58:45'),
(10, 'MOJQV8DXLDSY39Z7', 0, '2026-04-29 07:39:30', '2026-04-29 03:09:30'),
(11, 'MOJQWB31I2CRUYKA', 0, '2026-04-29 07:40:21', '2026-04-29 03:10:21'),
(12, 'MOJR7YE00PM8T3Q5', 0, '2026-04-29 07:49:24', '2026-04-29 03:19:24'),
(13, 'MOJRDYGBU928KBN9', 0, '2026-04-29 07:54:04', '2026-04-29 03:24:04'),
(14, 'MOJRXLQLB25XEG6V', 0, '2026-04-29 08:09:21', '2026-04-29 03:39:21'),
(15, 'MOJSB0X53N3LGIQJ', 0, '2026-04-29 08:19:48', '2026-04-29 03:49:48'),
(16, 'MOJSTRQJHJNRY3V3', 0, '2026-04-29 08:34:21', '2026-04-29 04:04:21'),
(17, 'MOJTPXX9WDK5SDQ7', 0, '2026-04-29 08:59:22', '2026-04-29 04:29:22'),
(18, 'MOJU8E7JFPKAMLFX', 0, '2026-04-29 09:13:45', '2026-04-29 04:43:45'),
(19, 'MOJUENITVSGBGM47', 0, '2026-04-29 09:18:37', '2026-04-29 04:48:37'),
(20, 'MOJUHG3DCU5XRJSD', 0, '2026-04-29 09:20:46', '2026-04-29 04:50:46'),
(21, 'MOJVDM2B7FBJJ2RD', 0, '2026-04-29 09:45:46', '2026-04-29 05:15:46'),
(22, 'MOJVUJJY8JFPASB7', 0, '2026-04-29 09:58:57', '2026-04-29 05:28:57'),
(23, 'MOJVZ3JOKEUF88SN', 0, '2026-04-29 10:02:29', '2026-04-29 05:32:29'),
(24, 'MOJYH3B82LOF2JLL', 0, '2026-04-29 11:12:28', '2026-04-29 06:42:28'),
(25, 'MOJYLX1944RP3A26', 0, '2026-04-29 11:16:14', '2026-04-29 06:46:14'),
(26, 'MOJYVSQAEKMJY94G', 0, '2026-04-29 11:23:55', '2026-04-29 06:53:55'),
(27, 'MOJZ4BJVTIWUM1Y3', 0, '2026-04-29 11:30:32', '2026-04-29 07:00:32'),
(28, 'MOKXUU4DPOY9DEF8', 0, '2026-04-30 03:42:56', '2026-04-29 23:12:56'),
(29, 'MOKYQZVSJCT4TKLO', 0, '2026-04-30 04:07:56', '2026-04-29 23:37:56'),
(30, 'MOL2K6MD48C90SRT', 0, '2026-04-30 05:54:37', '2026-04-30 01:24:37'),
(31, 'MOL3GCVJVE15E6ZY', 0, '2026-04-30 06:19:37', '2026-04-30 01:49:37'),
(32, 'MOL4CJ1X0J1UP1IB', 0, '2026-04-30 06:44:38', '2026-04-30 02:14:38'),
(33, 'MOL9D5JT5S4IFPYX', 0, '2026-04-30 09:05:06', '2026-04-30 04:35:06'),
(34, 'MOLAH9HZ0MI6I6W8', 0, '2026-04-30 09:36:17', '2026-04-30 05:06:17');

-- --------------------------------------------------------

--
-- Struktur dari tabel `regulasi`
--

CREATE TABLE `regulasi` (
  `id` int(10) UNSIGNED NOT NULL,
  `presensi_id` int(10) UNSIGNED DEFAULT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time NOT NULL,
  `jam_keluar` time NOT NULL,
  `jenis` enum('Hadir','Cuti','Lembur','Izin') NOT NULL,
  `catatan` text DEFAULT NULL,
  `status` enum('pending','disetujui','ditolak') NOT NULL DEFAULT 'pending',
  `diproses_oleh` int(10) UNSIGNED DEFAULT NULL,
  `diproses_at` datetime DEFAULT NULL,
  `catatan_manajer` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jabatan` varchar(100) NOT NULL,
  `divisi` varchar(100) DEFAULT NULL,
  `role` enum('karyawan','manajer') NOT NULL DEFAULT 'karyawan',
  `manajer_id` int(10) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama`, `jabatan`, `divisi`, `role`, `manajer_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Ardi Tirta Sandjaya', '@Ardi123', 'Ardi Tirta Sandjaya', 'Manajer', 'Management', 'manajer', NULL, 1, '2026-04-16 15:19:07', '2026-04-19 11:59:48'),
(2, 'Ali albanteni', 'Alial123', 'Ali Albanteni', 'Barista ', 'Bar', 'karyawan', 1, 1, '2026-04-16 15:19:07', '2026-04-19 19:37:29'),
(3, 'Trio rizkinugraha', 'TrioRizki123', 'Trio Rizkinugraha', 'Barista', 'Bar', 'karyawan', 1, 1, '2026-04-16 15:19:07', '2026-04-19 19:39:27');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indeks untuk tabel `presensi`
--
ALTER TABLE `presensi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_date` (`user_id`,`tanggal`),
  ADD KEY `idx_tanggal` (`tanggal`),
  ADD KEY `idx_user_tanggal` (`user_id`,`tanggal`);

--
-- Indeks untuk tabel `qr_sessions`
--
ALTER TABLE `qr_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`);

--
-- Indeks untuk tabel `regulasi`
--
ALTER TABLE `regulasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `presensi_id` (`presensi_id`),
  ADD KEY `idx_user_tgl` (`user_id`,`tanggal`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_manajer` (`diproses_oleh`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `manajer_id` (`manajer_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `presensi`
--
ALTER TABLE `presensi`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `qr_sessions`
--
ALTER TABLE `qr_sessions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT untuk tabel `regulasi`
--
ALTER TABLE `regulasi`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `presensi`
--
ALTER TABLE `presensi`
  ADD CONSTRAINT `presensi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `regulasi`
--
ALTER TABLE `regulasi`
  ADD CONSTRAINT `regulasi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `regulasi_ibfk_2` FOREIGN KEY (`presensi_id`) REFERENCES `presensi` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `regulasi_ibfk_3` FOREIGN KEY (`diproses_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`manajer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
