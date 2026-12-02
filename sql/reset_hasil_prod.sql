-- ============================================================
-- PT. MCP - Sistem Pemantauan Ambil Hasil Produksi
-- FILE DEPLOYMENT : db_mcp_prod.sql
--
-- Database       : db_mcp_prod
-- Berisi         : struktur 15 tabel + 6 user default + 7 menu + hak akses
-- TIDAK berisi   : data DO/SPK demo (semua tabel transaksi kosong)
--
-- Cara import di server:
--   mysql -u root -p < db_mcp_prod.sql
--   lalu ubah DB_HOST / DB_USER / DB_PASS / DB_NAME di config/koneksi.php
--   DB_NAME = 'db_mcp_prod'
--
-- AKUN DEFAULT (hash password sudah tersimpan di tabel users):
--   admin     / admin123      -> Administrator
--   marketing / marketing123  -> Marketing (User A)
--   ppic      / ppic123       -> PPIC / produksi
--   qc        / qc123         -> Quality Control
--   gudang    / gudang123     -> Gudang
--   manager   / manager123    -> Manager
--
-- Segera ganti password masing-masing lewat tombol Ganti Password.
-- ============================================================
-- PT. MCP - Sistem Pemantauan Ambil Hasil Produksi
|-- Database       : db_mcp_prod
-- Setiap tabel memiliki kolom audit:
--   created_by, modified_by, created_at, modified_at
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_mcp_prod`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_mcp_prod`;

-- Drop seluruh tabel lalu rebuild clean (hanya users, menus, role_menus yang tetap).
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS role_menus;
DROP TABLE IF EXISTS menus;
DROP TABLE IF EXISTS do_header;
DROP TABLE IF EXISTS do_detail;
DROP TABLE IF EXISTS produksi_header;
DROP TABLE IF EXISTS produksi_detail;
DROP TABLE IF EXISTS qc_header;
DROP TABLE IF EXISTS qc_detail;
DROP TABLE IF EXISTS gudang_header;
DROP TABLE IF EXISTS gudang_detail;
DROP TABLE IF EXISTS manager_header;
DROP TABLE IF EXISTS manager_detail;
DROP TABLE IF EXISTS tracking_header;
DROP TABLE IF EXISTS tracking_detail;
DROP TABLE IF EXISTS komplain_header;
DROP TABLE IF EXISTS komplain_detail;
DROP TABLE IF EXISTS retur_header;
DROP TABLE IF EXISTS retur_detail;
DROP TABLE IF EXISTS gudang_retur_header;
DROP TABLE IF EXISTS gudang_retur_detail;
DROP TABLE IF EXISTS produksi_retur_header;
DROP TABLE IF EXISTS produksi_retur_detail;
DROP TABLE IF EXISTS komplain_tindakan_header;
DROP TABLE IF EXISTS komplain_tindakan_detail;
DROP TABLE IF EXISTS retur_tindakan_header;
DROP TABLE IF EXISTS retur_tindakan_detail;
DROP TABLE IF EXISTS request_edit_header;
DROP TABLE IF EXISTS request_edit_detail;
DROP TABLE IF EXISTS akses_edit;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50) NOT NULL UNIQUE,
  password      VARCHAR(255) NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  role          ENUM('admin','marketing','ppic','qc','gudang','manager') NOT NULL,
  email         VARCHAR(100) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. MENUS & ROLE_MENUS
