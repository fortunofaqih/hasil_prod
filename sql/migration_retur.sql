-- ============================================================
-- MIGRASI: Modul Barang Kembalian & Komplain Mutu
-- PT. MCP - Hasil Produksi
--
-- Jalankan pada database yang sudah ada.
-- Baris USE di bawah bisa diganti ke db_hasil_prod untuk server.
-- ============================================================

USE `hasil_prod`;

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

-- Konfirmasi marketing atas barang kembalian yang diinput mandiri satpam.
ALTER TABLE retur_header
  ADD COLUMN IF NOT EXISTS marketing_confirm ENUM('yes','no') NULL AFTER status,
  ADD COLUMN IF NOT EXISTS marketing_confirm_by INT UNSIGNED NULL AFTER marketing_confirm,
  ADD COLUMN IF NOT EXISTS marketing_confirm_at DATETIME NULL AFTER marketing_confirm_by;

-- Jumlah berat (KG) per item komplain/retur.
ALTER TABLE komplain_detail ADD COLUMN IF NOT EXISTS jumlah_kg DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER jumlah;
ALTER TABLE retur_detail ADD COLUMN IF NOT EXISTS jumlah_kg DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER jumlah;

-- Keterangan penyelesaian dari produksi (diteruskan ke gudang).
ALTER TABLE retur_header ADD COLUMN IF NOT EXISTS keterangan_produksi TEXT NULL AFTER catatan_gudang;
ALTER TABLE retur_header ADD COLUMN IF NOT EXISTS produksi_selesai_by INT UNSIGNED NULL AFTER keterangan_produksi;
ALTER TABLE retur_header ADD COLUMN IF NOT EXISTS produksi_selesai_at DATETIME NULL AFTER produksi_selesai_by;

-- Alasan kembali 'Lainnya' dengan keterangan bebas.
ALTER TABLE retur_header MODIFY alasan ENUM('belum terverifikasi','gagal kirim - customer tutup','gagal kirim - sisa sales kelilingan','keluhan mutu','titipan','lainnya') NOT NULL;
ALTER TABLE retur_header ADD COLUMN IF NOT EXISTS alasan_lain VARCHAR(150) NULL AFTER alasan;

-- Kategori, tanggal kirim, dan No. MCP pada komplain.
ALTER TABLE komplain_header ADD COLUMN IF NOT EXISTS kategori VARCHAR(30) NULL AFTER tgl_komplain;
ALTER TABLE komplain_header ADD COLUMN IF NOT EXISTS tgl_kirim DATE NULL AFTER kategori;
ALTER TABLE komplain_header ADD COLUMN IF NOT EXISTS no_mcp VARCHAR(50) NULL AFTER tgl_kirim;

-- Retur keluhan mutu diteruskan gudang ke produksi (tetap OPEN).
ALTER TABLE produksi_retur_header MODIFY komplain_id INT UNSIGNED NULL;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS retur_id INT UNSIGNED NULL AFTER id;
ALTER TABLE retur_header ADD COLUMN IF NOT EXISTS diteruskan_produksi_by INT UNSIGNED NULL AFTER produksi_selesai_at;
ALTER TABLE retur_header ADD COLUMN IF NOT EXISTS diteruskan_produksi_at DATETIME NULL AFTER diteruskan_produksi_by;

-- Detail produksi & BON otomatis.
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS tgl_produksi DATE NULL AFTER retur_id;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS shift VARCHAR(5) NULL AFTER tgl_produksi;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS no_mesin VARCHAR(50) NULL AFTER shift;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS nama_operator VARCHAR(100) NULL AFTER no_mesin;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS nama_mandor VARCHAR(100) NULL AFTER nama_operator;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS nama_kabag VARCHAR(100) NULL AFTER nama_mandor;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS nama_qc VARCHAR(100) NULL AFTER nama_kabag;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS bruto DECIMAL(12,2) NULL AFTER nama_qc;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS bobin DECIMAL(12,2) NULL AFTER bruto;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS netto DECIMAL(12,2) NULL AFTER bobin;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS jenis_selesai ENUM('revisi','afal') NULL AFTER keterangan;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS bon_no VARCHAR(50) NULL AFTER jenis_selesai;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS bon_at DATETIME NULL AFTER bon_no;

ALTER TABLE produksi_retur_detail ADD COLUMN IF NOT EXISTS penyebab_retur TEXT NULL AFTER tindakan;

-- Jenis penyelesaian tambahan: masuk stok & other.
ALTER TABLE produksi_retur_header MODIFY jenis_selesai ENUM('revisi','afal','masuk stok','other') NULL;
ALTER TABLE produksi_retur_header ADD COLUMN IF NOT EXISTS jenis_selesai_lain VARCHAR(100) NULL AFTER jenis_selesai;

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

-- Ubah nama menu manager.
UPDATE menus SET nama='Verifikasi Ambil Barang' WHERE id=6;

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
