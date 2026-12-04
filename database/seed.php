<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

// Connect without dbname first so we can create database if missing
$rootPdo = new PDO(
    sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT),
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$schemaSql = file_get_contents(__DIR__ . '/schema.sql');
if ($schemaSql === false) {
    throw new RuntimeException('Unable to read schema.sql');
}
$rootPdo->exec($schemaSql);

$pdo = get_pdo();

// Seed default admin if none exists
$adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
if ($adminCount === 0) {
    $stmt = $pdo->prepare('INSERT INTO admins (username, full_name, password_hash) VALUES (:u, :f, :p)');
    $stmt->execute([
        ':u' => 'admin',
        ':f' => 'মাইনুল ইসলাম (অ্যাডমিন)',
        ':p' => password_hash('modhupur2026', PASSWORD_DEFAULT),
    ]);
}

// Seed default site settings
$settings = [
    'area_name' => 'মধুপুর দক্ষিণপাড়া, পাবনা',
    'site_title' => 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল',
    'site_subtitle' => 'এলাকার সার্বিক উন্নয়ন কর্মকাণ্ডে স্বচ্ছ তহবিল ব্যবস্থাপনা',
    'payment_info' => 'বিকাশ / নগদ (পার্সোনাল): অনুগ্রহ করে তহবিল সংগ্রাহকের নম্বরে সেন্ড মানি করে নিচের ফর্মে ট্রানজ্যাকশন আইডি দিন।',
    'auto_approve_online' => '0',
];
$setStmt = $pdo->prepare('INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (:k, :v)');
foreach ($settings as $k => $v) {
    $setStmt->execute([':k' => $k, ':v' => $v]);
}

// Seed default project if none exists
$projectId = (int)$pdo->query('SELECT id FROM projects ORDER BY id ASC LIMIT 1')->fetchColumn();
if ($projectId === 0) {
    $projStmt = $pdo->prepare(
        'INSERT INTO projects (title, short_title, category, description, target_amount, status) VALUES (:t, :st, :c, :d, :target, :s)'
    );
    $projStmt->execute([
        ':t' => 'রাস্তায় সিসি ক্যামেরা স্থাপন প্রকল্প',
        ':st' => 'সিসি ক্যামেরা',
        ':c' => 'নিরাপত্তা ও সিসি ক্যামেরা',
        ':d' => 'মধুপুর দক্ষিণপাড়া, পাবনা এলাকার গুরুত্বপূর্ণ রাস্তা ও মোড়গুলোতে সিসি ক্যামেরা স্থাপন এবং রক্ষণাবেক্ষণ কার্যক্রম।',
        ':target' => 250000.00,
        ':s' => 'চলমান',
    ]);
    $projectId = (int)$pdo->lastInsertId();
}

// Seed initial Excel entries if contributions table is empty
$contribCount = (int)$pdo->query('SELECT COUNT(*) FROM contributions')->fetchColumn();
if ($contribCount === 0) {
    $json = file_get_contents(__DIR__ . '/initial_data.json');
    $rows = json_decode($json ?: '[]', true, 512, JSON_THROW_ON_ERROR);

    $ins = $pdo->prepare(
        'INSERT INTO contributions (project_id, serial_no, member_name, amount, status, paid_date)
         VALUES (:pid, :serial, :name, :amount, :status, :paid_date)'
    );
    $today = date('Y-m-d');
    foreach ($rows as $row) {
        $status = ($row['status'] === 'জমা') ? 'জমা' : 'বকেয়া';
        $ins->execute([
            ':pid' => $projectId,
            ':serial' => (int)$row['serial'],
            ':name' => (string)$row['name'],
            ':amount' => (float)$row['amount'],
            ':status' => $status,
            ':paid_date' => $status === 'জমা' ? $today : null,
        ]);
    }
    echo "Seeded " . count($rows) . " contributions into project #$projectId.\n";
} else {
    echo "Contributions already seeded ($contribCount rows).\n";
}
