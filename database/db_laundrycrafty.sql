-- ============================================================================
-- LaundryCrafty - Laundry Management System
-- Database Schema & Initial Service Seed
-- Engine: MySQL 8.x / MariaDB 10.4+ (InnoDB, utf8mb4)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `db_laundrycrafty`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `db_laundrycrafty`;

-- ----------------------------------------------------------------------------
-- 1. Tabel users
-- Akun awal admin dan kasir dibuat melalui setup.php menggunakan password_hash()
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id_user` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'kasir') NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_user`),
    UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel pelanggan
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pelanggan` (
    `id_pelanggan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama` VARCHAR(100) NOT NULL,
    `alamat` TEXT NULL,
    `no_hp` VARCHAR(20) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_pelanggan`),
    UNIQUE KEY `uq_pelanggan_no_hp` (`no_hp`),
    KEY `idx_pelanggan_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel layanan
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `layanan` (
    `id_layanan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_layanan` VARCHAR(100) NOT NULL,
    `harga_per_kg` DECIMAL(12,2) NOT NULL,
    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_layanan`),
    UNIQUE KEY `uq_layanan_nama` (`nama_layanan`),
    KEY `idx_layanan_status` (`status_aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel transaksi
-- Menyimpan snapshot harga_per_kg agar perubahan tarif layanan tidak mengubah histori
-- Menggunakan ON DELETE RESTRICT untuk melindungi integritas histori transaksi
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transaksi` (
    `id_transaksi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_nota` VARCHAR(30) NOT NULL,
    `id_pelanggan` INT UNSIGNED NOT NULL,
    `id_layanan` INT UNSIGNED NOT NULL,
    `berat` DECIMAL(8,2) NOT NULL,
    `harga_per_kg` DECIMAL(12,2) NOT NULL,
    `total_harga` DECIMAL(14,2) NOT NULL,
    `tanggal_masuk` DATE NOT NULL,
    `tanggal_selesai` DATE NOT NULL,
    `status` ENUM('Proses', 'Selesai', 'Sudah Diambil') NOT NULL DEFAULT 'Proses',
    `id_user` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_transaksi`),
    UNIQUE KEY `uq_transaksi_kode_nota` (`kode_nota`),
    KEY `idx_transaksi_tanggal_masuk` (`tanggal_masuk`),
    KEY `idx_transaksi_status` (`status`),
    KEY `idx_transaksi_pelanggan` (`id_pelanggan`),
    KEY `idx_transaksi_layanan` (`id_layanan`),
    KEY `idx_transaksi_user` (`id_user`),
    CONSTRAINT `fk_transaksi_pelanggan`
        FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_transaksi_layanan`
        FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_transaksi_user`
        FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Seed Data Layanan Awal
-- ----------------------------------------------------------------------------
INSERT INTO `layanan` (`nama_layanan`, `harga_per_kg`, `status_aktif`)
VALUES
    ('Cuci Kering', 5000.00, 1),
    ('Cuci Setrika', 7000.00, 1),
    ('Express', 12000.00, 1)
ON DUPLICATE KEY UPDATE
    `nama_layanan` = VALUES(`nama_layanan`);
