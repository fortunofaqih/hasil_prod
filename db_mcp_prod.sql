-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 05, 2026 at 07:25 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_mcp_prod`
--

-- --------------------------------------------------------

--
-- Table structure for table `akses_edit`
--

CREATE TABLE `akses_edit` (
  `id` int(10) UNSIGNED NOT NULL,
  `request_edit_header_id` int(10) UNSIGNED DEFAULT NULL,
  `target_table` varchar(60) NOT NULL,
  `target_id` int(10) UNSIGNED NOT NULL,
  `opened_by` int(10) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `akses_edit`
--

INSERT INTO `akses_edit` (`id`, `request_edit_header_id`, `target_table`, `target_id`, `opened_by`, `is_active`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(1, 1, 'komplain_header', 1, 6, 0, 6, 6, '2026-12-03 09:27:30', '2026-12-03 09:29:42'),
(2, 2, 'komplain_header', 1, 6, 0, 6, 2, '2026-12-03 11:31:40', '2026-12-03 13:03:34'),
(3, 3, 'komplain_header', 2, 6, 0, 6, 8, '2026-12-03 16:10:50', '2026-12-03 16:11:39'),
(4, 4, 'komplain_header', 1, 6, 1, 6, 6, '2026-12-03 17:03:53', '2026-12-03 17:03:53');

-- --------------------------------------------------------

--
-- Table structure for table `do_detail`
--

CREATE TABLE `do_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `do_header_id` int(10) UNSIGNED NOT NULL,
  `ukuran` varchar(50) NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `satuan` varchar(20) NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `do_header`
--

CREATE TABLE `do_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `no_do` varchar(50) NOT NULL,
  `no_spk` varchar(50) NOT NULL,
  `tgl_order` date DEFAULT NULL,
  `tgl_ambil` date NOT NULL,
  `customer` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `ukuran` varchar(50) DEFAULT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `satuan` varchar(20) NOT NULL,
  `kategori_kirim` enum('Kirim','Las') NOT NULL DEFAULT 'Kirim',
  `file_do` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'ppic',
  `returned_to` varchar(20) DEFAULT NULL,
  `catatan_koreksi` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gudang_detail`
--

CREATE TABLE `gudang_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `gudang_header_id` int(10) UNSIGNED NOT NULL,
  `qc_detail_id` int(10) UNSIGNED DEFAULT NULL,
  `jumlah_siap` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gudang_header`
--

CREATE TABLE `gudang_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `qc_header_id` int(10) UNSIGNED NOT NULL,
  `no_spk` varchar(50) NOT NULL,
  `tgl_verifikasi` date NOT NULL,
  `jumlah_siap` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'manager',
  `released_at` datetime DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gudang_retur_detail`
--

CREATE TABLE `gudang_retur_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `gudang_retur_header_id` int(10) UNSIGNED NOT NULL,
  `ukuran` varchar(50) NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `satuan` varchar(20) NOT NULL,
  `berat_kg` decimal(12,2) NOT NULL DEFAULT 0.00,
  `bruto` decimal(12,2) DEFAULT NULL,
  `bobin` decimal(12,2) DEFAULT NULL,
  `netto` decimal(12,2) DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `retur_detail_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gudang_retur_detail`
--

INSERT INTO `gudang_retur_detail` (`id`, `gudang_retur_header_id`, `ukuran`, `jumlah`, `satuan`, `berat_kg`, `bruto`, `bobin`, `netto`, `created_by`, `modified_by`, `created_at`, `modified_at`, `retur_detail_id`) VALUES
(1, 1, '0.17X3X100 MPE UV 14%', 2.00, 'roll', 20.00, NULL, NULL, NULL, 5, 5, '2026-12-02 16:01:20', '2026-12-02 16:01:20', NULL),
(2, 2, '0.17X3X100 MPE UV 14%', 10.00, 'roll', 10.00, NULL, NULL, NULL, 5, 5, '2026-12-03 13:59:07', '2026-12-03 13:59:07', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `gudang_retur_header`
--

CREATE TABLE `gudang_retur_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `retur_id` int(10) UNSIGNED NOT NULL,
  `tgl_terima` date NOT NULL,
  `status_penerimaan` enum('menunggu','diterima','ditolak') NOT NULL DEFAULT 'menunggu',
  `alasan_penolakan` text DEFAULT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `catatan` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gudang_retur_header`
--

INSERT INTO `gudang_retur_header` (`id`, `retur_id`, `tgl_terima`, `status_penerimaan`, `alasan_penolakan`, `status`, `catatan`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(1, 1, '2026-12-02', 'menunggu', NULL, 'closed', 'truskan ke produksi', 5, 5, '2026-12-02 16:01:20', '2026-12-02 16:01:20'),
(2, 2, '2026-12-03', 'menunggu', NULL, 'closed', '-', 5, 5, '2026-12-03 13:59:07', '2026-12-03 13:59:07');

-- --------------------------------------------------------

--
-- Table structure for table `komplain_detail`
--

CREATE TABLE `komplain_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `komplain_header_id` int(10) UNSIGNED NOT NULL,
  `ukuran` varchar(50) NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `jumlah_kg` decimal(14,2) NOT NULL DEFAULT 0.00,
  `satuan` varchar(20) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `komplain_detail`
--

