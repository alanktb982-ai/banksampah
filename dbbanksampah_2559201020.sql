-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 12 Nov 2026 pada 06.53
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
-- Database: `dbbanksampah_2559201020`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_detail_setoran`
--

CREATE TABLE `tbl_detail_setoran` (
  `id_detail` varchar(4) NOT NULL,
  `id_setoran` varchar(4) NOT NULL,
  `kode_sampah` varchar(4) NOT NULL,
  `berat_kg` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_detail_setoran`
--

INSERT INTO `tbl_detail_setoran` (`id_detail`, `id_setoran`, `kode_sampah`, `berat_kg`) VALUES
('ND01', 'NN01', 'NM01', 10.00),
('ND02', 'NN02', 'NM02', 10.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_hadiah_1020`
--

CREATE TABLE `tbl_hadiah_1020` (
  `kode_hadiah` varchar(4) NOT NULL,
  `nama_hadiah` varchar(30) NOT NULL,
  `stok` varchar(10) NOT NULL,
  `poin_tukar` decimal(10,2) NOT NULL,
  `status` enum('Berhasil Ditukar','Gagal Ditukar') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_hadiah_1020`
--

INSERT INTO `tbl_hadiah_1020` (`kode_hadiah`, `nama_hadiah`, `stok`, `poin_tukar`, `status`) VALUES
('NH01', 'MOBIL', '2', 12.00, 'Berhasil Ditukar'),
('NH02', 'RUMAH', '1', 20.00, 'Gagal Ditukar');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_jenis_sampah_1020`
--

CREATE TABLE `tbl_jenis_sampah_1020` (
  `kode_sampah` varchar(4) NOT NULL,
  `nama_sampah` varchar(30) NOT NULL,
  `sataun` varchar(11) NOT NULL,
  `poin_per_kg` decimal(10,2) NOT NULL,
  `status` enum('Berhasil','Gagal') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_jenis_sampah_1020`
--

INSERT INTO `tbl_jenis_sampah_1020` (`kode_sampah`, `nama_sampah`, `sataun`, `poin_per_kg`, `status`) VALUES
('NM01', 'BOTOL AQUA', '10', 10.00, 'Berhasil'),
('NM02', 'BOTOL MARJAN', '10', 10.00, 'Gagal');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_nasabah_1020`
--

CREATE TABLE `tbl_nasabah_1020` (
  `id_nasabah` varchar(4) NOT NULL,
  `nama_nasabah` varchar(30) NOT NULL,
  `alamat` varchar(30) NOT NULL,
  `no_hp` varchar(12) NOT NULL,
  `tgl_daftar` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_nasabah_1020`
--

INSERT INTO `tbl_nasabah_1020` (`id_nasabah`, `nama_nasabah`, `alamat`, `no_hp`, `tgl_daftar`) VALUES
('NS01', 'Missi Herlan', 'JL.Sumatra Ds.Gunung Besar', '083152136732', '2026-11-12 06:18:25'),
('NS02', 'Yanto', 'JL.Sumatra', '0852763525', '2026-11-12 06:18:25');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_penukaran_1020`
--

CREATE TABLE `tbl_penukaran_1020` (
  `id_tukar` varchar(4) NOT NULL,
  `id_nasabah` varchar(4) NOT NULL,
  `id_petugas` varchar(4) NOT NULL,
  `tgl_tukar` datetime NOT NULL,
  `kode_hadiah` varchar(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_penukaran_1020`
--

INSERT INTO `tbl_penukaran_1020` (`id_tukar`, `id_nasabah`, `id_petugas`, `tgl_tukar`, `kode_hadiah`) VALUES
('NT01', 'NS01', 'NP01', '2026-11-12 06:43:38', 'NH01'),
('NT02', 'NS02', 'NP02', '2026-11-12 06:43:39', 'NH02');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_petugas_1020`
--

CREATE TABLE `tbl_petugas_1020` (
  `id_petuas` varchar(4) NOT NULL,
  `nama_petugas` varchar(30) NOT NULL,
  `no_hp` varchar(12) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_petugas_1020`
--

INSERT INTO `tbl_petugas_1020` (`id_petuas`, `nama_petugas`, `no_hp`) VALUES
('NP01', 'Desma', '082635653254'),
('NP02', 'Riko', '082378924746');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbl_setoran_1020`
--

CREATE TABLE `tbl_setoran_1020` (
  `id_setoran` varchar(4) NOT NULL,
  `id_nasabah` varchar(4) NOT NULL,
  `id_petugas` varchar(4) NOT NULL,
  `tgl_setoran` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tbl_setoran_1020`
--

INSERT INTO `tbl_setoran_1020` (`id_setoran`, `id_nasabah`, `id_petugas`, `tgl_setoran`) VALUES
('NN01', 'NS01', 'NP01', '2026-11-12 06:29:34'),
('NN02', 'NS02', 'NP02', '2026-11-12 06:29:34');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `tbl_detail_setoran`
--
ALTER TABLE `tbl_detail_setoran`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_setoran` (`id_setoran`),
  ADD KEY `kode_sampah` (`kode_sampah`);

--
-- Indeks untuk tabel `tbl_hadiah_1020`
--
ALTER TABLE `tbl_hadiah_1020`
  ADD PRIMARY KEY (`kode_hadiah`);

--
-- Indeks untuk tabel `tbl_jenis_sampah_1020`
--
ALTER TABLE `tbl_jenis_sampah_1020`
  ADD PRIMARY KEY (`kode_sampah`);

--
-- Indeks untuk tabel `tbl_nasabah_1020`
--
ALTER TABLE `tbl_nasabah_1020`
  ADD PRIMARY KEY (`id_nasabah`);

--
-- Indeks untuk tabel `tbl_penukaran_1020`
--
ALTER TABLE `tbl_penukaran_1020`
  ADD PRIMARY KEY (`id_tukar`),
  ADD KEY `id_nasabah` (`id_nasabah`),
  ADD KEY `id_petugas` (`id_petugas`),
  ADD KEY `kode_hadiah` (`kode_hadiah`);

--
-- Indeks untuk tabel `tbl_petugas_1020`
--
ALTER TABLE `tbl_petugas_1020`
  ADD PRIMARY KEY (`id_petuas`);

--
-- Indeks untuk tabel `tbl_setoran_1020`
--
ALTER TABLE `tbl_setoran_1020`
  ADD PRIMARY KEY (`id_setoran`),
  ADD KEY `id_nasabah` (`id_nasabah`),
  ADD KEY `id_petugas` (`id_petugas`);

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `tbl_detail_setoran`
--
ALTER TABLE `tbl_detail_setoran`
  ADD CONSTRAINT `tbl_detail_setoran_ibfk_1` FOREIGN KEY (`id_setoran`) REFERENCES `tbl_setoran_1020` (`id_setoran`),
  ADD CONSTRAINT `tbl_detail_setoran_ibfk_2` FOREIGN KEY (`kode_sampah`) REFERENCES `tbl_jenis_sampah_1020` (`kode_sampah`);

--
-- Ketidakleluasaan untuk tabel `tbl_penukaran_1020`
--
ALTER TABLE `tbl_penukaran_1020`
  ADD CONSTRAINT `tbl_penukaran_1020_ibfk_1` FOREIGN KEY (`id_nasabah`) REFERENCES `tbl_nasabah_1020` (`id_nasabah`),
  ADD CONSTRAINT `tbl_penukaran_1020_ibfk_2` FOREIGN KEY (`id_petugas`) REFERENCES `tbl_petugas_1020` (`id_petuas`),
  ADD CONSTRAINT `tbl_penukaran_1020_ibfk_3` FOREIGN KEY (`kode_hadiah`) REFERENCES `tbl_hadiah_1020` (`kode_hadiah`);

--
-- Ketidakleluasaan untuk tabel `tbl_setoran_1020`
--
ALTER TABLE `tbl_setoran_1020`
  ADD CONSTRAINT `tbl_setoran_1020_ibfk_1` FOREIGN KEY (`id_petugas`) REFERENCES `tbl_petugas_1020` (`id_petuas`),
  ADD CONSTRAINT `tbl_setoran_1020_ibfk_2` FOREIGN KEY (`id_nasabah`) REFERENCES `tbl_nasabah_1020` (`id_nasabah`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
