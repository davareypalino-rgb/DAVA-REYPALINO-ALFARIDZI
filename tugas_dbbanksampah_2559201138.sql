-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 12, 2026 at 04:53 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tugas_dbbanksampah_2559201138`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_setoran`
--

CREATE TABLE `detail_setoran` (
  `id_detail` varchar(5) NOT NULL,
  `id_setoran` varchar(5) NOT NULL,
  `kode_sampah` varchar(5) NOT NULL,
  `berat_kg` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `detail_setoran`
--

INSERT INTO `detail_setoran` (`id_detail`, `id_setoran`, `kode_sampah`, `berat_kg`) VALUES
('D001', 'S001', 'J001', 2.50),
('D002', 'S001', 'J002', 1.00),
('D003', 'S002', 'J003', 3.00);

-- --------------------------------------------------------

--
-- Table structure for table `hadiah`
--

CREATE TABLE `hadiah` (
  `kode_hadiah` varchar(5) NOT NULL,
  `nama_hadiah` varchar(50) NOT NULL,
  `stok` int(11) NOT NULL,
  `poin_tukar` int(11) NOT NULL,
  `status` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hadiah`
--

INSERT INTO `hadiah` (`kode_hadiah`, `nama_hadiah`, `stok`, `poin_tukar`, `status`) VALUES
('H001', 'Tas Belanja', 20, 300, 'Tersedia'),
('H002', 'Tumbler', 15, 500, 'Tersedia'),
('H003', 'Paket Sembako', 10, 1000, 'Tersedia');

-- --------------------------------------------------------

--
-- Table structure for table `jenis_sampah`
--

CREATE TABLE `jenis_sampah` (
  `kode_sampah` varchar(5) NOT NULL,
  `nama_sampah` varchar(40) NOT NULL,
  `satuan` varchar(10) NOT NULL,
  `poin_per_kg` int(11) NOT NULL,
  `status` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jenis_sampah`
--

INSERT INTO `jenis_sampah` (`kode_sampah`, `nama_sampah`, `satuan`, `poin_per_kg`, `status`) VALUES
('J001', 'Plastik', 'kg', 100, 'Aktif'),
('J002', 'Kertas', 'kg', 80, 'Aktif'),
('J003', 'Logam', 'kg', 150, 'Aktif');

-- --------------------------------------------------------

--
-- Table structure for table `nasabah`
--

CREATE TABLE `nasabah` (
  `id_nasabah` varchar(5) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `alamat` varchar(200) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `tgl_daftar` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nasabah`
--

INSERT INTO `nasabah` (`id_nasabah`, `nama`, `alamat`, `no_hp`, `tgl_daftar`) VALUES
('N001', 'Ahmad Fauzi', 'Jl. Melati No. 1', '081200000001', '2026-09-01'),
('N002', 'Bunga Sari', 'Jl. Mawar No. 2', '081200000002', '2026-09-02'),
('N003', 'Candra Wijaya', 'Jl. Kenanga No. 3', '081200000003', '2026-09-05'),
('N004', 'Dina Marlina', 'Jl. Anggrek No. 4', '081200000004', '2026-09-10'),
('N005', 'Eko Nugroho', 'Jl. Dahlia No. 5', '081200000005', '2026-09-12'),
('N006', 'Farah Nabila', 'Jl. Cempaka No. 6', '081200000006', '2026-09-20');

-- --------------------------------------------------------

--
-- Table structure for table `penukaran`
--

CREATE TABLE `penukaran` (
  `id_penukaran` varchar(5) NOT NULL,
  `id_nasabah` varchar(5) NOT NULL,
  `id_petugas` varchar(5) NOT NULL,
  `id_hadiah` varchar(5) NOT NULL,
  `tgl_penukaran` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penukaran`
--

INSERT INTO `penukaran` (`id_penukaran`, `id_nasabah`, `id_petugas`, `id_hadiah`, `tgl_penukaran`) VALUES
('T001', 'N001', 'P001', 'H001', '2026-09-15'),
('T002', 'N002', 'P002', 'H002', '2026-09-18');

-- --------------------------------------------------------

--
-- Table structure for table `petugas`
--

CREATE TABLE `petugas` (
  `id_petugas` varchar(5) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `petugas`
--

INSERT INTO `petugas` (`id_petugas`, `nama`, `no_hp`) VALUES
('P001', 'Rudi Hartono', '081300000001'),
('P002', 'Sinta Dewi', '081300000002');

-- --------------------------------------------------------

--
-- Table structure for table `setoran`
--

CREATE TABLE `setoran` (
  `id_setoran` varchar(5) NOT NULL,
  `id_nasabah` varchar(5) NOT NULL,
  `id_petugas` varchar(5) NOT NULL,
  `tgl_setoran` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `setoran`
--

INSERT INTO `setoran` (`id_setoran`, `id_nasabah`, `id_petugas`, `tgl_setoran`) VALUES
('S001', 'N001', 'P001', '2026-09-03'),
('S002', 'N002', 'P002', '2026-09-04');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_setoran`
--
ALTER TABLE `detail_setoran`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_setoran` (`id_setoran`);

--
-- Indexes for table `hadiah`
--
ALTER TABLE `hadiah`
  ADD PRIMARY KEY (`kode_hadiah`),
  ADD KEY `nama_hadiah` (`nama_hadiah`);

--
-- Indexes for table `jenis_sampah`
--
ALTER TABLE `jenis_sampah`
  ADD PRIMARY KEY (`kode_sampah`),
  ADD KEY `nama_sampah` (`nama_sampah`);

--
-- Indexes for table `nasabah`
--
ALTER TABLE `nasabah`
  ADD PRIMARY KEY (`id_nasabah`),
  ADD KEY `nama` (`nama`);

--
-- Indexes for table `penukaran`
--
ALTER TABLE `penukaran`
  ADD PRIMARY KEY (`id_penukaran`),
  ADD KEY `id_nasabah` (`id_nasabah`);

--
-- Indexes for table `petugas`
--
ALTER TABLE `petugas`
  ADD PRIMARY KEY (`id_petugas`),
  ADD KEY `nama` (`nama`);

--
-- Indexes for table `setoran`
--
ALTER TABLE `setoran`
  ADD PRIMARY KEY (`id_setoran`),
  ADD KEY `id_nasabah` (`id_nasabah`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
