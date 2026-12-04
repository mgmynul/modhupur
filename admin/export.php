<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$pdo = get_pdo();
$rows = $pdo->query("
    SELECT c.serial_no, c.member_name, p.title AS project_title, c.amount, c.status, c.paid_date, c.phone, c.note
    FROM contributions c
    INNER JOIN projects p ON p.id = c.project_id
    ORDER BY c.serial_no ASC, c.id ASC
")->fetchAll();

$filename = 'modhupur_contributions_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'wb');
// UTF-8 BOM so Microsoft Excel renders Bengali characters cleanly
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['ক্রমিক নং', 'নাম', 'প্রজেক্ট', 'টাকার পরিমাণ', 'অবস্থা', 'জমার তারিখ', 'মোবাইল', 'মন্তব্য']);

foreach ($rows as $row) {
    fputcsv($out, [
        $row['serial_no'],
        $row['member_name'],
        $row['project_title'],
        (int)$row['amount'],
        $row['status'],
        $row['paid_date'] ?? '',
        $row['phone'] ?? '',
        $row['note'] ?? '',
    ]);
}
fclose($out);
exit;