INSERT INTO `komplain_detail` (`id`, `komplain_header_id`, `ukuran`, `jumlah`, `jumlah_kg`, `satuan`, `keterangan`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(2, 1, '0.17X3X100 MPE UV 14%', 2.00, 20.00, 'roll', 'BINTIK', 2, 2, '2026-12-03 13:03:34', '2026-12-03 13:03:34'),
(3, 2, '0.17X3X100 MPE UV 14%', 2.00, 10.00, 'roll', 'BINTIK', 2, 2, '2026-12-03 13:51:41', '2026-12-03 13:51:41');

-- --------------------------------------------------------

--
-- Table structure for table `komplain_header`
--

CREATE TABLE `komplain_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `no_komplain` varchar(50) NOT NULL,
  `no_sj` varchar(50) NOT NULL,
  `customer` varchar(150) NOT NULL,
  `tgl_komplain` date NOT NULL,
  `kategori` varchar(30) DEFAULT NULL,
  `tgl_kirim` date DEFAULT NULL,
  `no_mcp` varchar(50) DEFAULT NULL,
  `jenis` enum('komplain_saja','retur') NOT NULL DEFAULT 'komplain_saja',
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `bukti_keluhan` varchar(255) DEFAULT NULL,
  `bukti_selesai` varchar(255) DEFAULT NULL,
  `keterangan_selesai` text DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `ket_lainnya` text DEFAULT NULL,
  `ket_lainnya_by` int(10) UNSIGNED DEFAULT NULL,
  `ket_lainnya_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `komplain_header`
--

INSERT INTO `komplain_header` (`id`, `no_komplain`, `no_sj`, `customer`, `tgl_komplain`, `kategori`, `tgl_kirim`, `no_mcp`, `jenis`, `status`, `bukti_keluhan`, `bukti_selesai`, `keterangan_selesai`, `closed_at`, `created_by`, `modified_by`, `created_at`, `modified_at`, `ket_lainnya`, `ket_lainnya_by`, `ket_lainnya_at`) VALUES
(1, 'KMP-261202-0001', '001798', 'SARMIN', '2026-12-02', 'PP ROLL', '2026-12-01', 'MCP-9090', 'retur', 'closed', '20261202151140_0d9477aba3ca.jpeg', NULL, 'Tindak lanjut produksi (keluhan mutu): stokan', NULL, 2, 2, '2026-12-02 15:11:40', '2026-12-03 13:03:34', 'barang sudah direvisi', 2, '2026-12-03 13:03:53'),
(2, 'KMP-261203-0002', '001766', 'PT xyz', '2026-12-03', 'HD', '2026-12-03', 'MCP-9091', 'komplain_saja', 'closed', '20261203135141_57f496a41d2a.pdf', NULL, NULL, NULL, 2, 8, '2026-12-03 13:51:41', '2026-12-03 16:11:39', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `komplain_tindakan_detail`
--

CREATE TABLE `komplain_tindakan_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `komplain_tindakan_header_id` int(10) UNSIGNED NOT NULL,
  `tindakan` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `komplain_tindakan_detail`
--

INSERT INTO `komplain_tindakan_detail` (`id`, `komplain_tindakan_header_id`, `tindakan`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(2, 1, 'sudah cek stok lg', 8, 8, '2026-12-03 16:11:39', '2026-12-03 16:11:39');

-- --------------------------------------------------------

--
-- Table structure for table `komplain_tindakan_header`
--

CREATE TABLE `komplain_tindakan_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `komplain_id` int(10) UNSIGNED NOT NULL,
  `tgl_tindakan` date NOT NULL,
  `detail_produksi_json` longtext DEFAULT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `komplain_tindakan_header`
--

INSERT INTO `komplain_tindakan_header` (`id`, `komplain_id`, `tgl_tindakan`, `detail_produksi_json`, `status`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(1, 2, '2026-12-03', '[{\"tgl_produksi\":\"2026-12-03\",\"shift\":\"1\",\"no_mesin\":\"mbhd23\",\"nama_operator\":\"rudi\",\"nama_mandor\":\"budi\",\"nama_kabag\":\"andi\",\"nama_qc\":\"kiki\",\"bruto\":\"1\",\"bobin\":\"1\",\"netto\":\"1\"}]', 'closed', 8, 8, '2026-12-03 15:52:53', '2026-12-03 16:11:39');

-- --------------------------------------------------------

--
-- Table structure for table `manager_detail`
--

CREATE TABLE `manager_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `manager_header_id` int(10) UNSIGNED NOT NULL,
  `stage` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL,
  `catatan` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `manager_header`
--

CREATE TABLE `manager_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `do_header_id` int(10) UNSIGNED NOT NULL,
  `no_spk` varchar(50) NOT NULL,
  `tgl_verifikasi` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'menunggu',
  `catatan` text DEFAULT NULL,
  `released_at` datetime DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menus`
--

CREATE TABLE `menus` (
  `id` int(10) UNSIGNED NOT NULL,
  `menu_key` varchar(50) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `route` varchar(150) NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `urut` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menus`
--

INSERT INTO `menus` (`id`, `menu_key`, `nama`, `route`, `icon`, `urut`, `is_active`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(1, 'dashboard', 'Dashboard', 'dashboard.php', 'bi-house-door', 1, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(2, 'marketing', 'Input DO', 'marketing.php', 'bi-file-earmark-plus', 2, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(3, 'ppic', 'QA', 'ppic.php', 'bi-gear', 3, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:27:52'),
(4, 'qc', 'SPV', 'qc.php', 'bi-check-circle', 4, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:27:52'),
(5, 'gudang', 'Ambil Gudang', 'gudang.php', 'bi-box-seam', 5, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(6, 'manager', 'Verifikasi Ambil Barang', 'manager.php', 'bi-clipboard-check', 6, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(7, 'admin', 'Administrasi', 'admin.php', 'bi-shield-lock', 7, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(8, 'barang_kembalian', 'Barang Kembalian', 'barang_kembalian.php', 'bi-truck', 8, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(9, 'komplain', 'Komplain Mutu', 'komplain.php', 'bi-exclamation-diamond', 9, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(10, 'produksi_retur', 'Retur QA', 'produksi_retur.php', 'bi-tools', 10, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:27:52'),
(11, 'gudang_retur', 'Retur Gudang', 'gudang_retur.php', 'bi-box-seam', 11, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(12, 'laporan_retur', 'Laporan Retur', 'laporan_retur.php', 'bi-bar-chart', 12, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(13, 'laporan_satpam', 'Laporan Satpam', 'laporan_satpam.php', 'bi-printer', 14, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-02 18:01:10'),
(14, 'laporan_marketing', 'Cetak Laporan', 'laporan_marketing.php', 'bi-printer', 15, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-02 18:01:10'),
(15, 'laporan_gudang', 'Cetak Lap. Retur', 'laporan_gudang.php', 'bi-printer', 16, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-02 18:01:10'),
(16, 'laporan_produksi', 'Cetak Lap. QA', 'laporan_produksi.php', 'bi-printer', 18, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:27:52'),
(17, 'akses', 'Akses', 'akses.php', 'bi-unlock-keyhole', 14, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-02 18:01:10'),
(18, 'rekap_retur', 'Rekap Retur', 'rekap_retur.php', 'bi-file-earmark-spreadsheet', 13, 1, NULL, NULL, '2026-12-02 18:01:10', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `produksi_detail`
--

CREATE TABLE `produksi_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `produksi_header_id` int(10) UNSIGNED NOT NULL,
  `do_detail_id` int(10) UNSIGNED DEFAULT NULL,
  `ukuran` varchar(50) NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `satuan` varchar(20) NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `produksi_header`
--

CREATE TABLE `produksi_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `do_header_id` int(10) UNSIGNED NOT NULL,
  `no_spk` varchar(50) NOT NULL,
  `jenis_proses` enum('roll','potong') NOT NULL DEFAULT 'roll',
  `tgl_rencana_roll` date DEFAULT NULL,
  `tgl_realisasi_roll` date DEFAULT NULL,
  `tgl_rencana_potong` date DEFAULT NULL,
  `tgl_realisasi_potong` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'qc',
  `catatan` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `produksi_retur_detail`
--

CREATE TABLE `produksi_retur_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `produksi_retur_header_id` int(10) UNSIGNED NOT NULL,
  `ukuran` varchar(50) NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `satuan` varchar(20) NOT NULL,
  `tindakan` text DEFAULT NULL,
  `penyebab_retur` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produksi_retur_detail`
--

INSERT INTO `produksi_retur_detail` (`id`, `produksi_retur_header_id`, `ukuran`, `jumlah`, `satuan`, `tindakan`, `penyebab_retur`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(2, 1, '0.17X3X100 MPE UV 14%', 2.00, 'roll', 'bintik', 'bintik', 8, 8, '2026-12-03 09:28:50', '2026-12-03 09:28:50'),
(3, 2, '0.17X3X100 MPE UV 14%', 10.00, 'roll', 'bintik', 'bintik', 8, 8, '2026-12-03 16:12:46', '2026-12-03 16:12:46');

-- --------------------------------------------------------

--
-- Table structure for table `produksi_retur_header`
--

CREATE TABLE `produksi_retur_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `retur_id` int(10) UNSIGNED DEFAULT NULL,
  `tgl_produksi` date DEFAULT NULL,
  `shift` varchar(5) DEFAULT NULL,
  `no_mesin` varchar(50) DEFAULT NULL,
  `nama_operator` varchar(100) DEFAULT NULL,
  `nama_mandor` varchar(100) DEFAULT NULL,
  `nama_kabag` varchar(100) DEFAULT NULL,
  `nama_qc` varchar(100) DEFAULT NULL,
  `bruto` decimal(12,2) DEFAULT NULL,
  `bobin` decimal(12,2) DEFAULT NULL,
  `netto` decimal(12,2) DEFAULT NULL,
  `komplain_id` int(10) UNSIGNED DEFAULT NULL,
  `tgl_tindakan` date NOT NULL,
  `keterangan` text DEFAULT NULL,
  `jenis_selesai` enum('revisi','afal','masuk stok','other') DEFAULT NULL,
  `jenis_selesai_lain` varchar(100) DEFAULT NULL,
  `tindakan_perbaikan` text DEFAULT NULL,
  `bon_no` varchar(50) DEFAULT NULL,
  `bon_at` datetime DEFAULT NULL,
  `keputusan` enum('selesai','reject') DEFAULT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produksi_retur_header`
--

INSERT INTO `produksi_retur_header` (`id`, `retur_id`, `tgl_produksi`, `shift`, `no_mesin`, `nama_operator`, `nama_mandor`, `nama_kabag`, `nama_qc`, `bruto`, `bobin`, `netto`, `komplain_id`, `tgl_tindakan`, `keterangan`, `jenis_selesai`, `jenis_selesai_lain`, `tindakan_perbaikan`, `bon_no`, `bon_at`, `keputusan`, `status`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(1, NULL, '2026-12-02', '1', 'mbhd2', 'oki', 'hasan', 'dadang', 'ifran', 20.00, 2.00, 20.00, 1, '2026-12-02', 'stokan', 'revisi', NULL, 'membersihkan mesin', 'BON-REV-261202-0001', '2026-12-02 16:44:17', NULL, 'closed', 8, 8, '2026-12-02 16:44:17', '2026-12-03 09:28:50'),
(2, 2, '2026-12-03', '1', 'mbhd2', 'oki', 'hasan', 'dadang', 'ifran', 1.00, 1.00, 1.00, NULL, '2026-12-03', 'stokan', 'afal', NULL, 'tes', 'BON-AFAL-261203-0002', '2026-12-03 16:12:46', NULL, 'closed', 8, 8, '2026-12-03 16:12:46', '2026-12-03 16:12:46');

-- --------------------------------------------------------

--
-- Table structure for table `produksi_retur_shift`
--

CREATE TABLE `produksi_retur_shift` (
  `id` int(10) UNSIGNED NOT NULL,
  `produksi_retur_header_id` int(10) UNSIGNED NOT NULL,
  `urut` int(10) UNSIGNED NOT NULL,
  `tgl_produksi` date NOT NULL,
  `shift` varchar(5) NOT NULL,
  `no_mesin` varchar(50) NOT NULL,
  `nama_operator` varchar(100) NOT NULL,
  `nama_mandor` varchar(100) NOT NULL,
  `nama_kabag` varchar(100) NOT NULL,
  `nama_qc` varchar(100) NOT NULL,
  `bruto` decimal(12,2) NOT NULL,
  `bobin` decimal(12,2) NOT NULL,
  `netto` decimal(12,2) NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produksi_retur_shift`
--

INSERT INTO `produksi_retur_shift` (`id`, `produksi_retur_header_id`, `urut`, `tgl_produksi`, `shift`, `no_mesin`, `nama_operator`, `nama_mandor`, `nama_kabag`, `nama_qc`, `bruto`, `bobin`, `netto`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(3, 1, 1, '2026-12-02', '1', 'mbhd2', 'oki', 'hasan', 'dadang', 'ifran', 10.00, 1.00, 10.00, 8, 8, '2026-12-03 09:28:50', NULL),
(4, 1, 2, '2026-12-02', '2', 'mbhd2', 'fitri', 'yanti', 'tarji', 'ifran', 10.00, 1.00, 10.00, 8, 8, '2026-12-03 09:28:50', NULL),
(5, 2, 1, '2026-12-03', '1', 'mbhd2', 'oki', 'hasan', 'dadang', 'ifran', 1.00, 1.00, 1.00, 8, 8, '2026-12-03 16:12:46', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `qc_detail`
--

CREATE TABLE `qc_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `qc_header_id` int(10) UNSIGNED NOT NULL,
  `produksi_detail_id` int(10) UNSIGNED DEFAULT NULL,
  `jumlah_lolos` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `qc_header`
--

CREATE TABLE `qc_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `produksi_header_id` int(10) UNSIGNED NOT NULL,
  `no_spk` varchar(50) NOT NULL,
  `tgl_verifikasi` date NOT NULL,
  `jumlah_lolos` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'gudang',
  `catatan` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `request_edit_detail`
--

CREATE TABLE `request_edit_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `request_edit_header_id` int(10) UNSIGNED NOT NULL,
  `alasan` text NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `request_edit_detail`
--

INSERT INTO `request_edit_detail` (`id`, `request_edit_header_id`, `alasan`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(1, 1, 'belum isi tindakan', 8, 8, '2026-12-03 09:26:57', '2026-12-03 09:26:57'),
(2, 2, 'koreksi data', 2, 2, '2026-12-03 11:04:17', '2026-12-03 11:04:17'),
(3, 3, 'koreks', 8, 8, '2026-12-03 16:09:54', '2026-12-03 16:09:54'),
(4, 4, 'coba no mesin', 8, 8, '2026-12-03 17:02:25', '2026-12-03 17:02:25');

-- --------------------------------------------------------

--
-- Table structure for table `request_edit_header`
--

CREATE TABLE `request_edit_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `requester_id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `role` varchar(30) NOT NULL,
  `portal` varchar(100) NOT NULL,
  `target_table` varchar(60) NOT NULL,
  `target_id` int(10) UNSIGNED NOT NULL,
  `status` enum('pending','approved','rejected','closed') NOT NULL DEFAULT 'pending',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `request_edit_header`
--

INSERT INTO `request_edit_header` (`id`, `requester_id`, `nama`, `role`, `portal`, `target_table`, `target_id`, `status`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(1, 8, 'Admin Produksi', 'produksi', 'produksi_retur.php', 'komplain_header', 1, 'rejected', 8, 6, '2026-12-03 09:26:57', '2026-12-03 09:29:42'),
(2, 2, 'User A - Marketing', 'marketing', 'komplain.php', 'komplain_header', 1, 'closed', 2, 2, '2026-12-03 11:04:17', '2026-12-03 13:03:34'),
(3, 8, 'Admin Produksi', 'produksi', 'produksi_retur.php', 'komplain_header', 2, 'closed', 8, 8, '2026-12-03 16:09:54', '2026-12-03 16:11:39'),
(4, 8, 'Admin Produksi', 'produksi', 'produksi_retur.php', 'komplain_header', 1, 'approved', 8, 6, '2026-12-03 17:02:25', '2026-12-03 17:03:53');

-- --------------------------------------------------------

--
-- Table structure for table `retur_detail`
--

CREATE TABLE `retur_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `retur_header_id` int(10) UNSIGNED NOT NULL,
  `komplain_detail_id` int(10) UNSIGNED DEFAULT NULL,
  `ukuran` varchar(50) NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `jumlah_kg` decimal(14,2) NOT NULL DEFAULT 0.00,
  `satuan` varchar(20) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `bruto` decimal(12,2) DEFAULT NULL,
  `bobin` decimal(12,2) DEFAULT NULL,
  `netto` decimal(12,2) DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `retur_detail`
--

INSERT INTO `retur_detail` (`id`, `retur_header_id`, `komplain_detail_id`, `ukuran`, `jumlah`, `jumlah_kg`, `satuan`, `keterangan`, `bruto`, `bobin`, `netto`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(2, 1, NULL, '0.17X3X100 MPE UV 14%', 2.00, 20.00, 'roll', 'BINTIK', NULL, NULL, NULL, 7, 7, '2026-12-02 15:33:05', '2026-12-02 15:33:05'),
(4, 2, NULL, '0.17X3X100 MPE UV 14%', 10.00, 10.00, 'roll', 'sobek', NULL, NULL, NULL, 7, 7, '2026-12-03 13:56:23', '2026-12-03 13:56:23');

-- --------------------------------------------------------

--
-- Table structure for table `retur_header`
--

CREATE TABLE `retur_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `no_retur` varchar(50) NOT NULL,
  `no_sj` varchar(50) NOT NULL,
  `nopol` varchar(30) NOT NULL,
  `nama_sopir` varchar(100) NOT NULL,
  `customer` varchar(150) NOT NULL,
  `tgl_kembali` date NOT NULL,
  `jam_masuk_mobil` time DEFAULT NULL,
  `alasan` enum('belum terverifikasi','gagal kirim - customer tutup','gagal kirim - sisa sales kelilingan','keluhan mutu','titipan','lainnya') NOT NULL,
  `alasan_lain` varchar(150) DEFAULT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `marketing_confirm` enum('yes','no') DEFAULT NULL,
  `marketing_confirm_by` int(10) UNSIGNED DEFAULT NULL,
  `marketing_confirm_at` datetime DEFAULT NULL,
  `komplain_id` int(10) UNSIGNED DEFAULT NULL,
  `asal_usul` varchar(100) DEFAULT NULL,
  `catatan_gudang` text DEFAULT NULL,
  `keterangan_produksi` text DEFAULT NULL,
  `produksi_selesai_by` int(10) UNSIGNED DEFAULT NULL,
  `produksi_selesai_at` datetime DEFAULT NULL,
  `diteruskan_produksi_by` int(10) UNSIGNED DEFAULT NULL,
  `diteruskan_produksi_at` datetime DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `ket_lainnya` text DEFAULT NULL,
  `ket_lainnya_by` int(10) UNSIGNED DEFAULT NULL,
  `ket_lainnya_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `retur_header`
--

INSERT INTO `retur_header` (`id`, `no_retur`, `no_sj`, `nopol`, `nama_sopir`, `customer`, `tgl_kembali`, `jam_masuk_mobil`, `alasan`, `alasan_lain`, `status`, `marketing_confirm`, `marketing_confirm_by`, `marketing_confirm_at`, `komplain_id`, `asal_usul`, `catatan_gudang`, `keterangan_produksi`, `produksi_selesai_by`, `produksi_selesai_at`, `diteruskan_produksi_by`, `diteruskan_produksi_at`, `created_by`, `modified_by`, `created_at`, `modified_at`, `ket_lainnya`, `ket_lainnya_by`, `ket_lainnya_at`) VALUES
(1, 'RTR-261202-0001', '001798', 'L2234', 'DONO', 'SARMIN', '2026-12-02', '15:32:00', 'keluhan mutu', NULL, 'closed', NULL, NULL, NULL, 1, 'keluhan mutu', 'truskan ke produksi', 'stokan', 8, '2026-12-03 09:28:50', 5, '2026-12-02 16:01:20', 7, 8, '2026-12-02 15:25:41', '2026-12-03 09:28:50', NULL, NULL, NULL),
(2, 'RTR-261203-0002', '-', 'L2234', 'DONO', 'SARMIN', '2026-12-03', '13:55:00', 'keluhan mutu', NULL, 'closed', 'yes', 2, '2026-12-03 13:57:18', NULL, 'keluhan mutu', '-', 'stokan', 8, '2026-12-03 16:12:46', 5, '2026-12-03 13:59:07', 7, 8, '2026-12-03 13:56:05', '2026-12-03 16:12:46', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `retur_tindakan_detail`
--

CREATE TABLE `retur_tindakan_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `retur_tindakan_header_id` int(10) UNSIGNED NOT NULL,
  `tindakan` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `retur_tindakan_header`
--

CREATE TABLE `retur_tindakan_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `retur_id` int(10) UNSIGNED NOT NULL,
  `tgl_tindakan` date NOT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `role_menus`
--

CREATE TABLE `role_menus` (
  `id` int(10) UNSIGNED NOT NULL,
  `role` varchar(20) NOT NULL,
  `menu_id` int(10) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_menus`
--

INSERT INTO `role_menus` (`id`, `role`, `menu_id`, `is_active`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(1, 'admin', 7, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(2, 'admin', 17, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(3, 'admin', 8, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(4, 'admin', 1, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(5, 'admin', 5, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(6, 'admin', 11, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(7, 'admin', 9, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(8, 'admin', 15, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(9, 'admin', 14, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(10, 'admin', 16, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(11, 'admin', 12, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(12, 'admin', 13, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(13, 'admin', 6, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(14, 'admin', 2, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(15, 'admin', 3, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(16, 'admin', 10, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(17, 'admin', 4, 0, NULL, NULL, '2026-12-02 14:53:22', '2026-12-03 15:13:26'),
(32, 'marketing', 1, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(33, 'marketing', 2, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(34, 'marketing', 9, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(35, 'marketing', 14, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(36, 'ppic', 1, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(37, 'ppic', 3, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(38, 'SPV', 1, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:27:52'),
(39, 'SPV', 4, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:27:52'),
(40, 'gudang', 1, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(41, 'gudang', 5, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(42, 'gudang', 11, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(43, 'gudang', 15, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(44, 'manager', 1, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(45, 'manager', 6, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(46, 'manager', 12, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(47, 'manager', 17, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(48, 'satpam', 1, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(49, 'satpam', 8, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(50, 'satpam', 13, 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(51, 'QA', 1, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:27:52'),
(52, 'QA', 10, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:27:52'),
(53, 'QA', 16, 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:27:52'),
(54, 'manager', 18, 1, NULL, NULL, '2026-12-02 18:01:10', NULL),
(55, 'admin', 18, 0, NULL, NULL, '2026-12-02 18:01:10', '2026-12-03 15:13:26');

-- --------------------------------------------------------

--
-- Table structure for table `tracking_detail`
--

CREATE TABLE `tracking_detail` (
  `id` int(10) UNSIGNED NOT NULL,
  `tracking_header_id` int(10) UNSIGNED NOT NULL,
  `stage` varchar(20) NOT NULL,
  `status_sebelum` varchar(20) DEFAULT NULL,
  `status_sesudah` varchar(20) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tracking_header`
--

CREATE TABLE `tracking_header` (
  `id` int(10) UNSIGNED NOT NULL,
  `do_header_id` int(10) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `role` enum('admin','marketing','ppic','SPV','gudang','manager','satpam','QA') NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `modified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `modified_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama`, `role`, `email`, `is_active`, `created_by`, `modified_by`, `created_at`, `modified_at`) VALUES
(1, 'admin', '$2y$10$FGebVC9NN9/PVxlpKxhWF.ievJ16Ko4IDKi8fXMxyExyruQMxFqQW', 'Administrator', 'admin', 'admin@mcp.co.id', 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(2, 'marketing', '$2y$10$YOwYlgTRv4rt2tteLszZSeFClR.pRNZJ6IjjkTW24s.JY/dJcApk.', 'User A - Marketing', 'marketing', 'marketing@mcp.co.id', 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(3, 'ppic', '$2y$10$dd0vFzG4HMTIcit3uB4vfu2TNuGKxFmxiTMZXbgeoTm1VS/AibPbm', 'Staff PPIC', 'ppic', 'ppic@mcp.co.id', 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(4, 'spv', '$2y$10$kfFebFk27RHF03CmqnLiwOFZ4tnxiJmFlBkXPI/2pU.hPIdMmYd8a', 'Staff SPV', 'SPV', 'qc@mcp.co.id', 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:21:45'),
(5, 'gudang', '$2y$10$tdpY9IdZWD.nYLloVYrwa.iX/DfUF.9EbJyEl7ipnEwkGICVgFN22', 'Admin Gudang', 'gudang', 'gudang@mcp.co.id', 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(6, 'manager', '$2y$10$IV./OKbOplIN5KPPwxm/VebwJCIkr2e59GCyJOGUMIHSjoOWF8YmS', 'Manager', 'manager', 'manager@mcp.co.id', 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(7, 'satpam', '$2y$10$k9clfD.4V42OFyEqW16wT.k7Ra2nFDBYhG0X3xgdFxCnfU/kFfNUa', 'Satpam PT. MCP', 'satpam', 'satpam@mcp.co.id', 1, NULL, NULL, '2026-12-02 14:53:22', NULL),
(8, 'QA', '$2y$10$TDEUPZs.Voeq11Jh.DoxFe31zQ.aLFQOH4TeUrVJw20lk8.4abp.i', 'Admin Produksi', 'QA', 'qa@mcp.co.id', 1, NULL, NULL, '2026-12-02 14:53:22', '2026-12-05 09:22:16'),
(9, 'fortuno', '$2y$10$Acj3ZZnFL72zXD/8pSFXheClk2qrEDQC2Ww7QKwg4kc9TiIWWqdam', 'Fortuno', 'marketing', 'fortuntun@gmail.com', 1, 1, 9, '2026-12-04 08:47:53', '2026-12-04 08:52:34');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `akses_edit`
--
ALTER TABLE `akses_edit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_ae_request` (`request_edit_header_id`),
  ADD KEY `idx_akses` (`target_table`,`target_id`,`is_active`);

--
-- Indexes for table `do_detail`
--
ALTER TABLE `do_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_dod_header` (`do_header_id`);

--
-- Indexes for table `do_header`
--
ALTER TABLE `do_header`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_do` (`no_do`),
  ADD KEY `fk_doh_user` (`created_by`);

--
-- Indexes for table `gudang_detail`
--
ALTER TABLE `gudang_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_gd_gh` (`gudang_header_id`),
  ADD KEY `fk_gd_qcd` (`qc_detail_id`);

--
-- Indexes for table `gudang_header`
--
ALTER TABLE `gudang_header`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_gh_qc` (`qc_header_id`);

--
-- Indexes for table `gudang_retur_detail`
--
ALTER TABLE `gudang_retur_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_grd_retur_detail` (`retur_detail_id`),
  ADD KEY `fk_grd_header` (`gudang_retur_header_id`);

--
-- Indexes for table `gudang_retur_header`
--
ALTER TABLE `gudang_retur_header`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_grh_retur` (`retur_id`);

--
-- Indexes for table `komplain_detail`
--
ALTER TABLE `komplain_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_kd_header` (`komplain_header_id`);

--
-- Indexes for table `komplain_header`
--
ALTER TABLE `komplain_header`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_komplain` (`no_komplain`);

--
-- Indexes for table `komplain_tindakan_detail`
--
ALTER TABLE `komplain_tindakan_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_ktd_header` (`komplain_tindakan_header_id`);

--
-- Indexes for table `komplain_tindakan_header`
--
ALTER TABLE `komplain_tindakan_header`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_kth_komplain` (`komplain_id`);

--
-- Indexes for table `manager_detail`
--
ALTER TABLE `manager_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_md_mh` (`manager_header_id`);

--
-- Indexes for table `manager_header`
--
ALTER TABLE `manager_header`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_manager_header_do_header` (`do_header_id`);

--
-- Indexes for table `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `menu_key` (`menu_key`);

--
-- Indexes for table `produksi_detail`
--
ALTER TABLE `produksi_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_prod_header` (`produksi_header_id`),
  ADD KEY `fk_prod_dod` (`do_detail_id`);

--
-- Indexes for table `produksi_header`
--
ALTER TABLE `produksi_header`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_proh_do` (`do_header_id`);

--
-- Indexes for table `produksi_retur_detail`
--
ALTER TABLE `produksi_retur_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_prd_header` (`produksi_retur_header_id`);

--
-- Indexes for table `produksi_retur_header`
--
ALTER TABLE `produksi_retur_header`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_prh_retur` (`retur_id`),
  ADD KEY `fk_prh_komplain` (`komplain_id`);

--
-- Indexes for table `produksi_retur_shift`
--
ALTER TABLE `produksi_retur_shift`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_prshift_urut` (`produksi_retur_header_id`,`urut`);

--
-- Indexes for table `qc_detail`
--
ALTER TABLE `qc_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_qcd_qch` (`qc_header_id`),
  ADD KEY `fk_qcd_prod` (`produksi_detail_id`);

--
-- Indexes for table `qc_header`
--
ALTER TABLE `qc_header`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_qch_pro` (`produksi_header_id`);

--
-- Indexes for table `request_edit_detail`
--
ALTER TABLE `request_edit_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_red_header` (`request_edit_header_id`);

--
-- Indexes for table `request_edit_header`
--
ALTER TABLE `request_edit_header`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reh_requester` (`requester_id`),
  ADD KEY `idx_target` (`target_table`,`target_id`);

--
-- Indexes for table `retur_detail`
--
ALTER TABLE `retur_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rd_header` (`retur_header_id`),
  ADD KEY `fk_rd_komdetail` (`komplain_detail_id`);

--
-- Indexes for table `retur_header`
--
ALTER TABLE `retur_header`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_retur` (`no_retur`),
  ADD KEY `fk_rh_komplain` (`komplain_id`);

--
-- Indexes for table `retur_tindakan_detail`
--
ALTER TABLE `retur_tindakan_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rtd_header` (`retur_tindakan_header_id`);

--
-- Indexes for table `retur_tindakan_header`
--
ALTER TABLE `retur_tindakan_header`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rth_retur` (`retur_id`);

--
-- Indexes for table `role_menus`
--
ALTER TABLE `role_menus`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_role_menu` (`role`,`menu_id`),
  ADD KEY `fk_rolemenus_menu` (`menu_id`);

--
-- Indexes for table `tracking_detail`
--
ALTER TABLE `tracking_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_td_th` (`tracking_header_id`);

--
-- Indexes for table `tracking_header`
--
ALTER TABLE `tracking_header`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_th_do` (`do_header_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_users_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `akses_edit`
--
ALTER TABLE `akses_edit`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `do_detail`
--
ALTER TABLE `do_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `do_header`
--
ALTER TABLE `do_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gudang_detail`
--
ALTER TABLE `gudang_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gudang_header`
--
ALTER TABLE `gudang_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gudang_retur_detail`
--
ALTER TABLE `gudang_retur_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `gudang_retur_header`
--
ALTER TABLE `gudang_retur_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `komplain_detail`
--
ALTER TABLE `komplain_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `komplain_header`
--
ALTER TABLE `komplain_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `komplain_tindakan_detail`
--
ALTER TABLE `komplain_tindakan_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `komplain_tindakan_header`
--
ALTER TABLE `komplain_tindakan_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `manager_detail`
--
ALTER TABLE `manager_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `manager_header`
--
ALTER TABLE `manager_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `menus`
--
ALTER TABLE `menus`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `produksi_detail`
--
ALTER TABLE `produksi_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `produksi_header`
--
ALTER TABLE `produksi_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `produksi_retur_detail`
--
ALTER TABLE `produksi_retur_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `produksi_retur_header`
--
ALTER TABLE `produksi_retur_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `produksi_retur_shift`
--
ALTER TABLE `produksi_retur_shift`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `qc_detail`
--
ALTER TABLE `qc_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `qc_header`
--
ALTER TABLE `qc_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `request_edit_detail`
--
ALTER TABLE `request_edit_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `request_edit_header`
--
ALTER TABLE `request_edit_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `retur_detail`
--
ALTER TABLE `retur_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `retur_header`
--
ALTER TABLE `retur_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `retur_tindakan_detail`
--
ALTER TABLE `retur_tindakan_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `retur_tindakan_header`
--
ALTER TABLE `retur_tindakan_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `role_menus`
--
ALTER TABLE `role_menus`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `tracking_detail`
--
ALTER TABLE `tracking_detail`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tracking_header`
--
ALTER TABLE `tracking_header`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `akses_edit`
--
ALTER TABLE `akses_edit`
  ADD CONSTRAINT `fk_ae_request` FOREIGN KEY (`request_edit_header_id`) REFERENCES `request_edit_header` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `do_detail`
--
ALTER TABLE `do_detail`
  ADD CONSTRAINT `fk_dod_header` FOREIGN KEY (`do_header_id`) REFERENCES `do_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `do_header`
--
ALTER TABLE `do_header`
  ADD CONSTRAINT `fk_doh_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `gudang_detail`
--
ALTER TABLE `gudang_detail`
  ADD CONSTRAINT `fk_gd_gh` FOREIGN KEY (`gudang_header_id`) REFERENCES `gudang_header` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_gd_qcd` FOREIGN KEY (`qc_detail_id`) REFERENCES `qc_detail` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `gudang_header`
--
ALTER TABLE `gudang_header`
  ADD CONSTRAINT `fk_gh_qc` FOREIGN KEY (`qc_header_id`) REFERENCES `qc_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `gudang_retur_detail`
--
ALTER TABLE `gudang_retur_detail`
  ADD CONSTRAINT `fk_grd_header` FOREIGN KEY (`gudang_retur_header_id`) REFERENCES `gudang_retur_header` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_grd_retur_detail` FOREIGN KEY (`retur_detail_id`) REFERENCES `retur_detail` (`id`);

--
-- Constraints for table `gudang_retur_header`
--
ALTER TABLE `gudang_retur_header`
  ADD CONSTRAINT `fk_grh_retur` FOREIGN KEY (`retur_id`) REFERENCES `retur_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `komplain_detail`
--
ALTER TABLE `komplain_detail`
  ADD CONSTRAINT `fk_kd_header` FOREIGN KEY (`komplain_header_id`) REFERENCES `komplain_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `komplain_tindakan_detail`
--
ALTER TABLE `komplain_tindakan_detail`
  ADD CONSTRAINT `fk_ktd_header` FOREIGN KEY (`komplain_tindakan_header_id`) REFERENCES `komplain_tindakan_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `komplain_tindakan_header`
--
ALTER TABLE `komplain_tindakan_header`
  ADD CONSTRAINT `fk_kth_komplain` FOREIGN KEY (`komplain_id`) REFERENCES `komplain_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `manager_detail`
--
ALTER TABLE `manager_detail`
  ADD CONSTRAINT `fk_md_mh` FOREIGN KEY (`manager_header_id`) REFERENCES `manager_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `manager_header`
--
ALTER TABLE `manager_header`
  ADD CONSTRAINT `fk_mh_do` FOREIGN KEY (`do_header_id`) REFERENCES `do_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `produksi_detail`
--
ALTER TABLE `produksi_detail`
  ADD CONSTRAINT `fk_prod_dod` FOREIGN KEY (`do_detail_id`) REFERENCES `do_detail` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_prod_header` FOREIGN KEY (`produksi_header_id`) REFERENCES `produksi_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `produksi_header`
--
ALTER TABLE `produksi_header`
  ADD CONSTRAINT `fk_proh_do` FOREIGN KEY (`do_header_id`) REFERENCES `do_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `produksi_retur_detail`
--
ALTER TABLE `produksi_retur_detail`
  ADD CONSTRAINT `fk_prd_header` FOREIGN KEY (`produksi_retur_header_id`) REFERENCES `produksi_retur_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `produksi_retur_header`
--
ALTER TABLE `produksi_retur_header`
  ADD CONSTRAINT `fk_prh_komplain` FOREIGN KEY (`komplain_id`) REFERENCES `komplain_header` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_prh_retur` FOREIGN KEY (`retur_id`) REFERENCES `retur_header` (`id`);

--
-- Constraints for table `produksi_retur_shift`
--
ALTER TABLE `produksi_retur_shift`
  ADD CONSTRAINT `fk_prshift_header` FOREIGN KEY (`produksi_retur_header_id`) REFERENCES `produksi_retur_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `qc_detail`
--
ALTER TABLE `qc_detail`
  ADD CONSTRAINT `fk_qcd_prod` FOREIGN KEY (`produksi_detail_id`) REFERENCES `produksi_detail` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_qcd_qch` FOREIGN KEY (`qc_header_id`) REFERENCES `qc_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `qc_header`
--
ALTER TABLE `qc_header`
  ADD CONSTRAINT `fk_qch_pro` FOREIGN KEY (`produksi_header_id`) REFERENCES `produksi_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `request_edit_detail`
--
ALTER TABLE `request_edit_detail`
  ADD CONSTRAINT `fk_red_header` FOREIGN KEY (`request_edit_header_id`) REFERENCES `request_edit_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `request_edit_header`
--
ALTER TABLE `request_edit_header`
  ADD CONSTRAINT `fk_reh_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `retur_detail`
--
ALTER TABLE `retur_detail`
  ADD CONSTRAINT `fk_rd_header` FOREIGN KEY (`retur_header_id`) REFERENCES `retur_header` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rd_komdetail` FOREIGN KEY (`komplain_detail_id`) REFERENCES `komplain_detail` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `retur_header`
--
ALTER TABLE `retur_header`
  ADD CONSTRAINT `fk_rh_komplain` FOREIGN KEY (`komplain_id`) REFERENCES `komplain_header` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `retur_tindakan_detail`
--
ALTER TABLE `retur_tindakan_detail`
  ADD CONSTRAINT `fk_rtd_header` FOREIGN KEY (`retur_tindakan_header_id`) REFERENCES `retur_tindakan_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `retur_tindakan_header`
--
ALTER TABLE `retur_tindakan_header`
  ADD CONSTRAINT `fk_rth_retur` FOREIGN KEY (`retur_id`) REFERENCES `retur_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_menus`
--
ALTER TABLE `role_menus`
  ADD CONSTRAINT `fk_rolemenus_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tracking_detail`
--
ALTER TABLE `tracking_detail`
  ADD CONSTRAINT `fk_td_th` FOREIGN KEY (`tracking_header_id`) REFERENCES `tracking_header` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tracking_header`
--
ALTER TABLE `tracking_header`
  ADD CONSTRAINT `fk_th_do` FOREIGN KEY (`do_header_id`) REFERENCES `do_header` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
