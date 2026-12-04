CREATE DATABASE IF NOT EXISTS `modhupur_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `modhupur_db`;

CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `full_name` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `projects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `short_title` VARCHAR(60) NULL,
  `category` VARCHAR(80) NOT NULL DEFAULT 'উন্নয়ন কর্মকাণ্ড',
  `description` TEXT NULL,
  `target_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('চলমান', 'সম্পন্ন', 'পরিকল্পিত') NOT NULL DEFAULT 'চলমান',
  `implementation_stage` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contributions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `serial_no` INT UNSIGNED NOT NULL DEFAULT 0,
  `member_name` VARCHAR(180) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('জমা', 'বকেয়া') NOT NULL DEFAULT 'বকেয়া',
  `phone` VARCHAR(30) NULL,
  `note` VARCHAR(255) NULL,
  `payment_method` VARCHAR(40) NULL,
  `trx_id` VARCHAR(80) NULL,
  `source` ENUM('admin', 'online') NOT NULL DEFAULT 'admin',
  `approval_status` ENUM('অনুমোদিত', 'অপেক্ষমাণ', 'বাতিল') NOT NULL DEFAULT 'অনুমোদিত',
  `paid_date` DATE NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_project_status` (`project_id`, `status`),
  KEY `idx_approval_status` (`approval_status`),
  CONSTRAINT `fk_contributions_project`
    FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expenses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `expense_date` DATE NOT NULL,
  `note` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_expense_project` (`project_id`),
  CONSTRAINT `fk_expenses_project`
    FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bkash_transactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_id` VARCHAR(120) NULL,
  `invoice_number` VARCHAR(100) NOT NULL,
  `project_id` INT UNSIGNED NOT NULL,
  `member_name` VARCHAR(180) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `note` VARCHAR(255) NULL,
  `trx_id` VARCHAR(80) NULL,
  `customer_msisdn` VARCHAR(30) NULL,
  `status` ENUM('Initiated', 'Completed', 'Failed', 'Cancelled') NOT NULL DEFAULT 'Initiated',
  `error_code` VARCHAR(40) NULL,
  `error_message` VARCHAR(255) NULL,
  `contribution_id` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_payment_id` (`payment_id`),
  KEY `idx_invoice` (`invoice_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
