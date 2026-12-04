<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$pdo = get_pdo();

$projectsSql = "
    SELECT
        p.id, p.title, COALESCE(NULLIF(p.short_title, ''), p.title) AS short_title,
        p.category, p.description, p.target_amount, p.status,
        COALESCE(p.implementation_stage, 1) AS implementation_stage,
        COALESCE(c.total_pledged, 0) AS total_pledged,
        COALESCE(c.total_paid, 0) AS total_paid,
        COALESCE(c.total_due, 0) AS total_due,
        COALESCE(c.contributors_count, 0) AS contributors_count
    FROM projects p
    LEFT JOIN (
        SELECT
            project_id,
            SUM(amount) AS total_pledged,
            SUM(CASE WHEN status = 'জমা' THEN amount ELSE 0 END) AS total_paid,
            SUM(CASE WHEN status = 'বকেয়া' THEN amount ELSE 0 END) AS total_due,
            COUNT(*) AS contributors_count
        FROM contributions
        WHERE approval_status = 'অনুমোদিত'
        GROUP BY project_id
    ) c ON c.project_id = p.id
    ORDER BY p.id ASC
";
$projectsRaw = $pdo->query($projectsSql)->fetchAll();

$projects = [];
$totalTarget = 0.0;
foreach ($projectsRaw as $p) {
    $target = (float)$p['target_amount'];
    $totalTarget += $target;
    $paid = (float)$p['total_paid'];
    $pct = $target > 0 ? min(100, ($paid / $target) * 100) : 0;
    $pctLabel = ($pct > 0 && $pct < 1) ? number_format($pct, 1) : (string)round($pct);
    $projects[] = [
        'id' => (int)$p['id'],
        'title' => $p['title'],
        'short_title' => $p['short_title'],
        'paid' => $paid,
        'pct' => $pct,
        'pct_decimals' => ($pct > 0 && $pct < 1) ? 1 : 0,
        'pct_width' => $pct > 0 ? max(4.5, round($pct, 2)) : 0,
        'pct_label' => bn_digits($pctLabel),
        'target_fmt' => format_taka($target),
        'paid_fmt' => format_taka($paid),
        'due_fmt' => format_taka($p['total_due']),
        'count_bn' => bn_digits($p['contributors_count']),
        'implementation_stage' => max(1, min(4, (int)($p['implementation_stage'] ?? 1))),
    ];
}

$summary = $pdo->query("
    SELECT
        COUNT(*) AS total_count,
        SUM(CASE WHEN status = 'জমা' THEN 1 ELSE 0 END) AS paid_count,
        SUM(CASE WHEN status = 'বকেয়া' THEN 1 ELSE 0 END) AS due_count,
        COALESCE(SUM(amount), 0) AS total_pledged,
        COALESCE(SUM(CASE WHEN status = 'জমা' THEN amount ELSE 0 END), 0) AS total_paid,
        COALESCE(SUM(CASE WHEN status = 'বকেয়া' THEN amount ELSE 0 END), 0) AS total_due
    FROM contributions
    WHERE approval_status = 'অনুমোদিত'
")->fetch() ?: [];

$totalExpense = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses")->fetchColumn();
$totalPaid = (float)($summary['total_paid'] ?? 0);
$totalDue = (float)($summary['total_due'] ?? 0);
$totalPledged = (float)($summary['total_pledged'] ?? 0);
$netBalance = $totalPaid - $totalExpense;
$totalCount = (int)($summary['total_count'] ?? 0);
$paidCount = (int)($summary['paid_count'] ?? 0);
$dueCount = (int)($summary['due_count'] ?? 0);

$sortSeed = (string)(isset($_GET['seed']) ? (int)$_GET['seed'] : (int)floor(time() / 600));
$rowsStmt = $pdo->prepare("
    SELECT
        c.id, c.project_id, c.serial_no, c.member_name, c.amount, c.status, c.paid_date,
        COALESCE(NULLIF(p.short_title, ''), p.title) AS project_short
    FROM contributions c
    INNER JOIN projects p ON p.id = c.project_id
    WHERE c.approval_status = 'অনুমোদিত'
    ORDER BY c.amount DESC, (c.status = 'জমা') DESC, MD5(CONCAT(:seed, '-', c.id)) ASC
");
$rowsStmt->execute([':seed' => $sortSeed]);
$rows = $rowsStmt->fetchAll();

$newIds = $pdo->query("
    SELECT id FROM contributions
    WHERE approval_status = 'অনুমোদিত'
      AND id > 35
      AND created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)
    ORDER BY id DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_COLUMN);
$newIdMap = array_flip(array_map('intval', $newIds));

$items = [];
foreach ($rows as $idx => $r) {
    $serial = $idx + 1;
    $items[] = [
        'id' => (int)$r['id'],
        'project_id' => (int)$r['project_id'],
        'project_short' => $r['project_short'],
        'serial_bn' => bn_digits($serial),
        'name' => $r['member_name'],
        'name_lower' => mb_strtolower($r['member_name'], 'UTF-8'),
        'amount' => (float)$r['amount'],
        'amount_fmt' => format_taka($r['amount']),
        'status' => $r['status'],
        'date_bn' => format_bn_date($r['paid_date']),
        'is_new' => isset($newIdMap[(int)$r['id']]),
    ];
}

$heroPct = $totalTarget > 0 ? min(100, ($totalPaid / $totalTarget) * 100) : 0;

$payload = [
    'summary' => [
        'total_count' => $totalCount,
        'paid_count' => $paidCount,
        'due_count' => $dueCount,
        'total_pledged' => $totalPledged,
        'total_paid' => $totalPaid,
        'total_due' => $totalDue,
        'total_expense' => $totalExpense,
        'net_balance' => $netBalance,
        'total_target' => $totalTarget,
        'hero_pct' => $heroPct,
        'hero_pct_decimals' => ($heroPct > 0 && $heroPct < 1) ? 1 : 0,
        'hero_pct_width' => $heroPct > 0 ? max(4.5, round($heroPct, 2)) : 0,
        'hero_is_warning' => $heroPct < 35,
        'hero_tier' => $heroPct >= 70 ? 'success' : ($heroPct >= 35 ? 'progress' : 'warning'),
        'total_target_fmt' => format_taka($totalTarget),
        'total_count_bn' => bn_digits($totalCount),
        'paid_count_bn' => bn_digits($paidCount),
        'due_count_bn' => bn_digits($dueCount),
        'total_pledged_fmt' => format_taka($totalPledged),
        'total_paid_fmt' => format_taka($totalPaid),
        'total_due_fmt' => format_taka($totalDue),
        'total_expense_fmt' => format_taka($totalExpense),
        'net_balance_fmt' => format_taka($netBalance),
    ],
    'projects' => $projects,
    'items' => $items,
];

$payload['version'] = md5(json_encode($payload, JSON_UNESCAPED_UNICODE));
echo json_encode($payload, JSON_UNESCAPED_UNICODE);
