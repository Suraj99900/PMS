-- ============================================================
-- PharmaFlow PMS — Database Schema
-- Database: app_pms
-- ============================================================

CREATE DATABASE IF NOT EXISTS `app_pms` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `app_pms`;

-- ─── Users ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(150) NOT NULL,
    `email`         VARCHAR(150) NOT NULL UNIQUE,
    `username`      VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role`          ENUM('admin','pharmacist','manager','viewer') NOT NULL DEFAULT 'pharmacist',
    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
    `last_login`    DATETIME NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_username` (`username`),
    INDEX `idx_email` (`email`)
) ENGINE=InnoDB;

-- ─── Medicines / Drug Master ───────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_medicines` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`              VARCHAR(200) NOT NULL,
    `generic_name`      VARCHAR(200) NULL,
    `brand_name`        VARCHAR(200) NULL,
    `category`          VARCHAR(100) NULL,
    `sub_category`      VARCHAR(100) NULL,
    `dosage_form`       VARCHAR(100) NULL,   -- Tablet, Capsule, Syrup, etc.
    `strength`          VARCHAR(100) NULL,   -- 500mg, 250ml, etc.
    `manufacturer`      VARCHAR(200) NULL,
    `hsn_code`          VARCHAR(30)  NULL,
    `unit`              VARCHAR(50)  NOT NULL DEFAULT 'Nos',
    `purchase_rate`     DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
    `selling_rate`      DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
    `gst_percent`       DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    `min_stock_level`   INT NOT NULL DEFAULT 0,
    `max_stock_level`   INT NOT NULL DEFAULT 0,
    `reorder_level`     INT NOT NULL DEFAULT 0,
    `is_schedule_h`     TINYINT(1) NOT NULL DEFAULT 0,
    `is_narcotic`       TINYINT(1) NOT NULL DEFAULT 0,
    `requires_prescription` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active`         TINYINT(1) NOT NULL DEFAULT 1,
    `created_by`        INT UNSIGNED NULL,
    `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_name` (`name`),
    INDEX `idx_category` (`category`),
    INDEX `idx_generic` (`generic_name`)
) ENGINE=InnoDB;

-- ─── Inventory / Stock ────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_stock` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `medicine_id`   INT UNSIGNED NOT NULL,
    `batch_no`      VARCHAR(100) NOT NULL,
    `expiry_date`   DATE NOT NULL,
    `quantity`      INT NOT NULL DEFAULT 0,
    `purchase_rate` DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
    `selling_rate`  DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
    `vendor_id`     INT UNSIGNED NULL,
    `po_id`         INT UNSIGNED NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_medicine` (`medicine_id`),
    INDEX `idx_batch` (`batch_no`),
    INDEX `idx_expiry` (`expiry_date`),
    CONSTRAINT `fk_stock_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `pms_medicines` (`id`)
) ENGINE=InnoDB;

-- ─── Vendors / Suppliers ──────────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_vendors` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(200) NOT NULL,
    `contact_person` VARCHAR(150) NULL,
    `phone`         VARCHAR(20)  NULL,
    `email`         VARCHAR(150) NULL,
    `address`       TEXT NULL,
    `gst_no`        VARCHAR(50)  NULL,
    `dl_no`         VARCHAR(100) NULL,   -- Drug License
    `bank_details`  TEXT NULL,           -- Bank details
    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB;

-- ─── Settings ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_settings` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key`   VARCHAR(100) NOT NULL UNIQUE,
    `setting_value` TEXT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB;


-- ─── Purchase Orders ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_purchase_orders` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `po_number`     VARCHAR(50)  NOT NULL UNIQUE,
    `vendor_id`     INT UNSIGNED NOT NULL,
    `order_date`    DATE NOT NULL,
    `expected_date` DATE NULL,
    `status`        ENUM('draft','sent','partial','received','cancelled') NOT NULL DEFAULT 'draft',
    `total_amount`  DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
    `notes`         TEXT NULL,
    `created_by`    INT UNSIGNED NOT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_vendor` (`vendor_id`),
    INDEX `idx_status` (`status`),
    CONSTRAINT `fk_po_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `pms_vendors` (`id`)
) ENGINE=InnoDB;

