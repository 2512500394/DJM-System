-- ============================================================
-- DJM System - Complete Database Schema & Sample Data
-- Database: djm_system
-- Engine: InnoDB, Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS `djm_system`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `djm_system`;

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET NAMES utf8mb4;

-- ============================================================
-- TABLE: users
-- ============================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`         INT            NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100)   NOT NULL,
  `username`   VARCHAR(50)    NOT NULL,
  `email`      VARCHAR(100)   NOT NULL,
  `phone`      VARCHAR(20)    DEFAULT NULL,
  `password`   VARCHAR(255)   NOT NULL,
  `role`       ENUM('admin','kepala_gudang','pelanggan','owner') NOT NULL DEFAULT 'pelanggan',
  `status`     ENUM('aktif','nonaktif')                  NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email`    (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: pelanggan
-- ============================================================
DROP TABLE IF EXISTS `pelanggan`;
CREATE TABLE `pelanggan` (
  `id`              INT          NOT NULL AUTO_INCREMENT,
  `user_id`         INT          DEFAULT NULL,
  `kode_pelanggan`  VARCHAR(20)  NOT NULL,
  `nama_toko`       VARCHAR(100) NOT NULL,
  `contact_person`  VARCHAR(100) DEFAULT NULL,
  `phone`           VARCHAR(20)  DEFAULT NULL,
  `email`           VARCHAR(100) DEFAULT NULL,
  `alamat`          TEXT         DEFAULT NULL,
  `kota`            VARCHAR(50)  DEFAULT NULL,
  `notes`           TEXT         DEFAULT NULL,
  `status`          ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pelanggan_kode` (`kode_pelanggan`),
  KEY `idx_pelanggan_user_id`  (`user_id`),
  KEY `idx_pelanggan_status`   (`status`),
  CONSTRAINT `fk_pelanggan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: barang
-- ============================================================
DROP TABLE IF EXISTS `barang`;
CREATE TABLE `barang` (
  `id`           INT            NOT NULL AUTO_INCREMENT,
  `kode_kain`    VARCHAR(20)    NOT NULL,
  `nama_kain`    VARCHAR(100)   NOT NULL,
  `jenis_kain`   VARCHAR(50)    DEFAULT NULL,
  `warna`        VARCHAR(50)    DEFAULT NULL,
  `satuan`       ENUM('meter','yard','roll') NOT NULL DEFAULT 'meter',
  `harga_satuan` DECIMAL(15,2)  NOT NULL DEFAULT 0.00,
  `stok_saat_ini` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `deskripsi`    TEXT           DEFAULT NULL,
  `status`       ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_barang_kode_kain` (`kode_kain`),
  KEY `idx_barang_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: mutasi_stok
-- ============================================================
DROP TABLE IF EXISTS `mutasi_stok`;
CREATE TABLE `mutasi_stok` (
  `id`              INT           NOT NULL AUTO_INCREMENT,
  `nomor_mutasi`    VARCHAR(30)   NOT NULL,
  `tanggal`         DATE          NOT NULL,
  `barang_id`       INT           NOT NULL,
  `jenis_mutasi`    ENUM('masuk','keluar') NOT NULL,
  `quantity`        DECIMAL(10,2) NOT NULL,
  `satuan`          VARCHAR(20)   DEFAULT NULL,
  `keterangan`      TEXT          DEFAULT NULL,
  `referensi_id`    INT           DEFAULT NULL,
  `referensi_type`  VARCHAR(50)   DEFAULT NULL,
  `created_by`      INT           NOT NULL,
  `created_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mutasi_nomor` (`nomor_mutasi`),
  KEY `idx_mutasi_barang_id`   (`barang_id`),
  KEY `idx_mutasi_tanggal`     (`tanggal`),
  CONSTRAINT `fk_mutasi_barang`      FOREIGN KEY (`barang_id`)  REFERENCES `barang` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_mutasi_created_by`  FOREIGN KEY (`created_by`) REFERENCES `users`  (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: invoice
-- ============================================================
DROP TABLE IF EXISTS `invoice`;
CREATE TABLE `invoice` (
  `id`              INT           NOT NULL AUTO_INCREMENT,
  `nomor_invoice`   VARCHAR(30)   NOT NULL,
  `tanggal`         DATE          NOT NULL,
  `pelanggan_id`    INT           NOT NULL,
  `subtotal`        DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `diskon`          DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total`           DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_terbayar`  DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `sisa_tagihan`    DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `status_bayar`    ENUM('belum_lunas','cicilan','lunas') NOT NULL DEFAULT 'belum_lunas',
  `catatan`         TEXT          DEFAULT NULL,
  `created_by`      INT           NOT NULL,
  `created_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoice_nomor` (`nomor_invoice`),
  KEY `idx_invoice_pelanggan_id` (`pelanggan_id`),
  KEY `idx_invoice_tanggal`      (`tanggal`),
  KEY `idx_invoice_status_bayar` (`status_bayar`),
  CONSTRAINT `fk_invoice_pelanggan`   FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_invoice_created_by`  FOREIGN KEY (`created_by`)   REFERENCES `users`     (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: invoice_detail
-- ============================================================
DROP TABLE IF EXISTS `invoice_detail`;
CREATE TABLE `invoice_detail` (
  `id`           INT           NOT NULL AUTO_INCREMENT,
  `invoice_id`   INT           NOT NULL,
  `barang_id`    INT           NOT NULL,
  `quantity`     DECIMAL(10,2) NOT NULL,
  `satuan`       VARCHAR(20)   DEFAULT NULL,
  `harga_satuan` DECIMAL(15,2) NOT NULL,
  `subtotal`     DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_inv_detail_invoice_id` (`invoice_id`),
  KEY `idx_inv_detail_barang_id`  (`barang_id`),
  CONSTRAINT `fk_inv_detail_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoice` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_detail_barang`  FOREIGN KEY (`barang_id`)  REFERENCES `barang`  (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: surat_jalan
-- ============================================================
DROP TABLE IF EXISTS `surat_jalan`;
CREATE TABLE `surat_jalan` (
  `id`                 INT          NOT NULL AUTO_INCREMENT,
  `nomor_sj`           VARCHAR(30)  NOT NULL,
  `tanggal`            DATE         NOT NULL,
  `invoice_id`         INT          DEFAULT NULL,
  `pelanggan_id`       INT          NOT NULL,
  `alamat_pengiriman`  TEXT         DEFAULT NULL,
  `catatan`            TEXT         DEFAULT NULL,
  `status`             ENUM('draft','terkirim') NOT NULL DEFAULT 'draft',
  `created_by`         INT          NOT NULL,
  `created_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sj_nomor` (`nomor_sj`),
  KEY `idx_sj_invoice_id`   (`invoice_id`),
  KEY `idx_sj_pelanggan_id` (`pelanggan_id`),
  KEY `idx_sj_tanggal`      (`tanggal`),
  KEY `idx_sj_status`       (`status`),
  CONSTRAINT `fk_sj_invoice`     FOREIGN KEY (`invoice_id`)   REFERENCES `invoice`   (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_sj_pelanggan`   FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sj_created_by`  FOREIGN KEY (`created_by`)   REFERENCES `users`     (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: surat_jalan_detail
-- ============================================================
DROP TABLE IF EXISTS `surat_jalan_detail`;
CREATE TABLE `surat_jalan_detail` (
  `id`             INT           NOT NULL AUTO_INCREMENT,
  `surat_jalan_id` INT           NOT NULL,
  `barang_id`      INT           NOT NULL,
  `quantity`       DECIMAL(10,2) NOT NULL,
  `satuan`         VARCHAR(20)   DEFAULT NULL,
  `keterangan`     TEXT          DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sjd_surat_jalan_id` (`surat_jalan_id`),
  KEY `idx_sjd_barang_id`      (`barang_id`),
  CONSTRAINT `fk_sjd_surat_jalan` FOREIGN KEY (`surat_jalan_id`) REFERENCES `surat_jalan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sjd_barang`      FOREIGN KEY (`barang_id`)      REFERENCES `barang`      (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: voucher_kas_masuk
-- ============================================================
DROP TABLE IF EXISTS `voucher_kas_masuk`;
CREATE TABLE `voucher_kas_masuk` (
  `id`              INT           NOT NULL AUTO_INCREMENT,
  `nomor_voucher`   VARCHAR(30)   NOT NULL,
  `tanggal`         DATE          NOT NULL,
  `pelanggan_id`    INT           DEFAULT NULL,
  `invoice_id`      INT           DEFAULT NULL,
  `jumlah`          DECIMAL(15,2) NOT NULL,
  `keterangan`      TEXT          DEFAULT NULL,
  `catatan`         TEXT          DEFAULT NULL,
  `created_by`      INT           NOT NULL,
  `created_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vkm_nomor` (`nomor_voucher`),
  KEY `idx_vkm_pelanggan_id` (`pelanggan_id`),
  KEY `idx_vkm_invoice_id`   (`invoice_id`),
  KEY `idx_vkm_tanggal`      (`tanggal`),
  CONSTRAINT `fk_vkm_pelanggan`  FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_vkm_invoice`    FOREIGN KEY (`invoice_id`)   REFERENCES `invoice`   (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_vkm_created_by` FOREIGN KEY (`created_by`)   REFERENCES `users`     (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: voucher_kas_keluar
-- ============================================================
DROP TABLE IF EXISTS `voucher_kas_keluar`;
CREATE TABLE `voucher_kas_keluar` (
  `id`             INT           NOT NULL AUTO_INCREMENT,
  `nomor_voucher`  VARCHAR(30)   NOT NULL,
  `tanggal`        DATE          NOT NULL,
  `penerima`       VARCHAR(100)  NOT NULL,
  `jumlah`         DECIMAL(15,2) NOT NULL,
  `keterangan`     TEXT          DEFAULT NULL,
  `catatan`        TEXT          DEFAULT NULL,
  `created_by`     INT           NOT NULL,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vkk_nomor` (`nomor_voucher`),
  KEY `idx_vkk_tanggal` (`tanggal`),
  CONSTRAINT `fk_vkk_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: biaya_operasional
-- ============================================================
DROP TABLE IF EXISTS `biaya_operasional`;
CREATE TABLE `biaya_operasional` (
  `id`               INT           NOT NULL AUTO_INCREMENT,
  `nomor_transaksi`  VARCHAR(30)   NOT NULL,
  `tanggal`          DATE          NOT NULL,
  `kategori`         ENUM('gaji','listrik','air','internet','transportasi','uang_makan','pajak','operasional_toko','lainnya') NOT NULL,
  `deskripsi`        VARCHAR(200)  DEFAULT NULL,
  `jumlah`           DECIMAL(15,2) NOT NULL,
  `catatan`          TEXT          DEFAULT NULL,
  `created_by`       INT           NOT NULL,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bop_nomor` (`nomor_transaksi`),
  KEY `idx_bop_tanggal`  (`tanggal`),
  KEY `idx_bop_kategori` (`kategori`),
  CONSTRAINT `fk_bop_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: pembayaran_online
-- ============================================================
DROP TABLE IF EXISTS `pembayaran_online`;
CREATE TABLE `pembayaran_online` (
  `id`                  INT           NOT NULL AUTO_INCREMENT,
  `nomor_pembayaran`    VARCHAR(30)   NOT NULL,
  `invoice_id`          INT           NOT NULL,
  `pelanggan_id`        INT           NOT NULL,
  `jumlah`              DECIMAL(15,2) NOT NULL,
  `metode_pembayaran`   ENUM('transfer_bank','virtual_account','qris','e_wallet') NOT NULL,
  `status`              ENUM('pending','sukses','gagal','expired') NOT NULL DEFAULT 'pending',
  `kode_virtual`        VARCHAR(50)   DEFAULT NULL,
  `catatan`             TEXT          DEFAULT NULL,
  `created_at`          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_po_nomor` (`nomor_pembayaran`),
  KEY `idx_po_invoice_id`   (`invoice_id`),
  KEY `idx_po_pelanggan_id` (`pelanggan_id`),
  KEY `idx_po_status`       (`status`),
  CONSTRAINT `fk_po_invoice`    FOREIGN KEY (`invoice_id`)   REFERENCES `invoice`   (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_po_pelanggan`  FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- NOTE: Run setup.php after import to set correct passwords
-- Placeholder bcrypt hash used below is hash of literal string 'password'.
-- Real passwords per user (set by setup.php):
--   id=1  admin      → Admin123!
--   id=2  gudang     → Gudang123!
--   id=3  sici       → Sici123!
--   id=4  melati     → Melati123!
--   id=5  nusantara  → Nusantara123!
--   id=6  owner      → Owner123!

INSERT INTO `users` (`id`, `name`, `username`, `email`, `phone`, `password`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Administrator',  'admin',     'admin@djm.com',                '081200000001', 'y$Or6rsXZQUUag8JhsGyphBOS5juNIi3EZE57Au/pFPjYim2WWxcK0G', 'admin',         'aktif', NOW(), NOW()),
(2, 'Kepala Gudang',  'gudang',    'gudang@djm.com',               '081200000002', 'y$v7Uc2xItp0CbI/DZJ2j9beno/KsLurok8vIqeKmVob8gEmBb0V/Nq', 'kepala_gudang', 'aktif', NOW(), NOW()),
(3, 'Siti Rahayu',   'sici',      'sici@sici.com',                '081234567891', 'y$fyxpttw9SAzrf/Yal2z9/.dKW5oIsuYmWtbYZuvBLQllDf8LBCnou', 'pelanggan',     'aktif', NOW(), NOW()),
(4, 'Ahmad Fauzi',   'melati',    'melati@kainmelati.com',        '081234567892', 'y$p/cdZHw3H.Y.kPebq10iv.Dt2SFVUyI5HDdqj3ncgORbp9RVCrL9G', 'pelanggan',     'aktif', NOW(), NOW()),
(5, 'Dewi Lestari',  'nusantara', 'nusantara@texnusantara.com',   '081234567893', 'yxEl8oYjsuU7olwkvzZJ0eixPoKFom93Tp2ekVbJnw5a0fKw6dpMi', 'pelanggan',     'aktif', NOW(), NOW()),
(6, 'Bapak H. Dadi (Owner)', 'owner', 'owner@djm.com',             '081299998888', '$2y$12$uwwR6DjXbVAUIjEQ6DWWsO.1dF/j78Bgd29rDy4JwVuX.Wc9BK/Oy', 'owner',         'aktif', NOW(), NOW());

INSERT INTO `pelanggan` (`id`, `user_id`, `kode_pelanggan`, `nama_toko`, `contact_person`, `phone`, `email`, `alamat`, `kota`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(1, 3, 'PLG-001', 'Sici Busana',            'Siti Rahayu',  '081234567891', 'sici@sici.com',               'Jl. Pasar Baru No. 12',   'Bandung',  NULL, 'aktif', NOW(), NOW()),
(2, 4, 'PLG-002', 'Toko Kain Melati',       'Ahmad Fauzi',  '081234567892', 'melati@kainmelati.com',       'Jl. Tekstil Raya No. 5',  'Jakarta',  NULL, 'aktif', NOW(), NOW()),
(3, 5, 'PLG-003', 'Toko Textile Nusantara', 'Dewi Lestari', '081234567893', 'nusantara@texnusantara.com', 'Jl. Kain Indah No. 8',    'Surabaya', NULL, 'aktif', NOW(), NOW());

INSERT INTO `barang` (`id`, `kode_kain`, `nama_kain`, `jenis_kain`, `warna`, `satuan`, `harga_satuan`, `stok_saat_ini`, `deskripsi`, `status`, `created_at`, `updated_at`) VALUES
( 1, 'KT-001', 'Kain Katun Polos Hitam', 'Katun',     'Hitam',   'meter', 35000.00, 150.00, NULL, 'aktif', NOW(), NOW()),
( 2, 'KT-002', 'Kain Katun Polos Putih', 'Katun',     'Putih',   'meter', 35000.00, 200.00, NULL, 'aktif', NOW(), NOW()),
( 3, 'DR-001', 'Kain Drill Navy',         'Drill',     'Navy',    'meter', 48000.00, 100.00, NULL, 'aktif', NOW(), NOW()),
( 4, 'DR-002', 'Kain Drill Abu-abu',      'Drill',     'Abu-abu', 'meter', 48000.00,  80.00, NULL, 'aktif', NOW(), NOW()),
( 5, 'LN-001', 'Kain Linen Cream',        'Linen',     'Cream',   'meter', 65000.00,  60.00, NULL, 'aktif', NOW(), NOW()),
( 6, 'LN-002', 'Kain Linen Putih',        'Linen',     'Putih',   'meter', 65000.00,  50.00, NULL, 'aktif', NOW(), NOW()),
( 7, 'ST-001', 'Kain Satin Merah',        'Satin',     'Merah',   'meter', 42000.00, 120.00, NULL, 'aktif', NOW(), NOW()),
( 8, 'ST-002', 'Kain Satin Hitam',        'Satin',     'Hitam',   'meter', 42000.00,  90.00, NULL, 'aktif', NOW(), NOW()),
( 9, 'RY-001', 'Kain Rayon Cokelat',      'Rayon',     'Cokelat', 'meter', 38000.00, 110.00, NULL, 'aktif', NOW(), NOW()),
(10, 'PL-001', 'Kain Polyester Hijau',    'Polyester', 'Hijau',   'meter', 28000.00, 200.00, NULL, 'aktif', NOW(), NOW()),
(11, 'DN-001', 'Kain Denim Navy',         'Denim',     'Navy',    'meter', 75000.00,  70.00, NULL, 'aktif', NOW(), NOW()),
(12, 'CV-001', 'Kain Canvas Cokelat',     'Canvas',    'Cokelat', 'meter', 55000.00,  45.00, NULL, 'aktif', NOW(), NOW());

-- Invoice data
INSERT INTO `invoice` (`id`, `nomor_invoice`, `tanggal`, `pelanggan_id`, `subtotal`, `diskon`, `total`, `total_terbayar`, `sisa_tagihan`, `status_bayar`, `catatan`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'INV-2026-0001', '2026-07-10', 1, 1070000.00, 0.00, 1070000.00, 1070000.00,       0.00, 'lunas',        NULL, 1, NOW(), NOW()),
(2, 'INV-2026-0002', '2026-08-05', 2, 1720000.00, 0.00, 1720000.00,  860000.00,  860000.00, 'cicilan',      NULL, 1, NOW(), NOW()),
(3, 'INV-2026-0003', '2026-09-12', 3, 1270000.00, 0.00, 1270000.00,       0.00, 1270000.00, 'belum_lunas',  NULL, 1, NOW(), NOW()),
(4, 'INV-2026-0004', '2026-10-01', 1,  925000.00, 0.00,  925000.00,  925000.00,       0.00, 'lunas',        NULL, 1, NOW(), NOW()),
(5, 'INV-2026-0005', '2026-11-03', 2, 2010000.00, 0.00, 2010000.00,       0.00, 2010000.00, 'belum_lunas',  NULL, 1, NOW(), NOW());

-- Invoice detail
INSERT INTO `invoice_detail` (`invoice_id`, `barang_id`, `quantity`, `satuan`, `harga_satuan`, `subtotal`) VALUES
-- INV-2026-0001
(1,  1, 10.00, 'meter', 35000.00,  350000.00),
(1,  3, 15.00, 'meter', 48000.00,  720000.00),
-- INV-2026-0002
(2,  5, 20.00, 'meter', 65000.00, 1300000.00),
(2,  7, 10.00, 'meter', 42000.00,  420000.00),
-- INV-2026-0003
(3,  9, 15.00, 'meter', 38000.00,  570000.00),
(3, 10, 25.00, 'meter', 28000.00,  700000.00),
-- INV-2026-0004
(4, 11,  5.00, 'meter', 75000.00,  375000.00),
(4, 12, 10.00, 'meter', 55000.00,  550000.00),
-- INV-2026-0005
(5,  2, 30.00, 'meter', 35000.00, 1050000.00),
(5,  4, 20.00, 'meter', 48000.00,  960000.00);

-- Mutasi stok
-- MUT-001 to MUT-012: stok masuk awal untuk semua 12 barang
-- MUT-013 to MUT-020: stok keluar sesuai penjualan (invoice 1-4)
INSERT INTO `mutasi_stok` (`id`, `nomor_mutasi`, `tanggal`, `barang_id`, `jenis_mutasi`, `quantity`, `satuan`, `keterangan`, `referensi_id`, `referensi_type`, `created_by`, `created_at`) VALUES
( 1, 'MUT-001', '2026-06-01',  1, 'masuk', 160.00, 'meter', 'Stok awal - Kain Katun Polos Hitam',  NULL, NULL, 1, NOW()),
( 2, 'MUT-002', '2026-06-01',  2, 'masuk', 230.00, 'meter', 'Stok awal - Kain Katun Polos Putih',  NULL, NULL, 1, NOW()),
( 3, 'MUT-003', '2026-06-01',  3, 'masuk', 115.00, 'meter', 'Stok awal - Kain Drill Navy',          NULL, NULL, 1, NOW()),
( 4, 'MUT-004', '2026-06-01',  4, 'masuk', 100.00, 'meter', 'Stok awal - Kain Drill Abu-abu',       NULL, NULL, 1, NOW()),
( 5, 'MUT-005', '2026-06-01',  5, 'masuk',  80.00, 'meter', 'Stok awal - Kain Linen Cream',         NULL, NULL, 1, NOW()),
( 6, 'MUT-006', '2026-06-01',  6, 'masuk',  50.00, 'meter', 'Stok awal - Kain Linen Putih',         NULL, NULL, 1, NOW()),
( 7, 'MUT-007', '2026-06-01',  7, 'masuk', 130.00, 'meter', 'Stok awal - Kain Satin Merah',         NULL, NULL, 1, NOW()),
( 8, 'MUT-008', '2026-06-01',  8, 'masuk',  90.00, 'meter', 'Stok awal - Kain Satin Hitam',         NULL, NULL, 1, NOW()),
( 9, 'MUT-009', '2026-06-01',  9, 'masuk', 125.00, 'meter', 'Stok awal - Kain Rayon Cokelat',       NULL, NULL, 1, NOW()),
(10, 'MUT-010', '2026-06-01', 10, 'masuk', 225.00, 'meter', 'Stok awal - Kain Polyester Hijau',     NULL, NULL, 1, NOW()),
(11, 'MUT-011', '2026-06-01', 11, 'masuk',  75.00, 'meter', 'Stok awal - Kain Denim Navy',          NULL, NULL, 1, NOW()),
(12, 'MUT-012', '2026-06-01', 12, 'masuk',  55.00, 'meter', 'Stok awal - Kain Canvas Cokelat',      NULL, NULL, 1, NOW()),
-- Keluar: Invoice 1
(13, 'MUT-013', '2026-07-10',  1, 'keluar', 10.00, 'meter', 'Penjualan INV-2026-0001', 1, 'invoice', 1, NOW()),
(14, 'MUT-014', '2026-07-10',  3, 'keluar', 15.00, 'meter', 'Penjualan INV-2026-0001', 1, 'invoice', 1, NOW()),
-- Keluar: Invoice 2
(15, 'MUT-015', '2026-08-05',  5, 'keluar', 20.00, 'meter', 'Penjualan INV-2026-0002', 2, 'invoice', 1, NOW()),
(16, 'MUT-016', '2026-08-05',  7, 'keluar', 10.00, 'meter', 'Penjualan INV-2026-0002', 2, 'invoice', 1, NOW()),
-- Keluar: Invoice 3
(17, 'MUT-017', '2026-09-12',  9, 'keluar', 15.00, 'meter', 'Penjualan INV-2026-0003', 3, 'invoice', 1, NOW()),
(18, 'MUT-018', '2026-09-12', 10, 'keluar', 25.00, 'meter', 'Penjualan INV-2026-0003', 3, 'invoice', 1, NOW()),
-- Keluar: Invoice 4
(19, 'MUT-019', '2026-10-01', 11, 'keluar',  5.00, 'meter', 'Penjualan INV-2026-0004', 4, 'invoice', 1, NOW()),
(20, 'MUT-020', '2026-10-01', 12, 'keluar', 10.00, 'meter', 'Penjualan INV-2026-0004', 4, 'invoice', 1, NOW());

-- Surat jalan
INSERT INTO `surat_jalan` (`id`, `nomor_sj`, `tanggal`, `invoice_id`, `pelanggan_id`, `alamat_pengiriman`, `catatan`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'SJ-2026-0001', '2026-07-11', 1, 1, 'Jl. Pasar Baru No. 12, Bandung',  NULL, 'terkirim', 1, NOW(), NOW()),
(2, 'SJ-2026-0002', '2026-08-06', 2, 2, 'Jl. Tekstil Raya No. 5, Jakarta', NULL, 'terkirim', 1, NOW(), NOW()),
(3, 'SJ-2026-0003', '2026-10-02', 4, 1, 'Jl. Pasar Baru No. 12, Bandung',  NULL, 'terkirim', 1, NOW(), NOW());

-- Surat jalan detail (mirror invoice details for the matching invoices)
INSERT INTO `surat_jalan_detail` (`surat_jalan_id`, `barang_id`, `quantity`, `satuan`, `keterangan`) VALUES
-- SJ-2026-0001 (invoice 1)
(1,  1, 10.00, 'meter', 'Kain Katun Polos Hitam'),
(1,  3, 15.00, 'meter', 'Kain Drill Navy'),
-- SJ-2026-0002 (invoice 2)
(2,  5, 20.00, 'meter', 'Kain Linen Cream'),
(2,  7, 10.00, 'meter', 'Kain Satin Merah'),
-- SJ-2026-0003 (invoice 4)
(3, 11,  5.00, 'meter', 'Kain Denim Navy'),
(3, 12, 10.00, 'meter', 'Kain Canvas Cokelat');

-- Voucher kas masuk
INSERT INTO `voucher_kas_masuk` (`id`, `nomor_voucher`, `tanggal`, `pelanggan_id`, `invoice_id`, `jumlah`, `keterangan`, `catatan`, `created_by`, `created_at`) VALUES
(1, 'VKM-2026-0001', '2026-07-15', 1, 1, 1070000.00, 'Pembayaran lunas INV-2026-0001', NULL, 1, NOW()),
(2, 'VKM-2026-0002', '2026-08-20', 2, 2,  860000.00, 'Pembayaran cicilan INV-2026-0002', NULL, 1, NOW()),
(3, 'VKM-2026-0003', '2026-10-10', 1, 4,  925000.00, 'Pembayaran lunas INV-2026-0004', NULL, 1, NOW());

-- Voucher kas keluar
INSERT INTO `voucher_kas_keluar` (`id`, `nomor_voucher`, `tanggal`, `penerima`, `jumlah`, `keterangan`, `catatan`, `created_by`, `created_at`) VALUES
(1, 'VKK-2026-0001', '2026-07-05', 'PT Tekstil Sejahtera', 5000000.00, 'Pembelian bahan baku kain',       NULL, 1, NOW()),
(2, 'VKK-2026-0002', '2026-08-01', 'Ekspedisi Maju Jaya',   750000.00, 'Biaya pengiriman barang',         NULL, 1, NOW()),
(3, 'VKK-2026-0003', '2026-09-01', 'Percetakan Maju',        350000.00, 'Cetak nota dan surat jalan',     NULL, 1, NOW());

-- Biaya operasional
INSERT INTO `biaya_operasional` (`id`, `nomor_transaksi`, `tanggal`, `kategori`, `deskripsi`, `jumlah`, `catatan`, `created_by`, `created_at`) VALUES
(1, 'BOP-2026-0001', '2026-07-01', 'gaji',    'Gaji Karyawan Juli 2026',         8500000.00, NULL, 1, NOW()),
(2, 'BOP-2026-0002', '2026-07-05', 'listrik', 'Tagihan Listrik Juli 2026',        850000.00, NULL, 1, NOW()),
(3, 'BOP-2026-0003', '2026-08-01', 'gaji',    'Gaji Karyawan Agustus 2026',      8500000.00, NULL, 1, NOW()),
(4, 'BOP-2026-0004', '2026-08-05', 'listrik', 'Tagihan Listrik Agustus 2026',     920000.00, NULL, 1, NOW()),
(5, 'BOP-2026-0005', '2026-09-01', 'gaji',    'Gaji Karyawan September 2026',    8500000.00, NULL, 1, NOW());

-- ============================================================
-- END OF FILE
-- Run setup.php to set correct bcrypt passwords for all users.
-- ============================================================
