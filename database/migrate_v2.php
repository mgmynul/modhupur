<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$pdo = get_pdo();

// 1. Add short_title to projects if missing
$colsProj = $pdo->query("SHOW COLUMNS FROM projects LIKE 'short_title'")->fetchAll();
if (empty($colsProj)) {
    $pdo->exec("ALTER TABLE projects ADD COLUMN `short_title` VARCHAR(60) NULL AFTER `title`");
}
$pdo->exec("UPDATE projects SET short_title = 'সিসি ক্যামেরা' WHERE id = 1 AND (short_title IS NULL OR short_title = '')");

// 2. Add online contribution & approval columns to contributions if missing
$colsContrib = $pdo->query("SHOW COLUMNS FROM contributions")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('payment_method', $colsContrib, true)) {
    $pdo->exec("ALTER TABLE contributions ADD COLUMN `payment_method` VARCHAR(40) NULL AFTER `note`");
}
if (!in_array('trx_id', $colsContrib, true)) {
    $pdo->exec("ALTER TABLE contributions ADD COLUMN `trx_id` VARCHAR(80) NULL AFTER `payment_method`");
}
if (!in_array('source', $colsContrib, true)) {
    $pdo->exec("ALTER TABLE contributions ADD COLUMN `source` ENUM('admin', 'online') NOT NULL DEFAULT 'admin' AFTER `trx_id`");
}
if (!in_array('approval_status', $colsContrib, true)) {
    $pdo->exec("ALTER TABLE contributions ADD COLUMN `approval_status` ENUM('অনুমোদিত', 'অপেক্ষমাণ', 'বাতিল') NOT NULL DEFAULT 'অনুমোদিত' AFTER `source`");
}

// 3. Ensure site_settings has updated title/subtitle & online payment info
$setStmt = $pdo->prepare(
    'INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v)
     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
);
$setStmt->execute([':k' => 'site_title', ':v' => 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল']);
$setStmt->execute([':k' => 'site_subtitle', ':v' => 'এলাকার সার্বিক উন্নয়ন কর্মকাণ্ডে স্বচ্ছ তহবিল ব্যবস্থাপনা']);

$insIgnore = $pdo->prepare('INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (:k, :v)');
$insIgnore->execute([':k' => 'payment_info', ':v' => 'বিকাশ মার্চেন্ট পেমেন্টের মাধ্যমে সরাসরি জমা দিতে পারবেন অথবা পরে জমার জন্য তালিকাভুক্ত হতে পারবেন।']);
$insIgnore->execute([':k' => 'auto_approve_online', ':v' => '0']);

// 4. Create bkash_transactions table if missing
$pdo->exec("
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

echo "Migration v2 completed.\n";
