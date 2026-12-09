-- Underdawg Kaos Studio Database Schema
-- Compatible with MySQL 8.0+ / MariaDB 10.5+

CREATE DATABASE IF NOT EXISTS `underdawg_studio`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `underdawg_studio`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `order_logs`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `custom_uploads`;
DROP TABLE IF EXISTS `designs`;
DROP TABLE IF EXISTS `pricing_rules`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(30) NOT NULL DEFAULT '',
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  `address` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(120) NOT NULL,
  `name` VARCHAR(140) NOT NULL,
  `category` VARCHAR(60) NOT NULL DEFAULT 'Kaos Reguler',
  `fabric_spec` VARCHAR(160) NOT NULL,
  `gsm` SMALLINT UNSIGNED NOT NULL DEFAULT 185,
  `base_price` INT UNSIGNED NOT NULL,
  `colors_json` TEXT NOT NULL,
  `sizes_json` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pricing_rules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rule_key` VARCHAR(60) NOT NULL,
  `rule_label` VARCHAR(120) NOT NULL,
  `rule_type` ENUM('print_method', 'print_size', 'size_surcharge', 'shipping') NOT NULL,
  `amount` INT NOT NULL DEFAULT 0,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pricing_rule_key` (`rule_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `designs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `design_code` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `session_id` VARCHAR(128) NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `shirt_color` VARCHAR(32) NOT NULL DEFAULT '#181715',
  `print_side` ENUM('front', 'back') NOT NULL DEFAULT 'front',
  `print_method` VARCHAR(40) NOT NULL DEFAULT 'DTF',
  `print_size` VARCHAR(40) NOT NULL DEFAULT 'A4',
  `canvas_json` LONGTEXT NOT NULL,
  `preview_path` VARCHAR(255) NOT NULL,
  `artwork_path` VARCHAR(255) NULL,
  `estimated_unit_price` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_designs_code` (`design_code`),
  KEY `idx_designs_user` (`user_id`),
  KEY `idx_designs_session` (`session_id`),
  CONSTRAINT `fk_designs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_designs_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `custom_uploads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `upload_code` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `session_id` VARCHAR(128) NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `stored_filename` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(80) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL,
  `width_px` INT UNSIGNED NOT NULL DEFAULT 0,
  `height_px` INT UNSIGNED NOT NULL DEFAULT 0,
  `notes` TEXT NULL,
  `status` ENUM('pending_review', 'approved', 'revision_needed') NOT NULL DEFAULT 'pending_review',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_uploads_code` (`upload_code`),
  KEY `idx_uploads_user` (`user_id`),
  CONSTRAINT `fk_uploads_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `customer_email` VARCHAR(160) NOT NULL,
  `customer_phone` VARCHAR(30) NOT NULL,
  `shipping_address` TEXT NOT NULL,
  `notes` TEXT NULL,
  `subtotal` INT UNSIGNED NOT NULL DEFAULT 0,
  `shipping_cost` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_amount` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('menunggu_pembayaran', 'verifikasi_desain', 'proses_cetak', 'quality_control', 'dikirim', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu_pembayaran',
  `courier` VARCHAR(60) NOT NULL DEFAULT '',
  `tracking_number` VARCHAR(80) NOT NULL DEFAULT '',
  `proof_path` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_code` (`order_code`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NULL,
  `design_id` INT UNSIGNED NULL,
  `upload_id` INT UNSIGNED NULL,
  `item_title` VARCHAR(180) NOT NULL,
  `shirt_color` VARCHAR(40) NOT NULL DEFAULT '#181715',
  `shirt_size` VARCHAR(16) NOT NULL DEFAULT 'L',
  `print_method` VARCHAR(40) NOT NULL DEFAULT 'DTF',
  `print_size` VARCHAR(40) NOT NULL DEFAULT 'A4',
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` INT UNSIGNED NOT NULL DEFAULT 0,
  `line_total` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_order_items_design` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_order_items_upload` FOREIGN KEY (`upload_id`) REFERENCES `custom_uploads` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `status` VARCHAR(40) NOT NULL,
  `note` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_logs_order` (`order_id`),
  CONSTRAINT `fk_order_logs_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Seed Data: Default Admin Account (Password: AdminUnderdawg2026!)
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`, `address`) VALUES
(1, 'Kepala Workshop Underdawg', 'admin@underdawg.local', '081234567890', '$2y$10$La57Sq.D4NHE/HYQsArc3OpnbajQh2lM3Su.74RFHYXEF28OZlxcS', 'admin', 'Jl. Workshop Sablon No. 14, Studio Produksi');

-- Seed Data: Garment Catalog
INSERT INTO `products` (`id`, `slug`, `name`, `category`, `fabric_spec`, `gsm`, `base_price`, `colors_json`, `sizes_json`, `description`, `is_active`) VALUES
(1, 'combed-24s-reguler', 'Underdawg Core Combed 24s', 'Kaos Reguler', '100% Cotton Combed 24s Reaktif, Jahit Rantai Bahu', 185, 68000, '[{"name":"Hitam Pekat","hex":"#181715"},{"name":"Putih Kapas","hex":"#FAF8F4"},{"name":"Krem Gading","hex":"#E5DCCB"},{"name":"Hijau Botol","hex":"#244235"},{"name":"Navy Tua","hex":"#1D2939"}]', '["S","M","L","XL","XXL"]', 'Ketebalan menengah yang pas untuk sablon DTF maupun Plastisol tanpa terasa panas saat dipakai harian.', 1),
(2, 'heavyweight-16s-boxy', 'Underdawg Heavyweight 16s Boxy', 'Kaos Oversize', '100% Cotton Combed 16s Heavy, Kerah Rib 2.8 cm', 235, 92000, '[{"name":"Hitam Pekat","hex":"#181715"},{"name":"Putih Kapas","hex":"#FAF8F4"},{"name":"Abu Arang","hex":"#4A4946"},{"name":"Merah Bata","hex":"#8F321E"}]', '["M","L","XL","XXL"]', 'Potongan boxy bahu turun dengan kain padat 235 gsm dan kerah rib tebal yang tidak mudah melar.', 1),
(3, 'combed-30s-ringan', 'Underdawg Daily Combed 30s', 'Kaos Reguler', '100% Cotton Combed 30s Enzim, Tekstur Halus', 150, 58000, '[{"name":"Hitam Pekat","hex":"#181715"},{"name":"Putih Kapas","hex":"#FAF8F4"},{"name":"Biru Batu","hex":"#355068"},{"name":"Krem Gading","hex":"#E5DCCB"}]', '["S","M","L","XL","XXL"]', 'Bahan ringan dan sejuk untuk kebutuhan acara komunitas, panitia, maupun merchandise harian.', 1),
(4, 'fleece-330-hoodie', 'Underdawg Pullover Fleece 330', 'Outerwear', 'Cotton Fleece 330 gsm, Tanpa Tali Tudung', 330, 165000, '[{"name":"Hitam Pekat","hex":"#181715"},{"name":"Abu Misty Tua","hex":"#585754"},{"name":"Hijau Botol","hex":"#244235"}]', '["M","L","XL","XXL"]', 'Sweater bertudung dengan bagian dalam lembut dan permukaan luar rata untuk hasil cetak tajam.', 1);

-- Seed Data: Pricing Rules
INSERT INTO `pricing_rules` (`rule_key`, `rule_label`, `rule_type`, `amount`, `description`) VALUES
('method_polos', 'Tanpa Sablon (Kaos Polos)', 'print_method', 0, 'Hanya harga bahan kaos polos tanpa cetak'),
('method_dtf', 'DTF Film Transfer (Full Color)', 'print_method', 25000, 'Cetak full color detail tinggi dengan tinta pigmen dan hotmelt powder'),
('method_plastisol', 'Plastisol Screenprint (Manual)', 'print_method', 35000, 'Sablon manual tinta berbasis minyak untuk daya tahan cuci jangka panjang'),
('method_polyflex', 'Polyflex PU Cutting (1-2 Warna)', 'print_method', 22000, 'Potongan vinyl elastis presisi untuk nomor punggung atau tipografi solid'),
('size_dada', 'Logo Dada (Maks. 10 x 10 cm)', 'print_size', 0, 'Area cetak ringkas di dada kiri atau tengah'),
('size_a4', 'Area Standar A4 (21 x 29 cm)', 'print_size', 10000, 'Area cetak punggung atau dada ukuran standar'),
('size_a3', 'Area Besar A3 (29 x 42 cm)', 'print_size', 20000, 'Area cetak bidang lebar untuk ilustrasi utama'),
('size_duo', 'Depan + Belakang (A4 + Logo Dada)', 'print_size', 28000, 'Kombinasi cetak dua sisi dalam satu pakaian'),
('shirt_xxl', 'Tambahan Ukuran XXL', 'size_surcharge', 10000, 'Penyesuaian pemakaian kain untuk ukuran XXL'),
('shipping_flat', 'Ongkos Kirim Reguler Flat', 'shipping', 18000, 'Tarif pengiriman standar domestik');

-- Seed Data: Sample Order for Tracking Demo
INSERT INTO `orders` (`id`, `order_code`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `shipping_address`, `notes`, `subtotal`, `shipping_cost`, `total_amount`, `status`, `courier`, `tracking_number`) VALUES
(1, 'UDW-2026-0001', NULL, 'Raka Pratama', 'raka@contoh.id', '081298765432', 'Jl. Melati No. 8, Mataram, NTB', 'Pastikan posisi cetak A4 turun 7 cm dari kerah.', 206000, 18000, 224000, 'proses_cetak', 'JNE Reguler', '');

INSERT INTO `order_items` (`order_id`, `product_id`, `item_title`, `shirt_color`, `shirt_size`, `print_method`, `print_size`, `quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 'Underdawg Core Combed 24s - Desain Studio', '#181715', 'L', 'DTF', 'A4', 2, 103000, 206000);

INSERT INTO `order_logs` (`order_id`, `status`, `note`) VALUES
(1, 'menunggu_pembayaran', 'Pesanan dibuat melalui studio online.'),
(1, 'verifikasi_desain', 'File artwork 300 DPI lolos pengecekan garis potong dan resolusi.'),
(1, 'proses_cetak', 'Masuk meja produksi cetak DTF dan heat-press suhu 160C.');
