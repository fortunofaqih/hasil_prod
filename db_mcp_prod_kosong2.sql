-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 22, 2026 at 04:09 AM
-- Server version: 8.4.8
-- PHP Version: 8.5.1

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
  `id` int UNSIGNED NOT NULL,
  `request_edit_header_id` int UNSIGNED DEFAULT NULL,
  `target_table` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_id` int UNSIGNED NOT NULL,
  `opened_by` int UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `app_user_sessions`
--

CREATE TABLE `app_user_sessions` (
  `user_id` int UNSIGNED NOT NULL,
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `last_login_at` datetime NOT NULL,
  `last_activity_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_user_sessions`
--

INSERT INTO `app_user_sessions` (`user_id`, `token_hash`, `last_login_at`, `last_activity_at`) VALUES
(1, 'acc264f086171bd462c1c59ab6cf443b7cfbd6dfd6f5eb0cc75cd3c97aaadabf', '2026-12-22 11:01:04', '2026-12-22 11:01:04');

-- --------------------------------------------------------

--
-- Table structure for table `do_detail`
--

CREATE TABLE `do_detail` (
  `id` int UNSIGNED NOT NULL,
  `do_header_id` int UNSIGNED NOT NULL,
  `ukuran` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `do_header`
--

CREATE TABLE `do_header` (
  `id` int UNSIGNED NOT NULL,
  `no_do` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_spk` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tgl_order` date DEFAULT NULL,
  `tgl_ambil` date NOT NULL,
  `customer` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ukuran` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori_kirim` enum('Kirim','Las') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Kirim',
  `file_do` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ppic',
  `returned_to` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan_koreksi` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gudang_detail`
--

CREATE TABLE `gudang_detail` (
  `id` int UNSIGNED NOT NULL,
  `gudang_header_id` int UNSIGNED NOT NULL,
  `qc_detail_id` int UNSIGNED DEFAULT NULL,
  `jumlah_siap` decimal(14,2) NOT NULL DEFAULT '0.00',
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gudang_header`
--