-- ─── PO Items ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_po_items` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `po_id`         INT UNSIGNED NOT NULL,
    `medicine_id`   INT UNSIGNED NOT NULL,
    `quantity`      INT NOT NULL DEFAULT 0,
    `received_qty`  INT NOT NULL DEFAULT 0,
    `unit_rate`     DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
    `gst_percent`   DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    `total`         DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
    PRIMARY KEY (`id`),
    INDEX `idx_po` (`po_id`),
    CONSTRAINT `fk_poi_po`  FOREIGN KEY (`po_id`)       REFERENCES `pms_purchase_orders` (`id`),
    CONSTRAINT `fk_poi_med` FOREIGN KEY (`medicine_id`) REFERENCES `pms_medicines` (`id`)
) ENGINE=InnoDB;

-- ─── Patients (lightweight) ───────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_patients` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uhid`          VARCHAR(50)  NULL,
    `name`          VARCHAR(200) NOT NULL,
    `age`           TINYINT UNSIGNED NULL,
    `gender`        ENUM('M','F','O') NOT NULL DEFAULT 'M',
    `phone`         VARCHAR(20)  NULL,
    `address`       TEXT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_uhid` (`uhid`),
    INDEX `idx_phone` (`phone`)
) ENGINE=InnoDB;

-- ─── Dispense / Billing ───────────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_dispense` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `bill_no`       VARCHAR(50)  NOT NULL UNIQUE,
    `patient_id`    INT UNSIGNED NULL,
    `patient_name`  VARCHAR(200) NULL,  -- for walk-in
    `doctor_name`   VARCHAR(200) NULL,
    `dispense_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `sub_total`     DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
    `discount`      DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
    `tax_total`     DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
    `grand_total`   DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
    `payment_mode`  ENUM('cash','card','upi','credit','insurance') NOT NULL DEFAULT 'cash',
    `status`        ENUM('pending','completed','cancelled','refunded') NOT NULL DEFAULT 'completed',
    `notes`         TEXT NULL,
    `created_by`    INT UNSIGNED NOT NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_bill_no` (`bill_no`),
    INDEX `idx_date` (`dispense_date`),
    INDEX `idx_patient` (`patient_id`)
) ENGINE=InnoDB;

-- ─── Dispense Items ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_dispense_items` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `dispense_id`   INT UNSIGNED NOT NULL,
    `medicine_id`   INT UNSIGNED NOT NULL,
    `stock_id`      INT UNSIGNED NULL,
    `batch_no`      VARCHAR(100) NULL,
    `expiry_date`   DATE NULL,
    `quantity`      INT NOT NULL DEFAULT 1,
    `unit_rate`     DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
    `discount_pct`  DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    `gst_percent`   DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    `total`         DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
    PRIMARY KEY (`id`),
    INDEX `idx_dispense` (`dispense_id`),
    CONSTRAINT `fk_di_dispense` FOREIGN KEY (`dispense_id`) REFERENCES `pms_dispense` (`id`),
    CONSTRAINT `fk_di_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `pms_medicines` (`id`)
) ENGINE=InnoDB;

-- ─── Audit Log ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pms_audit_log` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NULL,
    `action`        VARCHAR(100) NOT NULL,
    `module`        VARCHAR(100) NOT NULL,
    `record_id`     INT UNSIGNED NULL,
    `details`       TEXT NULL,
    `ip_address`    VARCHAR(45)  NULL,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user` (`user_id`),
    INDEX `idx_module` (`module`)
) ENGINE=InnoDB;

-- ─── Seed: default admin user ─────────────────────────────
-- password: Admin@123 (bcrypt)
INSERT IGNORE INTO `pms_users` (`name`, `email`, `username`, `password_hash`, `role`) VALUES
('PMS Admin', 'admin@pharmaflow.local', 'admin', '$2y$12$VwHR4mA7hZ2kNp3jQ5t.PumgBJq7t3aIzv0/GKbT0SbHl.jCmU5Ni', 'admin');