-- ------------------------------------------------------------
CREATE TABLE menus (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  menu_key      VARCHAR(50) NOT NULL UNIQUE,
  nama          VARCHAR(100) NOT NULL,
  route         VARCHAR(150) NOT NULL,
  icon          VARCHAR(50) NULL,
  urut          INT NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_menus (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role          VARCHAR(20) NOT NULL,
  menu_id       INT UNSIGNED NOT NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_role_menu (role, menu_id),
  CONSTRAINT fk_rolemenus_menu FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. DO (DELIVERY ORDER) - HEADER & DETAIL  [Input Marketing]
-- ------------------------------------------------------------
CREATE TABLE do_header (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  no_do           VARCHAR(50) NOT NULL UNIQUE,
  no_spk          VARCHAR(50) NOT NULL,
  tgl_order       DATE NULL,
  tgl_ambil       DATE NOT NULL,
  customer        VARCHAR(150) NOT NULL,
  category        VARCHAR(100) NOT NULL,
  ukuran          VARCHAR(50) NULL,
  jumlah          DECIMAL(14,2) NOT NULL,
  satuan          VARCHAR(20) NOT NULL,
  kategori_kirim  ENUM('Kirim','Las') NOT NULL DEFAULT 'Kirim',
  file_do         VARCHAR(255) NULL,
  status          VARCHAR(20) NOT NULL DEFAULT 'ppic',
  returned_to     VARCHAR(20) NULL,
  catatan_koreksi TEXT NULL,
  created_by      INT UNSIGNED NULL,
  modified_by     INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at     DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_doh_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE do_detail (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  do_header_id  INT UNSIGNED NOT NULL,
  ukuran        VARCHAR(50) NOT NULL,
  jumlah        DECIMAL(14,2) NOT NULL,
  satuan        VARCHAR(20) NOT NULL,
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_dod_header FOREIGN KEY (do_header_id) REFERENCES do_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. PRODUKSI / PPIC - HEADER & DETAIL
-- ------------------------------------------------------------
CREATE TABLE produksi_header (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  do_header_id        INT UNSIGNED NOT NULL,
  no_spk              VARCHAR(50) NOT NULL,
  jenis_proses        ENUM('roll','potong') NOT NULL DEFAULT 'roll',
  tgl_rencana_roll    DATE NULL,
  tgl_realisasi_roll  DATE NULL,
  tgl_rencana_potong  DATE NULL,
  tgl_realisasi_potong DATE NULL,
  status              VARCHAR(20) NOT NULL DEFAULT 'qc',
  catatan             TEXT NULL,
  created_by          INT UNSIGNED NULL,
  modified_by         INT UNSIGNED NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at         DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_proh_do FOREIGN KEY (do_header_id) REFERENCES do_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE produksi_detail (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  produksi_header_id INT UNSIGNED NOT NULL,
  do_detail_id      INT UNSIGNED NULL,
  ukuran            VARCHAR(50) NOT NULL,
  jumlah            DECIMAL(14,2) NOT NULL,
  satuan            VARCHAR(20) NOT NULL,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_prod_header FOREIGN KEY (produksi_header_id) REFERENCES produksi_header(id) ON DELETE CASCADE,
  CONSTRAINT fk_prod_dod FOREIGN KEY (do_detail_id) REFERENCES do_detail(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. QC - HEADER & DETAIL
-- ------------------------------------------------------------
CREATE TABLE qc_header (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  produksi_header_id  INT UNSIGNED NOT NULL,
  no_spk              VARCHAR(50) NOT NULL,
  tgl_verifikasi      DATE NOT NULL,
  jumlah_lolos        DECIMAL(14,2) NOT NULL DEFAULT 0,
  status              VARCHAR(20) NOT NULL DEFAULT 'gudang',
  catatan             TEXT NULL,
  created_by          INT UNSIGNED NULL,
  modified_by         INT UNSIGNED NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at         DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_qch_pro FOREIGN KEY (produksi_header_id) REFERENCES produksi_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE qc_detail (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  qc_header_id      INT UNSIGNED NOT NULL,
  produksi_detail_id INT UNSIGNED NULL,
  jumlah_lolos      DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_qcd_qch FOREIGN KEY (qc_header_id) REFERENCES qc_header(id) ON DELETE CASCADE,
  CONSTRAINT fk_qcd_prod FOREIGN KEY (produksi_detail_id) REFERENCES produksi_detail(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. GUDANG - HEADER & DETAIL
-- ------------------------------------------------------------
CREATE TABLE gudang_header (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  qc_header_id      INT UNSIGNED NOT NULL,
  no_spk            VARCHAR(50) NOT NULL,
  tgl_verifikasi    DATE NOT NULL,
  jumlah_siap       DECIMAL(14,2) NOT NULL DEFAULT 0,
  status            VARCHAR(20) NOT NULL DEFAULT 'manager',
  released_at       DATETIME NULL,
  catatan           TEXT NULL,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_gh_qc FOREIGN KEY (qc_header_id) REFERENCES qc_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gudang_detail (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gudang_header_id  INT UNSIGNED NOT NULL,
  qc_detail_id      INT UNSIGNED NULL,
  jumlah_siap       DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_gd_gh FOREIGN KEY (gudang_header_id) REFERENCES gudang_header(id) ON DELETE CASCADE,
  CONSTRAINT fk_gd_qcd FOREIGN KEY (qc_detail_id) REFERENCES qc_detail(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. MANAGER - HEADER & DETAIL (verifikasi / pengembalian)
-- ------------------------------------------------------------
CREATE TABLE manager_header (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  do_header_id      INT UNSIGNED NOT NULL,
  no_spk            VARCHAR(50) NOT NULL,
  tgl_verifikasi    DATE NOT NULL,
  status            VARCHAR(20) NOT NULL DEFAULT 'menunggu',
  catatan           TEXT NULL,
  released_at       DATETIME NULL,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_mh_do FOREIGN KEY (do_header_id) REFERENCES do_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE manager_detail (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  manager_header_id INT UNSIGNED NOT NULL,
  stage             VARCHAR(20) NOT NULL,
  status            VARCHAR(20) NOT NULL,
  catatan           TEXT NULL,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_md_mh FOREIGN KEY (manager_header_id) REFERENCES manager_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. TRACKING - HEADER & DETAIL (history seluruh alur)
-- ------------------------------------------------------------
CREATE TABLE tracking_header (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  do_header_id    INT UNSIGNED NOT NULL,
  status          VARCHAR(20) NOT NULL,
  created_by      INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_by     INT UNSIGNED NULL,
  modified_at     DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_th_do FOREIGN KEY (do_header_id) REFERENCES do_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tracking_detail (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tracking_header_id  INT UNSIGNED NOT NULL,
  stage               VARCHAR(20) NOT NULL,
  keterangan          TEXT NULL,
  created_by          INT UNSIGNED NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_by         INT UNSIGNED NULL,
  modified_at         DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_td_th FOREIGN KEY (tracking_header_id) REFERENCES tracking_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA AWAL
-- ============================================================

 (1, 'admin',     '$2y$10$FGebVC9NN9/PVxlpKxhWF.ievJ16Ko4IDKi8fXMxyExyruQMxFqQW', 'Administrator',        'admin',     'admin@mcp.co.id',     1, NOW()),
 (2, 'marketing', '$2y$10$YOwYlgTRv4rt2tteLszZSeFClR.pRNZJ6IjjkTW24s.JY/dJcApk.', 'User A - Marketing',   'marketing', 'marketing@mcp.co.id', 1, NOW()),
 (3, 'ppic',      '$2y$10$dd0vFzG4HMTIcit3uB4vfu2TNuGKxFmxiTMZXbgeoTm1VS/AibPbm', 'Staff PPIC',           'ppic',      'ppic@mcp.co.id',      1, NOW()),
 (4, 'qc',        '$2y$10$kfFebFk27RHF03CmqnLiwOFZ4tnxiJmFlBkXPI/2pU.hPIdMmYd8a', 'Staff QC',             'qc',        'qc@mcp.co.id',        1, NOW()),
 (5, 'gudang',    '$2y$10$tdpY9IdZWD.nYLloVYrwa.iX/DfUF.9EbJyEl7ipnEwkGICVgFN22', 'Admin Gudang',         'gudang',    'gudang@mcp.co.id',    1, NOW()),
 (6, 'manager',   '$2y$10$IV./OKbOplIN5KPPwxm/VebwJCIkr2e59GCyJOGUMIHSjoOWF8YmS', 'Manager',              'manager',   'manager@mcp.co.id',   1, NOW());

 (1, 'dashboard', 'Dashboard',   'dashboard.php', 'bi-house-door', 1, 1, NOW()),
 (2, 'marketing', 'Input DO',    'marketing.php', 'bi-file-earmark-plus', 2, 1, NOW()),
 (3, 'ppic',      'Produksi',    'ppic.php',      'bi-gear', 3, 1, NOW()),
 (4, 'qc',        'Quality Control', 'qc.php',    'bi-check-circle', 4, 1, NOW()),
 (5, 'gudang',    'Ambil Gudang', 'gudang.php',    'bi-box-seam', 5, 1, NOW()),
 (6, 'manager',   'Verifikasi Ambil Barang', 'manager.php',   'bi-clipboard-check', 6, 1, NOW()),
 (7, 'admin',     'Administrasi','admin.php',     'bi-shield-lock', 7, 1, NOW());

SELECT r.role, m.id, 1, NOW()
FROM (SELECT 'admin' AS role UNION ALL SELECT 'marketing' UNION ALL SELECT 'ppic'
      UNION ALL SELECT 'qc' UNION ALL SELECT 'gudang' UNION ALL SELECT 'manager') r
CROSS JOIN menus m
WHERE r.role = 'admin';

SELECT 'marketing', id, 1, NOW() FROM menus WHERE id IN (1,2);
SELECT 'ppic', id, 1, NOW() FROM menus WHERE id IN (1,3);
SELECT 'qc', id, 1, NOW() FROM menus WHERE id IN (1,4);
SELECT 'gudang', id, 1, NOW() FROM menus WHERE id IN (1,5);
SELECT 'manager', id, 1, NOW() FROM menus WHERE id IN (1,6);

-- ============================================================
-- MODUL BARANG KEMBALIAN & KOMPLAIN MUTU (sudah termasuk)
-- ============================================================

-- ============================================================
-- MIGRASI: Modul Barang Kembalian & Komplain Mutu
-- PT. MCP - Hasil Produksi
--
-- Jalankan pada database yang sudah ada.
-- Baris USE di bawah bisa diganti ke db_hasil_prod untuk server.
-- ============================================================

USE `db_mcp_prod`;

-- Role baru: satpam dan produksi (admin produksi)
ALTER TABLE users MODIFY role ENUM('admin','marketing','ppic','qc','gudang','manager','satpam','produksi') NOT NULL;

-- ------------------------------------------------------------
-- 1. KOMPLAIN MARKETING - HEADER & DETAIL
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS komplain_header (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  no_komplain       VARCHAR(50) NOT NULL UNIQUE,
  no_sj             VARCHAR(50) NOT NULL,
  customer          VARCHAR(150) NOT NULL,
  tgl_komplain      DATE NOT NULL,
  kategori          VARCHAR(30) NULL,
  tgl_kirim         DATE NULL,
  no_mcp            VARCHAR(50) NULL,
  jenis             ENUM('komplain_saja','retur') NOT NULL DEFAULT 'komplain_saja',
  status            ENUM('open','closed') NOT NULL DEFAULT 'open',
  bukti_keluhan     VARCHAR(255) NULL,
  bukti_selesai     VARCHAR(255) NULL,
  keterangan_selesai TEXT NULL,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS komplain_detail (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  komplain_header_id INT UNSIGNED NOT NULL,
  ukuran            VARCHAR(50) NOT NULL,
  jumlah            DECIMAL(14,2) NOT NULL,
  jumlah_kg         DECIMAL(14,2) NOT NULL DEFAULT 0,
  satuan            VARCHAR(20) NOT NULL,
  keterangan        TEXT NULL,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_kd_header FOREIGN KEY (komplain_header_id) REFERENCES komplain_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. BARANG KEMBALIAN (SATPAM) - HEADER & DETAIL
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS retur_header (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  no_retur          VARCHAR(50) NOT NULL UNIQUE,
  no_sj             VARCHAR(50) NOT NULL,
  nopol             VARCHAR(30) NOT NULL,
  nama_sopir        VARCHAR(100) NOT NULL,
  customer          VARCHAR(150) NOT NULL,
  tgl_kembali       DATE NOT NULL,
  alasan            ENUM('belum terverifikasi','gagal kirim - customer tutup','gagal kirim - sisa sales kelilingan','keluhan mutu','titipan','lainnya') NOT NULL,
  alasan_lain       VARCHAR(150) NULL,
  status            ENUM('open','closed') NOT NULL DEFAULT 'open',
  marketing_confirm ENUM('yes','no') NULL,
  marketing_confirm_by INT UNSIGNED NULL,
  marketing_confirm_at DATETIME NULL,
  komplain_id       INT UNSIGNED NULL,
  asal_usul         VARCHAR(100) NULL,
  catatan_gudang    TEXT NULL,
  keterangan_produksi TEXT NULL,
  produksi_selesai_by INT UNSIGNED NULL,
  produksi_selesai_at DATETIME NULL,
  diteruskan_produksi_by INT UNSIGNED NULL,
  diteruskan_produksi_at DATETIME NULL,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rh_komplain FOREIGN KEY (komplain_id) REFERENCES komplain_header(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS retur_detail (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  retur_header_id   INT UNSIGNED NOT NULL,
  komplain_detail_id INT UNSIGNED NULL,
  ukuran            VARCHAR(50) NOT NULL,
  jumlah            DECIMAL(14,2) NOT NULL,
  jumlah_kg         DECIMAL(14,2) NOT NULL DEFAULT 0,
  satuan            VARCHAR(20) NOT NULL,
  keterangan        TEXT NULL,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rd_header FOREIGN KEY (retur_header_id) REFERENCES retur_header(id) ON DELETE CASCADE,
  CONSTRAINT fk_rd_komdetail FOREIGN KEY (komplain_detail_id) REFERENCES komplain_detail(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. PENERIMAAN GUDANG - HEADER & DETAIL
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS gudang_retur_header (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  retur_id          INT UNSIGNED NOT NULL,
  tgl_terima        DATE NOT NULL,
  status            ENUM('open','closed') NOT NULL DEFAULT 'open',
  catatan           TEXT NULL,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_grh_retur FOREIGN KEY (retur_id) REFERENCES retur_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gudang_retur_detail (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gudang_retur_header_id INT UNSIGNED NOT NULL,
  ukuran            VARCHAR(50) NOT NULL,
  jumlah            DECIMAL(14,2) NOT NULL,
  satuan            VARCHAR(20) NOT NULL,
  berat_kg          DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_grd_header FOREIGN KEY (gudang_retur_header_id) REFERENCES gudang_retur_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. TINDAKLANJUT ADMIN PRODUKSI - HEADER & DETAIL
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS produksi_retur_header (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  retur_id          INT UNSIGNED NULL,
  tgl_produksi      DATE NULL,
  shift             VARCHAR(5) NULL,
  no_mesin          VARCHAR(50) NULL,
  nama_operator     VARCHAR(100) NULL,
  nama_mandor       VARCHAR(100) NULL,
  nama_kabag        VARCHAR(100) NULL,
  nama_qc           VARCHAR(100) NULL,
  bruto             DECIMAL(12,2) NULL,
  bobin             DECIMAL(12,2) NULL,
  netto             DECIMAL(12,2) NULL,
  komplain_id       INT UNSIGNED NULL,
  tgl_tindakan      DATE NOT NULL,
  keterangan        TEXT NULL,
  jenis_selesai     ENUM('revisi','afal','masuk stok','other') NULL,
  jenis_selesai_lain VARCHAR(100) NULL,
  bon_no            VARCHAR(50) NULL,
  bon_at            DATETIME NULL,
  keputusan         ENUM('selesai','reject') NULL DEFAULT NULL, -- tidak dipilih di UI; keputusan ditulis di keterangan
  status            ENUM('open','closed') NOT NULL DEFAULT 'open',
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_prh_komplain FOREIGN KEY (komplain_id) REFERENCES komplain_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produksi_retur_detail (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  produksi_retur_header_id INT UNSIGNED NOT NULL,
  ukuran            VARCHAR(50) NOT NULL,
  jumlah            DECIMAL(14,2) NOT NULL,
  satuan            VARCHAR(20) NOT NULL,
  tindakan          TEXT NULL,
  penyebab_retur    TEXT NULL,
  created_by        INT UNSIGNED NULL,
  modified_by       INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at       DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_prd_header FOREIGN KEY (produksi_retur_header_id) REFERENCES produksi_retur_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. USER & MENU BARU
-- ------------------------------------------------------------
INSERT IGNORE INTO users (id, username, password, nama, role, email, is_active, created_at) VALUES
 (7, 'satpam',    '$2y$10$k9clfD.4V42OFyEqW16wT.k7Ra2nFDBYhG0X3xgdFxCnfU/kFfNUa', 'Satpam PT. MCP', 'satpam', 'satpam@mcp.co.id', 1, NOW()),
 (8, 'produksi',  '$2y$10$TDEUPZs.Voeq11Jh.DoxFe31zQ.aLFQOH4TeUrVJw20lk8.4abp.i', 'Admin Produksi', 'produksi', 'produksi@mcp.co.id', 1, NOW());

INSERT IGNORE INTO menus (id, menu_key, nama, route, icon, urut, is_active, created_at) VALUES
 (8, 'barang_kembalian', 'Barang Kembalian', 'barang_kembalian.php', 'bi-truck', 8, 1, NOW()),
 (9, 'komplain', 'Komplain Mutu', 'komplain.php', 'bi-exclamation-diamond', 9, 1, NOW()),
 (10, 'produksi_retur', 'Retur Produksi', 'produksi_retur.php', 'bi-tools', 10, 1, NOW()),
 (11, 'gudang_retur', 'Retur Gudang', 'gudang_retur.php', 'bi-box-seam', 11, 1, NOW()),
 (12, 'laporan_retur', 'Laporan Retur', 'laporan_retur.php', 'bi-bar-chart', 12, 1, NOW()),
 (13, 'laporan_satpam', 'Laporan Satpam', 'laporan_satpam.php', 'bi-printer', 13, 1, NOW()),
 (14, 'laporan_marketing', 'Cetak Laporan', 'laporan_marketing.php', 'bi-printer', 14, 1, NOW()),
 (15, 'laporan_gudang', 'Cetak Lap. Retur', 'laporan_gudang.php', 'bi-printer', 15, 1, NOW()),
 (16, 'laporan_produksi', 'Cetak Lap. Produksi', 'laporan_produksi.php', 'bi-printer', 17, 1, NOW()),
 (17, 'akses', 'Akses', 'akses.php', 'bi-unlock-keyhole', 13, 1, NOW());

INSERT IGNORE INTO role_menus (role, menu_id, is_active, created_at)
SELECT 'admin', id, 1, NOW() FROM menus WHERE id BETWEEN 8 AND 17;
INSERT IGNORE INTO role_menus (role, menu_id, is_active, created_at) VALUES
 ('satpam', 1, 1, NOW()),
 ('satpam', 8, 1, NOW()),
 ('satpam', 13, 1, NOW()),
 ('marketing', 9, 1, NOW()),
 ('marketing', 14, 1, NOW()),
 ('produksi', 1, 1, NOW()),
 ('produksi', 10, 1, NOW()),
 ('produksi', 16, 1, NOW()),
 ('gudang', 11, 1, NOW()),
 ('gudang', 15, 1, NOW()),
 ('manager', 12, 1, NOW());

-- Keputusan kini opsional; penjelasan ditulis manual di Keterangan Penyelesaian.
ALTER TABLE produksi_retur_header MODIFY keputusan ENUM('selesai','reject') NULL DEFAULT NULL;

-- ============================================================
-- TINDAKAN PRODUKSI UNTUK KOMPLAIN TANPA RETUR
-- ============================================================
CREATE TABLE IF NOT EXISTS komplain_tindakan_header (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  komplain_id   INT UNSIGNED NOT NULL,
  tgl_tindakan  DATE NOT NULL,
  status        ENUM('open','closed') NOT NULL DEFAULT 'open',
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_kth_komplain FOREIGN KEY (komplain_id) REFERENCES komplain_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS komplain_tindakan_detail (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  komplain_tindakan_header_id INT UNSIGNED NOT NULL,
  tindakan      TEXT NULL,
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_ktd_header FOREIGN KEY (komplain_tindakan_header_id) REFERENCES komplain_tindakan_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TINDAKAN GUDANG UNTUK BARANG KEMBALIAN TANPA KOMPLAIN
-- ============================================================
CREATE TABLE IF NOT EXISTS retur_tindakan_header (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  retur_id      INT UNSIGNED NOT NULL,
  tgl_tindakan  DATE NOT NULL,
  status        ENUM('open','closed') NOT NULL DEFAULT 'open',
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rth_retur FOREIGN KEY (retur_id) REFERENCES retur_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS retur_tindakan_detail (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  retur_tindakan_header_id INT UNSIGNED NOT NULL,
  tindakan      TEXT NULL,
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rtd_header FOREIGN KEY (retur_tindakan_header_id) REFERENCES retur_tindakan_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menu Akses untuk manager.
INSERT IGNORE INTO role_menus (role, menu_id, is_active, created_at) VALUES ('manager', 17, 1, NOW());

-- ============================================================
-- REQUEST EDIT & AKSES EDIT
-- ============================================================
CREATE TABLE IF NOT EXISTS request_edit_header (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_id  INT UNSIGNED NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  role          VARCHAR(30) NOT NULL,
  portal        VARCHAR(100) NOT NULL,
  target_table  VARCHAR(60) NOT NULL,
  target_id     INT UNSIGNED NOT NULL,
  status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_target (target_table, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS request_edit_detail (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_edit_header_id INT UNSIGNED NOT NULL,
  alasan        TEXT NOT NULL,
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_red_header FOREIGN KEY (request_edit_header_id) REFERENCES request_edit_header(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS akses_edit (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_edit_header_id INT UNSIGNED NULL,
  target_table  VARCHAR(60) NOT NULL,
  target_id     INT UNSIGNED NOT NULL,
  opened_by     INT UNSIGNED NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED NULL,
  modified_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modified_at   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_akses (target_table, target_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (id, username, password, nama, role, email, is_active, created_at) VALUES
 (1, 'admin',     '$2y$10$FGebVC9NN9/PVxlpKxhWF.ievJ16Ko4IDKi8fXMxyExyruQMxFqQW', 'Administrator',        'admin',     'admin@mcp.co.id',     1, NOW()),
 (2, 'marketing', '$2y$10$YOwYlgTRv4rt2tteLszZSeFClR.pRNZJ6IjjkTW24s.JY/dJcApk.', 'User A - Marketing',   'marketing', 'marketing@mcp.co.id', 1, NOW()),
 (3, 'ppic',      '$2y$10$dd0vFzG4HMTIcit3uB4vfu2TNuGKxFmxiTMZXbgeoTm1VS/AibPbm', 'Staff PPIC',           'ppic',      'ppic@mcp.co.id',      1, NOW()),
 (4, 'qc',        '$2y$10$kfFebFk27RHF03CmqnLiwOFZ4tnxiJmFlBkXPI/2pU.hPIdMmYd8a', 'Staff QC',             'qc',        'qc@mcp.co.id',        1, NOW()),
 (5, 'gudang',    '$2y$10$tdpY9IdZWD.nYLloVYrwa.iX/DfUF.9EbJyEl7ipnEwkGICVgFN22', 'Admin Gudang',         'gudang',    'gudang@mcp.co.id',    1, NOW()),
 (6, 'manager',   '$2y$10$IV./OKbOplIN5KPPwxm/VebwJCIkr2e59GCyJOGUMIHSjoOWF8YmS', 'Manager',              'manager',   'manager@mcp.co.id',   1, NOW());

INSERT IGNORE INTO menus (id, menu_key, nama, route, icon, urut, is_active, created_at) VALUES
 (1, 'dashboard', 'Dashboard',   'dashboard.php', 'bi-house-door', 1, 1, NOW()),
 (2, 'marketing', 'Input DO',    'marketing.php', 'bi-file-earmark-plus', 2, 1, NOW()),
 (3, 'ppic',      'Produksi',    'ppic.php',      'bi-gear', 3, 1, NOW()),
 (4, 'qc',        'Quality Control', 'qc.php',    'bi-check-circle', 4, 1, NOW()),
 (5, 'gudang',    'Ambil Gudang', 'gudang.php',    'bi-box-seam', 5, 1, NOW()),
 (6, 'manager',   'Verifikasi Ambil Barang', 'manager.php',   'bi-clipboard-check', 6, 1, NOW()),
 (7, 'admin',     'Administrasi','admin.php',     'bi-shield-lock', 7, 1, NOW()),
 (8, 'barang_kembalian', 'Barang Kembalian', 'barang_kembalian.php', 'bi-truck', 8, 1, NOW()),
 (9, 'komplain', 'Komplain Mutu', 'komplain.php', 'bi-exclamation-diamond', 9, 1, NOW()),
 (10, 'produksi_retur', 'Retur Produksi', 'produksi_retur.php', 'bi-tools', 10, 1, NOW()),
 (11, 'gudang_retur', 'Retur Gudang', 'gudang_retur.php', 'bi-box-seam', 11, 1, NOW()),
 (12, 'laporan_retur', 'Laporan Retur', 'laporan_retur.php', 'bi-bar-chart', 12, 1, NOW()),
 (13, 'laporan_satpam', 'Laporan Satpam', 'laporan_satpam.php', 'bi-printer', 13, 1, NOW()),
 (14, 'laporan_marketing', 'Cetak Laporan', 'laporan_marketing.php', 'bi-printer', 14, 1, NOW()),
 (15, 'laporan_gudang', 'Cetak Lap. Retur', 'laporan_gudang.php', 'bi-printer', 15, 1, NOW()),
 (16, 'laporan_produksi', 'Cetak Lap. Produksi', 'laporan_produksi.php', 'bi-printer', 17, 1, NOW()),
 (17, 'akses', 'Akses', 'akses.php', 'bi-unlock-keyhole', 13, 1, NOW());

INSERT IGNORE INTO role_menus (role, menu_id, is_active, created_at)
SELECT r.role, m.id, 1, NOW()
FROM (SELECT 'admin' AS role UNION ALL SELECT 'marketing' UNION ALL SELECT 'ppic'
      UNION ALL SELECT 'qc' UNION ALL SELECT 'gudang' UNION ALL SELECT 'manager'
      UNION ALL SELECT 'satpam' UNION ALL SELECT 'produksi') r
CROSS JOIN menus m;