CREATE TABLE `gudang_header` (
  `id` int UNSIGNED NOT NULL,
  `qc_header_id` int UNSIGNED NOT NULL,
  `no_spk` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tgl_verifikasi` date NOT NULL,
  `jumlah_siap` decimal(14,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manager',
  `released_at` datetime DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gudang_retur_detail`
--

CREATE TABLE `gudang_retur_detail` (
  `id` int UNSIGNED NOT NULL,
  `gudang_retur_header_id` int UNSIGNED NOT NULL,
  `ukuran` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `berat_kg` decimal(12,2) NOT NULL DEFAULT '0.00',
  `bruto` decimal(12,2) DEFAULT NULL,
  `bobin` decimal(12,2) DEFAULT NULL,
  `netto` decimal(12,2) DEFAULT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `retur_detail_id` int UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gudang_retur_header`
--

CREATE TABLE `gudang_retur_header` (
  `id` int UNSIGNED NOT NULL,
  `retur_id` int UNSIGNED NOT NULL,
  `tgl_terima` date NOT NULL,
  `status_penerimaan` enum('menunggu','diterima','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `alasan_penolakan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('open','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `komplain_detail`
--

CREATE TABLE `komplain_detail` (
  `id` int UNSIGNED NOT NULL,
  `komplain_header_id` int UNSIGNED NOT NULL,
  `ukuran` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `jumlah_kg` decimal(14,2) NOT NULL DEFAULT '0.00',
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `komplain_header`
--

CREATE TABLE `komplain_header` (
  `id` int UNSIGNED NOT NULL,
  `no_komplain` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_sj` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tgl_komplain` date NOT NULL,
  `kategori` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_kirim` date DEFAULT NULL,
  `no_mcp` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis` enum('komplain_saja','retur') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'komplain_saja',
  `status` enum('open','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `bukti_keluhan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bukti_selesai` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keterangan_selesai` text COLLATE utf8mb4_unicode_ci,
  `closed_at` datetime DEFAULT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `ket_lainnya` text COLLATE utf8mb4_unicode_ci,
  `ket_lainnya_by` int UNSIGNED DEFAULT NULL,
  `ket_lainnya_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `komplain_tindakan_detail`
--

CREATE TABLE `komplain_tindakan_detail` (
  `id` int UNSIGNED NOT NULL,
  `komplain_tindakan_header_id` int UNSIGNED NOT NULL,
  `tindakan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `komplain_tindakan_header`
--

CREATE TABLE `komplain_tindakan_header` (
  `id` int UNSIGNED NOT NULL,
  `komplain_id` int UNSIGNED NOT NULL,
  `tgl_tindakan` date NOT NULL,
  `detail_produksi_json` longtext COLLATE utf8mb4_unicode_ci,
  `status` enum('open','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `manager_detail`
--

CREATE TABLE `manager_detail` (
  `id` int UNSIGNED NOT NULL,
  `manager_header_id` int UNSIGNED NOT NULL,
  `stage` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `manager_header`
--

CREATE TABLE `manager_header` (
  `id` int UNSIGNED NOT NULL,
  `do_header_id` int UNSIGNED NOT NULL,
  `no_spk` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tgl_verifikasi` date NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `released_at` datetime DEFAULT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menus`
--

CREATE TABLE `menus` (
  `id` int UNSIGNED NOT NULL,
  `menu_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `route` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `urut` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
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
(18, 'rekap_retur', 'Rekap Retur', 'rekap_retur.php', 'bi-file-earmark-spreadsheet', 13, 1, NULL, NULL, '2026-12-02 18:01:10', NULL),
(19, 'ng_produksi', 'Input Laporan NG', 'ng_produksi.php', 'bi-file-earmark-plus', 30, 1, NULL, NULL, '2026-12-11 11:25:10', '2026-12-11 12:51:58'),
(20, 'ng_qc', 'Pemeriksaan QC NG', 'ng_qc.php', 'bi-check-circle', 33, 1, NULL, NULL, '2026-12-11 11:25:10', '2026-12-11 12:51:58'),
(21, 'ng_laporan', 'Laporan Non Good', 'ng_laporan.php', 'bi-bar-chart', 37, 1, NULL, NULL, '2026-12-11 11:25:10', '2026-12-11 12:51:58'),
(22, 'ng_revisi', 'Pelaksanaan Revisi/Sortir', 'ng_revisi.php', 'bi-tools', 31, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(23, 'ng_admin', 'Keputusan Admin NG', 'ng_admin.php', 'bi-clipboard-check', 32, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(24, 'ng_monitoring', 'Monitoring NG', 'ng_monitoring.php', 'bi-search', 34, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(25, 'ng_korektif', 'Tindakan Korektif', 'ng_korektif.php', 'bi-pencil-square', 35, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(26, 'ng_verifikasi', 'Verifikasi Efektivitas', 'ng_verifikasi.php', 'bi-check2-square', 36, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(28, 'order_ulang', 'Input Order Ulang', 'order_ulang.php', 'bi-arrow-repeat', 3, 1, NULL, NULL, '2026-12-17 10:05:53', '2026-12-17 10:05:53');

-- --------------------------------------------------------

--
-- Table structure for table `ng_bon_afal`
--

CREATE TABLE `ng_bon_afal` (
  `id` bigint UNSIGNED NOT NULL,
  `no_bon` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `laporan_id` bigint UNSIGNED NOT NULL,
  `detail_id` bigint UNSIGNED NOT NULL,
  `revisi_id` bigint UNSIGNED DEFAULT NULL,
  `berat` decimal(16,2) NOT NULL,
  `jenis` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `petugas` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ng_detail`
--

CREATE TABLE `ng_detail` (
  `id` bigint UNSIGNED NOT NULL,
  `laporan_id` bigint UNSIGNED NOT NULL,
  `no_item` int UNSIGNED NOT NULL,
  `netto` decimal(16,2) NOT NULL,
  `bagus` decimal(16,2) NOT NULL DEFAULT '0.00',
  `afal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `sisa` decimal(16,2) NOT NULL,
  `selisih` decimal(16,2) NOT NULL DEFAULT '0.00',
  `status_qc` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `persen_ng` decimal(16,2) DEFAULT NULL,
  `kondisi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `bruto` decimal(16,2) NOT NULL DEFAULT '0.00',
  `bobin` decimal(16,2) NOT NULL DEFAULT '0.00',
  `isi_bal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `jumlah_ng` decimal(16,2) NOT NULL DEFAULT '0.00',
  `berat_ng` decimal(16,2) NOT NULL DEFAULT '0.00',
  `tgl_produksi` date DEFAULT NULL,
  `shift` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mesin` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `op` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mt` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `kr` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `kabag` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `no_bal` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `hasil_bal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `hasil_lembar` decimal(16,2) NOT NULL DEFAULT '0.00',
  `hasil_kg` decimal(16,2) NOT NULL DEFAULT '0.00',
  `berat_bahan` decimal(16,2) NOT NULL DEFAULT '0.00',
  `kode_produksi` int UNSIGNED DEFAULT NULL,
  `masalah_ng` text COLLATE utf8mb4_unicode_ci,
  `satuan_isi` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ng_laporan`
--

CREATE TABLE `ng_laporan` (
  `id` bigint UNSIGNED NOT NULL,
  `no_laporan` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `request_key` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal` date NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `jumlah` decimal(16,2) NOT NULL,
  `diterima` decimal(16,2) NOT NULL DEFAULT '0.00',
  `afal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `status` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `putaran` int UNSIGNED NOT NULL DEFAULT '0',
  `version` int UNSIGNED NOT NULL DEFAULT '0',
  `created_by` int UNSIGNED NOT NULL,
  `jenis` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `bagian` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `pelapor` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `customer` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `ukuran` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `shift` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `mesin` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `kr` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `no_mcp` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `kode_rol` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `masalah` text COLLATE utf8mb4_unicode_ci,
  `standar` text COLLATE utf8mb4_unicode_ci,
  `aktual` text COLLATE utf8mb4_unicode_ci,
  `ditemukan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `diketahui` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `koreksi` text COLLATE utf8mb4_unicode_ci,
  `pic_koreksi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `tgl_koreksi` date DEFAULT NULL,
  `penyebab` text COLLATE utf8mb4_unicode_ci,
  `korektif` text COLLATE utf8mb4_unicode_ci,
  `pic_korektif` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `target` date DEFAULT NULL,
  `tgl_selesai` date DEFAULT NULL,
  `keputusan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `rincian` text COLLATE utf8mb4_unicode_ci,
  `no_ptpp` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `tgl_verifikasi` date DEFAULT NULL,
  `verifikator` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `efektivitas` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `bukti` text COLLATE utf8mb4_unicode_ci,
  `status_korektif` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `tgl_tutup` date DEFAULT NULL,
  `disetujui` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sumber` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `asal` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `tebal` decimal(12,3) DEFAULT NULL,
  `lebar` decimal(12,3) DEFAULT NULL,
  `panjang` decimal(12,3) DEFAULT NULL,
  `satuan_panjang` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ng_revisi`
--

CREATE TABLE `ng_revisi` (
  `id` bigint UNSIGNED NOT NULL,
  `detail_id` bigint UNSIGNED NOT NULL,
  `putaran` int UNSIGNED NOT NULL,
  `pelaksanaan` int UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `status_qc` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_admin` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `tgl_admin` datetime DEFAULT NULL,
  `selisih_prod` decimal(16,2) NOT NULL DEFAULT '0.00',
  `selisih_qc` decimal(16,2) NOT NULL DEFAULT '0.00',
  `qc_petugas` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qc_at` datetime DEFAULT NULL,
  `petugas` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `jenis` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `awal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `bagus` decimal(16,2) NOT NULL DEFAULT '0.00',
  `afal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `sisa` decimal(16,2) NOT NULL DEFAULT '0.00',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `petugas_admin` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `pcs_bagus` decimal(16,2) NOT NULL DEFAULT '0.00',
  `pcs_afal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `pcs_sisa` decimal(16,2) NOT NULL DEFAULT '0.00',
  `qc_ok` decimal(16,2) NOT NULL DEFAULT '0.00',
  `qc_ng` decimal(16,2) NOT NULL DEFAULT '0.00',
  `bagus_bal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `bagus_isi` decimal(16,2) NOT NULL DEFAULT '0.00',
  `sisa_bal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `sisa_isi` decimal(16,2) NOT NULL DEFAULT '0.00',
  `satuan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `qc_ok_bal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `qc_ok_isi` decimal(16,2) NOT NULL DEFAULT '0.00',
  `qc_ng_bal` decimal(16,2) NOT NULL DEFAULT '0.00',
  `qc_ng_isi` decimal(16,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ng_riwayat`
--

CREATE TABLE `ng_riwayat` (
  `id` bigint UNSIGNED NOT NULL,
  `laporan_id` bigint UNSIGNED NOT NULL,
  `putaran` int UNSIGNED NOT NULL,
  `tahap` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tindakan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hasil_qc` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `petugas` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `keterangan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ng_sequence`
--

CREATE TABLE `ng_sequence` (
  `prefix` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` smallint UNSIGNED NOT NULL,
  `last_no` bigint UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_ulang`
--

CREATE TABLE `order_ulang` (
  `id` int NOT NULL,
  `tanggal_order` date NOT NULL,
  `customer` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `item_ukuran` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `alasan` text COLLATE utf8mb4_general_ci NOT NULL,
  `no_mcp_so` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `no_spk_sop` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `hasil_roll` decimal(10,2) NOT NULL DEFAULT '0.00',
  `hasil_potong` decimal(10,2) NOT NULL DEFAULT '0.00',
  `afalan` decimal(10,2) NOT NULL DEFAULT '0.00',
  `afalan_bahan` decimal(10,2) NOT NULL DEFAULT '0.00',
  `selisih` decimal(10,2) NOT NULL DEFAULT '0.00',
  `remarks` text COLLATE utf8mb4_general_ci,
  `user_created` int UNSIGNED NOT NULL,
  `user_modified` int UNSIGNED NOT NULL,
  `date_created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_modified` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `produksi_detail`
--

CREATE TABLE `produksi_detail` (
  `id` int UNSIGNED NOT NULL,
  `produksi_header_id` int UNSIGNED NOT NULL,
  `do_detail_id` int UNSIGNED DEFAULT NULL,
  `ukuran` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `produksi_header`
--

CREATE TABLE `produksi_header` (
  `id` int UNSIGNED NOT NULL,
  `do_header_id` int UNSIGNED NOT NULL,
  `no_spk` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_proses` enum('roll','potong') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'roll',
  `tgl_rencana_roll` date DEFAULT NULL,
  `tgl_realisasi_roll` date DEFAULT NULL,
  `tgl_rencana_potong` date DEFAULT NULL,
  `tgl_realisasi_potong` date DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'qc',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `produksi_retur_detail`
--

CREATE TABLE `produksi_retur_detail` (
  `id` int UNSIGNED NOT NULL,
  `produksi_retur_header_id` int UNSIGNED NOT NULL,
  `ukuran` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tindakan` text COLLATE utf8mb4_unicode_ci,
  `penyebab_retur` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `produksi_retur_header`
--

CREATE TABLE `produksi_retur_header` (
  `id` int UNSIGNED NOT NULL,
  `retur_id` int UNSIGNED DEFAULT NULL,
  `tgl_produksi` date DEFAULT NULL,
  `shift` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_mesin` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_operator` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_mandor` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_kabag` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_qc` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bruto` decimal(12,2) DEFAULT NULL,
  `bobin` decimal(12,2) DEFAULT NULL,
  `netto` decimal(12,2) DEFAULT NULL,
  `komplain_id` int UNSIGNED DEFAULT NULL,
  `tgl_tindakan` date NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `jenis_selesai` enum('revisi','afal','masuk stok','other') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_selesai_lain` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tindakan_perbaikan` text COLLATE utf8mb4_unicode_ci,
  `bon_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bon_at` datetime DEFAULT NULL,
  `keputusan` enum('selesai','reject') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('open','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `produksi_retur_shift`
--

CREATE TABLE `produksi_retur_shift` (
  `id` int UNSIGNED NOT NULL,
  `produksi_retur_header_id` int UNSIGNED NOT NULL,
  `urut` int UNSIGNED NOT NULL,
  `tgl_produksi` date NOT NULL,
  `shift` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_mesin` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_operator` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_mandor` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_kabag` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_qc` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bruto` decimal(12,2) NOT NULL,
  `bobin` decimal(12,2) NOT NULL,
  `netto` decimal(12,2) NOT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `qc_detail`
--

CREATE TABLE `qc_detail` (
  `id` int UNSIGNED NOT NULL,
  `qc_header_id` int UNSIGNED NOT NULL,
  `produksi_detail_id` int UNSIGNED DEFAULT NULL,
  `jumlah_lolos` decimal(14,2) NOT NULL DEFAULT '0.00',
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `qc_header`
--

CREATE TABLE `qc_header` (
  `id` int UNSIGNED NOT NULL,
  `produksi_header_id` int UNSIGNED NOT NULL,
  `no_spk` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tgl_verifikasi` date NOT NULL,
  `jumlah_lolos` decimal(14,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gudang',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `request_edit_detail`
--

CREATE TABLE `request_edit_detail` (
  `id` int UNSIGNED NOT NULL,
  `request_edit_header_id` int UNSIGNED NOT NULL,
  `alasan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `request_edit_header`
--

CREATE TABLE `request_edit_header` (
  `id` int UNSIGNED NOT NULL,
  `requester_id` int UNSIGNED NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `portal` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_table` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_id` int UNSIGNED NOT NULL,
  `status` enum('pending','approved','rejected','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `retur_detail`
--

CREATE TABLE `retur_detail` (
  `id` int UNSIGNED NOT NULL,
  `retur_header_id` int UNSIGNED NOT NULL,
  `komplain_detail_id` int UNSIGNED DEFAULT NULL,
  `ukuran` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `jumlah_kg` decimal(14,2) NOT NULL DEFAULT '0.00',
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `bruto` decimal(12,2) DEFAULT NULL,
  `bobin` decimal(12,2) DEFAULT NULL,
  `netto` decimal(12,2) DEFAULT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `retur_header`
--

CREATE TABLE `retur_header` (
  `id` int UNSIGNED NOT NULL,
  `no_retur` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_sj` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nopol` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_sopir` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tgl_kembali` date NOT NULL,
  `jam_masuk_mobil` time DEFAULT NULL,
  `alasan` enum('belum terverifikasi','gagal kirim - customer tutup','gagal kirim - sisa sales kelilingan','keluhan mutu','titipan','lainnya') COLLATE utf8mb4_unicode_ci NOT NULL,
  `alasan_lain` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('open','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `marketing_confirm` enum('yes','no') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `marketing_confirm_by` int UNSIGNED DEFAULT NULL,
  `marketing_confirm_at` datetime DEFAULT NULL,
  `komplain_id` int UNSIGNED DEFAULT NULL,
  `asal_usul` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan_gudang` text COLLATE utf8mb4_unicode_ci,
  `keterangan_produksi` text COLLATE utf8mb4_unicode_ci,
  `produksi_selesai_by` int UNSIGNED DEFAULT NULL,
  `produksi_selesai_at` datetime DEFAULT NULL,
  `diteruskan_produksi_by` int UNSIGNED DEFAULT NULL,
  `diteruskan_produksi_at` datetime DEFAULT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `ket_lainnya` text COLLATE utf8mb4_unicode_ci,
  `ket_lainnya_by` int UNSIGNED DEFAULT NULL,
  `ket_lainnya_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `retur_tindakan_detail`
--

CREATE TABLE `retur_tindakan_detail` (
  `id` int UNSIGNED NOT NULL,
  `retur_tindakan_header_id` int UNSIGNED NOT NULL,
  `tindakan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `retur_tindakan_header`
--

CREATE TABLE `retur_tindakan_header` (
  `id` int UNSIGNED NOT NULL,
  `retur_id` int UNSIGNED NOT NULL,
  `tgl_tindakan` date NOT NULL,
  `status` enum('open','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `role_menus`
--

CREATE TABLE `role_menus` (
  `id` int UNSIGNED NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `menu_id` int UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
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
(55, 'admin', 18, 0, NULL, NULL, '2026-12-02 18:01:10', '2026-12-03 15:13:26'),
(57, 'manager', 21, 1, NULL, NULL, '2026-12-11 11:25:10', NULL),
(58, 'produksi', 19, 0, NULL, NULL, '2026-12-11 11:25:10', '2026-12-11 12:51:58'),
(59, 'qc', 20, 0, NULL, NULL, '2026-12-11 11:25:10', '2026-12-11 12:51:58'),
(60, 'ng_produksi', 19, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(61, 'ng_produksi', 22, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(62, 'ng_admin', 23, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(63, 'ng_qc', 20, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(64, 'ng_produksi', 24, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(65, 'ng_admin', 24, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(66, 'ng_qc', 24, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(67, 'ng_admin', 25, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(68, 'ng_qc', 26, 1, NULL, NULL, '2026-12-11 12:51:58', NULL),
(70, 'marketing', 28, 1, NULL, NULL, '2026-12-17 10:05:57', '2026-12-17 10:05:57'),
(71, 'admin', 28, 1, NULL, NULL, '2026-12-17 10:05:57', '2026-12-17 10:05:57');

-- --------------------------------------------------------

--
-- Table structure for table `tracking_detail`
--

CREATE TABLE `tracking_detail` (
  `id` int UNSIGNED NOT NULL,
  `tracking_header_id` int UNSIGNED NOT NULL,
  `stage` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_sebelum` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_sesudah` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tracking_header`
--

CREATE TABLE `tracking_header` (
  `id` int UNSIGNED NOT NULL,
  `do_header_id` int UNSIGNED NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','marketing','ppic','SPV','gudang','manager','satpam','QA','qc','produksi','ng_produksi','ng_admin','ng_qc') COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int UNSIGNED DEFAULT NULL,
  `modified_by` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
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
(9, 'fortuno', '$2y$10$Acj3ZZnFL72zXD/8pSFXheClk2qrEDQC2Ww7QKwg4kc9TiIWWqdam', 'Fortuno', 'marketing', 'fortuntun@gmail.com', 1, 1, 9, '2026-12-04 08:47:53', '2026-12-04 08:52:34'),
(10, 'tes@produksi', '$2y$10$MbLarC3kDpOxU9cmpgPHUeuCnATLOZjD4fDomMAxSHgvd21xa2hpy', 'tes', 'ng_produksi', 'tes@gmail.com', 1, 1, 1, '2026-12-11 13:00:01', '2026-12-11 13:00:01'),
(11, 'tes@admin', '$2y$10$xz2igk2znI627YLY9h90WOFyBZbyr3Vq64nYfxODzR4y73gB0qjGG', 'tes', 'ng_admin', 'tes@gmail.com', 1, 1, 1, '2026-12-11 13:18:52', '2026-12-11 13:18:52'),
(12, 'tes@qc', '$2y$10$lmfdoo.9IwUK4fkIYSgH8e9op7sOIJXA9nLT0WK0PtJgRWflpUajG', 'tes', 'ng_qc', 'tes@gmail.com', 1, 1, 1, '2026-12-11 13:20:07', '2026-12-11 13:20:07');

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
-- Indexes for table `app_user_sessions`
--
ALTER TABLE `app_user_sessions`
  ADD PRIMARY KEY (`user_id`);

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
-- Indexes for table `ng_bon_afal`
--
ALTER TABLE `ng_bon_afal`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_bon` (`no_bon`),
  ADD KEY `laporan_id` (`laporan_id`),
  ADD KEY `detail_id` (`detail_id`),
  ADD KEY `revisi_id` (`revisi_id`);

--
-- Indexes for table `ng_detail`
--
ALTER TABLE `ng_detail`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `laporan_id` (`laporan_id`,`no_item`);

--
-- Indexes for table `ng_laporan`
--
ALTER TABLE `ng_laporan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_laporan` (`no_laporan`),
  ADD UNIQUE KEY `request_key` (`request_key`),
  ADD KEY `idx_ng_tanggal` (`tanggal`),
  ADD KEY `idx_ng_status` (`status`);

--
-- Indexes for table `ng_revisi`
--
ALTER TABLE `ng_revisi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `detail_id` (`detail_id`,`putaran`,`pelaksanaan`);

--
-- Indexes for table `ng_riwayat`
--
ALTER TABLE `ng_riwayat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `laporan_id` (`laporan_id`);

--
-- Indexes for table `ng_sequence`
--
ALTER TABLE `ng_sequence`
  ADD PRIMARY KEY (`prefix`,`tahun`);

--
-- Indexes for table `order_ulang`
--
ALTER TABLE `order_ulang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tanggal` (`tanggal_order`),
  ADD KEY `idx_customer` (`customer`),
  ADD KEY `idx_no_mcp_so` (`no_mcp_so`),
  ADD KEY `idx_no_spk_sop` (`no_spk_sop`),
  ADD KEY `user_created` (`user_created`),
  ADD KEY `user_modified` (`user_modified`);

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
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `do_detail`
--
ALTER TABLE `do_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `do_header`
--
ALTER TABLE `do_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gudang_detail`
--
ALTER TABLE `gudang_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gudang_header`
--
ALTER TABLE `gudang_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gudang_retur_detail`
--
ALTER TABLE `gudang_retur_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gudang_retur_header`
--
ALTER TABLE `gudang_retur_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `komplain_detail`
--
ALTER TABLE `komplain_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `komplain_header`
--
ALTER TABLE `komplain_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `komplain_tindakan_detail`
--
ALTER TABLE `komplain_tindakan_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `komplain_tindakan_header`
--
ALTER TABLE `komplain_tindakan_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `manager_detail`
--
ALTER TABLE `manager_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `manager_header`
--
ALTER TABLE `manager_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `menus`
--
ALTER TABLE `menus`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `ng_bon_afal`
--
ALTER TABLE `ng_bon_afal`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ng_detail`
--
ALTER TABLE `ng_detail`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ng_laporan`
--
ALTER TABLE `ng_laporan`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ng_revisi`
--
ALTER TABLE `ng_revisi`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ng_riwayat`
--
ALTER TABLE `ng_riwayat`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_ulang`
--
ALTER TABLE `order_ulang`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `produksi_detail`
--
ALTER TABLE `produksi_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `produksi_header`
--
ALTER TABLE `produksi_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `produksi_retur_detail`
--
ALTER TABLE `produksi_retur_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `produksi_retur_header`
--
ALTER TABLE `produksi_retur_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `produksi_retur_shift`
--
ALTER TABLE `produksi_retur_shift`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `qc_detail`
--
ALTER TABLE `qc_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `qc_header`
--
ALTER TABLE `qc_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `request_edit_detail`
--
ALTER TABLE `request_edit_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `request_edit_header`
--
ALTER TABLE `request_edit_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `retur_detail`
--
ALTER TABLE `retur_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `retur_header`
--
ALTER TABLE `retur_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `retur_tindakan_detail`
--
ALTER TABLE `retur_tindakan_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `retur_tindakan_header`
--
ALTER TABLE `retur_tindakan_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `role_menus`
--
ALTER TABLE `role_menus`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `tracking_detail`
--
ALTER TABLE `tracking_detail`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tracking_header`
--
ALTER TABLE `tracking_header`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `akses_edit`
--
ALTER TABLE `akses_edit`
  ADD CONSTRAINT `fk_ae_request` FOREIGN KEY (`request_edit_header_id`) REFERENCES `request_edit_header` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `app_user_sessions`
--
ALTER TABLE `app_user_sessions`
  ADD CONSTRAINT `fk_app_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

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
-- Constraints for table `ng_bon_afal`
--
ALTER TABLE `ng_bon_afal`
  ADD CONSTRAINT `ng_bon_afal_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `ng_laporan` (`id`),
  ADD CONSTRAINT `ng_bon_afal_ibfk_2` FOREIGN KEY (`detail_id`) REFERENCES `ng_detail` (`id`),
  ADD CONSTRAINT `ng_bon_afal_ibfk_3` FOREIGN KEY (`revisi_id`) REFERENCES `ng_revisi` (`id`);

--
-- Constraints for table `ng_detail`
--
ALTER TABLE `ng_detail`
  ADD CONSTRAINT `ng_detail_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `ng_laporan` (`id`);

--
-- Constraints for table `ng_revisi`
--
ALTER TABLE `ng_revisi`
  ADD CONSTRAINT `ng_revisi_ibfk_1` FOREIGN KEY (`detail_id`) REFERENCES `ng_detail` (`id`);

--
-- Constraints for table `ng_riwayat`
--
ALTER TABLE `ng_riwayat`
  ADD CONSTRAINT `ng_riwayat_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `ng_laporan` (`id`);

--
-- Constraints for table `order_ulang`
--
ALTER TABLE `order_ulang`
  ADD CONSTRAINT `order_ulang_ibfk_1` FOREIGN KEY (`user_created`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `order_ulang_ibfk_2` FOREIGN KEY (`user_modified`) REFERENCES `users` (`id`);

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
