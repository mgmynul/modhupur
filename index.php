<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_pdo();
$settings = get_site_settings($pdo);

$projectsSql = "
    SELECT
        p.*,
        COALESCE(c.total_paid, 0) AS total_paid
    FROM projects p
    LEFT JOIN (
        SELECT
            project_id,
            SUM(CASE WHEN status = 'জমা' THEN amount ELSE 0 END) AS total_paid
        FROM contributions
        WHERE approval_status = 'অনুমোদিত'
        GROUP BY project_id
    ) c ON c.project_id = p.id
    ORDER BY p.id ASC
";
$projects = $pdo->query($projectsSql)->fetchAll();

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

$totalTarget = 0.0;
foreach ($projects as $pr) {
    $totalTarget += (float)$pr['target_amount'];
}
$heroPct = $totalTarget > 0 ? min(100, ($totalPaid / $totalTarget) * 100) : 0;
$heroPctLabel = ($heroPct > 0 && $heroPct < 1) ? number_format($heroPct, 1) : (string)round($heroPct);

$sortSeed = (string)random_int(100000, 999999);
$contribStmt = $pdo->prepare("
    SELECT
        c.id, c.project_id, c.serial_no, c.member_name, c.amount, c.status, c.paid_date,
        c.created_at,
        COALESCE(NULLIF(p.short_title, ''), p.title) AS project_short
    FROM contributions c
    INNER JOIN projects p ON p.id = c.project_id
    WHERE c.approval_status = 'অনুমোদিত'
    ORDER BY c.amount DESC, (c.status = 'জমা') DESC, MD5(CONCAT(:seed, '-', c.id)) ASC
");
$contribStmt->execute([':seed' => $sortSeed]);
$contributions = $contribStmt->fetchAll();

$newIds = $pdo->query("
    SELECT id FROM contributions
    WHERE approval_status = 'অনুমোদিত'
      AND id > 35
      AND created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)
    ORDER BY id DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_COLUMN);
$newIdMap = array_flip(array_map('intval', $newIds));

$primaryProjectTitle = !empty($projects) ? (string)$projects[0]['title'] : 'এলাকার সার্বিক উন্নয়ন কর্মকাণ্ড';
$ogVersion = md5($totalPaid . '|' . $totalPledged . '|' . $totalDue . '|' . $totalCount . '|' . $primaryProjectTitle);
$ogTitle = ($settings['site_title'] ?? 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল') . ' — ' . $primaryProjectTitle;
$ogDesc = sprintf(
    'সর্বমোট অংশগ্রহণকারী: %s জন | সর্বমোট তালিকাভুক্ত তহবিল: %s (জমা: %s) | লক্ষ্যমাত্রা: %s। আসুন, এলাকার নিরাপত্তা ও উন্নয়নে আপনিও অংশগ্রহণ করুন!',
    bn_digits($totalCount),
    format_taka($totalPledged),
    format_taka($totalPaid),
    format_taka($totalTarget)
);
$ogImageUrl = absolute_url('og-image.php?v=' . $ogVersion);

$extraHeadHtml = '
  <meta name="description" content="' . e($ogDesc) . '">
  <meta property="og:site_name" content="' . e($settings['site_title'] ?? 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল') . '">
  <meta property="og:locale" content="bn_BD">
  <meta property="og:type" content="website">
  <meta property="og:title" content="' . e($ogTitle) . '">
  <meta property="og:description" content="' . e($ogDesc) . '">
  <meta property="og:url" content="' . e(absolute_url()) . '">
  <meta property="og:image" content="' . e($ogImageUrl) . '">
  <meta property="og:image:secure_url" content="' . e($ogImageUrl) . '">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="' . e($ogTitle) . '">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="' . e($ogTitle) . '">
  <meta name="twitter:description" content="' . e($ogDesc) . '">
  <meta name="twitter:image" content="' . e($ogImageUrl) . '">
';

$pageTitle = $settings['site_title'];
$activeNav = 'home';
require __DIR__ . '/includes/public_header.php';
?>

<div class="page-watermarks" id="pageWatermarks" aria-hidden="true"></div>

<section class="hero">
  <div class="hero-pattern"></div>
  <svg class="hero-ornament" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="100" cy="100" r="90" stroke="white" stroke-width="1.4" stroke-dasharray="6 5"/>
    <circle cx="100" cy="100" r="82" stroke="white" stroke-width="1.2"/>
    <rect x="44" y="44" width="112" height="112" rx="4" stroke="white" stroke-width="1.5"/>
    <rect x="44" y="44" width="112" height="112" rx="4" stroke="white" stroke-width="1.5" transform="rotate(45 100 100)"/>
    <circle cx="100" cy="100" r="46" stroke="white" stroke-width="1.3" stroke-dasharray="4 4"/>
    <rect x="70" y="70" width="60" height="60" rx="2" stroke="white" stroke-width="1.2"/>
    <rect x="70" y="70" width="60" height="60" rx="2" stroke="white" stroke-width="1.2" transform="rotate(45 100 100)"/>
    <circle cx="100" cy="100" r="14" stroke="white" stroke-width="1.4"/>
    <circle cx="100" cy="100" r="5" fill="white"/>
  </svg>
  <svg class="hero-ornament-left" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="100" cy="100" r="86" stroke="white" stroke-width="1.4" stroke-dasharray="5 5"/>
    <rect x="46" y="46" width="108" height="108" rx="4" stroke="white" stroke-width="1.4"/>
    <rect x="46" y="46" width="108" height="108" rx="4" stroke="white" stroke-width="1.4" transform="rotate(45 100 100)"/>
    <circle cx="100" cy="100" r="34" stroke="white" stroke-width="1.3"/>
    <circle cx="100" cy="100" r="6" fill="white"/>
  </svg>
  <div class="container hero-layout">
    <div class="hero-text-col">
      <h1><?= e($settings['site_title']) ?></h1>
      <p><?= e($settings['site_subtitle']) ?></p>
      <div class="hero-actions">
        <a href="#list" class="btn btn-light">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
          তালিকা দেখুন
        </a>
        <a href="<?= e(base_url('contribute.php')) ?>" class="btn btn-vivid">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          অংশগ্রহণ করুন
        </a>
        <a href="<?= e(base_url('expenses.php')) ?>" class="btn btn-glass">ব্যয়ের হিসাব</a>
      </div>
    </div>

    <?php
      $heroTierClass = $heroPct >= 70 ? 'is-success' : ($heroPct >= 35 ? 'is-progress' : 'is-warning');
      $heroBarGradient = $heroPct >= 70
        ? 'background:linear-gradient(90deg,#10b981,#059669);'
        : ($heroPct >= 35 ? 'background:linear-gradient(90deg,#f59e0b,#ea580c);' : 'background:linear-gradient(90deg,#f59e0b,#ef4444);');
    ?>
    <div class="hero-spotlight <?= $heroTierClass ?>" id="heroSpotlight">
      <div class="spotlight-top">
        <span class="hero-spotlight-label" style="margin-bottom:0;">সর্বমোট তালিকাভুক্ত তহবিল</span>
        <span class="live-pill" id="heroLivePill"><span class="live-dot"></span>লাইভ</span>
      </div>
      <div class="hero-spotlight-amount" id="heroTotalPledged" data-count-to="<?= (float)$totalPledged ?>" data-suffix=" ৳"><?= format_taka($totalPledged) ?></div>
      <div class="spotlight-progress">
        <div style="display:flex;justify-content:space-between;font-size:.86rem;color:#475569;margin-bottom:5px;">
          <span>লক্ষ্যমাত্রা অগ্রগতি</span>
          <strong id="heroTargetText" style="color:#0f172a;"><span id="heroPctNum" data-count-to="<?= (float)$heroPct ?>" data-decimals="<?= ($heroPct > 0 && $heroPct < 1) ? 1 : 0 ?>" data-suffix="%"><?= bn_digits($heroPctLabel) ?>%</span> / <?= format_taka($totalTarget) ?></strong>
        </div>
        <div class="progress-track" style="height:10px;background:rgba(15,23,42,0.12);">
          <div class="progress-fill js-sweep-bar" id="heroProgressFill" data-target-width="<?= $heroPct > 0 ? max(4.5, round($heroPct, 2)) : 0 ?>" style="width:0%;<?= $heroBarGradient ?>"></div>
        </div>
      </div>
      <div class="warning-note" id="heroWarningNote">
        <?php if ($heroPct >= 70): ?>
          <span>✓ আলহামদুলিল্লাহ! লক্ষ্যমাত্রার ৭০%+ অর্জিত হয়েছে</span>
        <?php elseif ($heroPct >= 35): ?>
          <span>🔥 লক্ষ্যমাত্রার পথে এগিয়ে চলেছে — আরও সহায়তা দিন</span>
          <a href="<?= e(base_url('contribute.php')) ?>" style="color:#c2410c;text-decoration:underline;">অংশগ্রহণ করুন →</a>
        <?php else: ?>
          <span>⚠ লক্ষ্যমাত্রার তুলনায় সংগ্রহ এখনো কম</span>
          <a href="<?= e(base_url('contribute.php')) ?>" style="color:#b91c1c;text-decoration:underline;">অংশগ্রহণ করুন →</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section id="summary" class="stats-section">
  <div class="container">
    <div class="kpi-grid">
      <div class="kpi-card paid">
        <div class="kpi-top">
          <span class="kpi-label">মোট সংগৃহীত (জমা)</span>
          <span class="kpi-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          </span>
        </div>
        <div class="kpi-value" id="kpiTotalPaid" data-count-to="<?= (float)$totalPaid ?>" data-suffix=" ৳"><?= format_taka($totalPaid) ?></div>
        <div class="kpi-meta" id="kpiPaidMeta"><?= bn_digits($paidCount) ?> জন জমা দিয়েছেন</div>
      </div>

      <div class="kpi-card due">
        <div class="kpi-top">
          <span class="kpi-label">মোট বকেয়া</span>
          <span class="kpi-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </span>
        </div>
        <div class="kpi-value" id="kpiTotalDue" data-count-to="<?= (float)$totalDue ?>" data-suffix=" ৳"><?= format_taka($totalDue) ?></div>
        <div class="kpi-meta" id="kpiDueMeta"><?= bn_digits($dueCount) ?> জনের বকেয়া</div>
      </div>

      <div class="kpi-card balance">
        <div class="kpi-top">
          <span class="kpi-label">বর্তমান ব্যালেন্স</span>
          <span class="kpi-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
          </span>
        </div>
        <div class="kpi-value" id="kpiNetBalance" data-count-to="<?= (float)$netBalance ?>" data-suffix=" ৳"><?= format_taka($netBalance) ?></div>
        <div class="kpi-meta" id="kpiExpenseMeta">মোট ব্যয়: <?= format_taka($totalExpense) ?></div>
      </div>

      <div class="kpi-card total">
        <div class="kpi-top">
          <span class="kpi-label">অংশগ্রহণকারী</span>
          <span class="kpi-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </span>
        </div>
        <div class="kpi-value" id="kpiTotalCount" data-count-to="<?= (int)$totalCount ?>" data-suffix=" জন"><?= bn_digits($totalCount) ?> জন</div>
        <div class="kpi-meta">সর্বমোট তালিকাভুক্ত</div>
      </div>
    </div>
  </div>
</section>

<div class="alpona-divider">
  <svg width="28" height="28" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect x="9" y="9" width="22" height="22" rx="1.5" stroke="#0d9488" stroke-width="1.5" fill="#ccfbf1"/>
    <rect x="9" y="9" width="22" height="22" rx="1.5" stroke="#0d9488" stroke-width="1.5" fill="#ccfbf1" fill-opacity="0.7" transform="rotate(45 20 20)"/>
    <circle cx="20" cy="20" r="4" fill="#0f766e"/>
  </svg>
</div>

<section id="projects" class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title"><span class="section-title-accent"></span>এলাকার উন্নয়ন কর্মকাণ্ড ও প্রজেক্টসমূহ</h2>
        <p class="section-sub">প্রজেক্টের লক্ষ্যমাত্রা ও অংশগ্রহণের বিবরণ</p>
      </div>
    </div>

    <div class="projects-grid">
      <?php
        $stageNames = [
            1 => 'প্রস্তুতি ও তহবিল',
            2 => 'সরঞ্জাম সংগ্রহ',
            3 => 'ক্যামেরা স্থাপন',
            4 => 'সম্পূর্ণ চালু',
        ];
      ?>
      <?php foreach ($projects as $proj): ?>
        <?php
          $target = (float)$proj['target_amount'];
          $pPaid = (float)$proj['total_paid'];
          $pct = $target > 0 ? min(100, ($pPaid / $target) * 100) : 0;
          $pctLabel = ($pct > 0 && $pct < 1) ? number_format($pct, 1) : (string)round($pct);
          $implStage = max(1, min(4, (int)($proj['implementation_stage'] ?? 1)));
          $lineWidths = [1 => 6, 2 => 28, 3 => 52, 4 => 75];
          $stageLineWidth = $lineWidths[$implStage] ?? 6;
        ?>
        <article class="project-card" data-proj-card="<?= (int)$proj['id'] ?>">
          <div class="project-top">
            <div class="project-title-row">
              <span class="project-emblem" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
              </span>
              <h3 class="project-title"><?= e($proj['title']) ?></h3>
            </div>
            <span class="project-status-live"><span class="project-status-dot"></span><?= e($proj['status']) ?></span>
          </div>

          <div class="project-body-split">
            <?php if (!empty($proj['description'])): ?>
              <p class="project-desc"><?= e($proj['description']) ?></p>
            <?php endif; ?>

            <div class="project-highlights">
              <span class="project-chip">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                ২৪/৭ নিরাপত্তা নজরদারি
              </span>
              <span class="project-chip">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                গুরুত্বপূর্ণ মোড় ও সড়ক কভারেজ
              </span>
              <span class="project-chip">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                স্বচ্ছ ও উন্মুক্ত হিসাব
              </span>
            </div>

            <div class="project-milestones">
              <div class="milestone-head">
                <strong style="font-size:.92rem;color:var(--text);">প্রজেক্ট বাস্তবায়ন অগ্রগতি</strong>
                <span class="milestone-stage-pill js-stage-pill">ধাপ <?= bn_digits($implStage) ?>/৪ · <?= e($stageNames[$implStage]) ?></span>
              </div>

              <div class="milestone-stepper">
                <div class="milestone-line-bg"></div>
                <div class="milestone-line-fill js-stage-line" style="width:<?= (int)$stageLineWidth ?>%;"></div>
                <?php foreach ($stageNames as $stNum => $stTitle): ?>
                  <?php
                    $stepCls = $stNum < $implStage ? 'done' : ($stNum === $implStage ? 'current' : '');
                  ?>
                  <div class="milestone-step <?= $stepCls ?>" data-stage-num="<?= (int)$stNum ?>">
                    <span class="m-node"><?= $stNum < $implStage ? '✓' : bn_digits($stNum) ?></span>
                    <span><?= e($stTitle) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="project-card-actions" style="display:flex;gap:10px;flex-wrap:wrap;padding-top:2px;">
              <button type="button" class="btn btn-primary btn-sm" onclick="filterByProject('<?= (int)$proj['id'] ?>')">
                তালিকা দেখুন →
              </button>
              <a href="<?= e(base_url('contribute.php?project=' . (int)$proj['id'])) ?>" class="btn btn-vivid btn-sm">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                অংশগ্রহণ করুন
              </a>
              <a href="<?= e(base_url('expenses.php')) ?>" class="btn btn-outline btn-sm">ব্যয়ের হিসাব</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="list" class="section">
  <div class="container">
    <div class="card">
      <div class="print-only" style="margin-bottom:14px;border-bottom:2px solid #0f172a;padding-bottom:10px;">
        <h2 style="margin:0;font-size:17pt;"><?= e($settings['site_title']) ?></h2>
        <div style="font-size:10pt;color:#334155;margin-top:2px;"><?= e($settings['site_subtitle']) ?></div>
        <div style="font-size:10pt;margin-top:6px;">
          তারিখ: <strong><?= e(format_bn_date(date('Y-m-d'))) ?></strong> |
          মোট তালিকাভুক্ত: <strong><?= format_taka($totalPledged) ?></strong> |
          মোট জমা: <strong><?= format_taka($totalPaid) ?></strong> |
          মোট বকেয়া: <strong><?= format_taka($totalDue) ?></strong> |
          অংশগ্রহণকারী: <strong><?= bn_digits($totalCount) ?> জন</strong>
        </div>
      </div>

      <div class="section-header" style="margin-bottom:14px;">
        <div>
          <h2 class="section-title"><span class="section-title-accent"></span>অংশগ্রহণকারী ও বকেয়ার তালিকা</h2>
          <p class="section-sub" id="filterSummaryText">
            দেখানো হচ্ছে: <?= bn_digits(min(20, $totalCount)) ?> / <?= bn_digits($totalCount) ?> জন
          </p>
        </div>
        <div class="search-box list-search-box">
          <div class="input-icon-wrap" style="width:210px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="search" id="searchInput" class="input" placeholder="নাম খুঁজুন...">
          </div>
          <select id="projectFilter" class="select" style="width:170px;">
            <option value="all">সকল কর্মকাণ্ড</option>
            <?php foreach ($projects as $proj): ?>
              <option value="<?= (int)$proj['id'] ?>"><?= e($proj['short_title'] ?: $proj['title']) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="button" class="btn btn-outline btn-sm no-print list-print-btn" onclick="printA4List()" title="এ-ফোর (A4) কাগজে প্রিন্ট বা পিডিএফ সেভ করুন">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            <span class="print-label-full">প্রিন্ট / PDF</span>
            <span class="print-label-short">প্রিন্ট</span>
          </button>
        </div>
      </div>

      <div class="toolbar">
        <div class="segmented-control">
          <button type="button" class="pill-btn active" data-status="all" id="pillAll">সবাই (<?= bn_digits($totalCount) ?>)</button>
          <button type="button" class="pill-btn" data-status="জমা" id="pillPaid">জমা (<?= bn_digits($paidCount) ?>)</button>
          <button type="button" class="pill-btn" data-status="বকেয়া" id="pillDue">বকেয়া (<?= bn_digits($dueCount) ?>)</button>
        </div>
        <div style="font-size:.92rem;color:var(--muted);" id="filteredTotals">
          ফিল্টারকৃত মোট: <strong style="color:var(--text);"><?= format_taka($totalPledged) ?></strong>
        </div>
      </div>

      <div class="table-wrap">
        <table class="mobile-cards-table">
          <thead>
            <tr>
              <th class="text-center" style="width:70px;">ক্রমিক</th>
              <th>নাম</th>
              <th>কর্মকাণ্ড</th>
              <th class="text-right">টাকার পরিমাণ</th>
              <th class="text-center" style="width:110px;">অবস্থা</th>
              <th>তারিখ</th>
            </tr>
          </thead>
          <tbody id="contribTableBody">
            <?php if (empty($contributions)): ?>
              <tr>
                <td colspan="6" class="col-empty" style="padding:28px;color:var(--muted);">এখনো কোনো এন্ট্রি যুক্ত করা হয়নি।</td>
              </tr>
            <?php else: ?>
              <?php foreach ($contributions as $idx => $row): ?>
                <?php
                  $isPaid = $row['status'] === 'জমা';
                  $isNewEntry = isset($newIdMap[(int)$row['id']]);
                  $displaySerial = $idx + 1;
                  $bnDate = format_bn_date($row['paid_date']);
                ?>
                <tr
                  class="clickable-row print-match <?= $isPaid ? 'row-paid' : '' ?>"
                  data-id="<?= (int)$row['id'] ?>"
                  data-name="<?= e(mb_strtolower($row['member_name'], 'UTF-8')) ?>"
                  data-status="<?= e($row['status']) ?>"
                  data-project="<?= (int)$row['project_id'] ?>"
                  data-amount="<?= (float)$row['amount'] ?>"
                  data-detail='<?= e(json_encode([
                      'serial' => bn_digits($displaySerial),
                      'name' => $row['member_name'],
                      'project' => $row['project_short'],
                      'amount' => format_taka($row['amount']),
                      'status' => $row['status'],
                      'paid_date' => $bnDate,
                  ], JSON_UNESCAPED_UNICODE)) ?>'
                >
                  <td class="col-serial text-center" style="color:var(--muted);font-weight:700;"><?= bn_digits($displaySerial) ?></td>
                  <td class="col-name">
                    <span class="mobile-only" style="color:var(--muted);font-weight:700;"><?= bn_digits($displaySerial) ?>. </span>
                    <strong><?= e($row['member_name']) ?></strong><?php if ($isNewEntry): ?><sup class="new-entry-badge">নতুন</sup><?php endif; ?>
                  </td>
                  <td class="col-project">
                    <span class="short-tag"><?= e($row['project_short']) ?></span>
                  </td>
                  <td class="col-amount text-right"><strong><?= format_taka($row['amount']) ?></strong></td>
                  <td class="col-mobile-meta">
                    <?= e($row['project_short']) ?><?= $bnDate !== '—' ? ' · ' . e($bnDate) : '' ?>
                  </td>
                  <td class="col-status text-center">
                    <span class="badge <?= $isPaid ? 'badge-paid' : 'badge-due' ?>"><?= e($row['status']) ?></span>
                  </td>
                  <td class="col-date" style="color:var(--muted);font-size:.86rem;">
                    <?= e($bnDate) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div id="loadMoreWrap" class="load-more-wrap" style="display:none;">
        <button type="button" id="loadMoreBtn" class="btn btn-outline">আরও দেখুন</button>
      </div>

      <div class="print-only print-footer-row" style="margin-top:16px;font-size:9pt;color:#475569;">
        <span><?= e($settings['site_title']) ?></span>
        <span>ডেভেলপার: MG Mynul (facebook.com/mgmynul)</span>
      </div>
    </div>
  </div>
</section>

<div id="detailModal" class="modal-backdrop" onclick="if(event.target===this) closeDetailModal()">
  <div class="modal">
    <div class="modal-head">
      <h3>অংশগ্রহণকারীর বিস্তারিত তথ্য</h3>
      <button type="button" class="close-btn" onclick="closeDetailModal()">✕</button>
    </div>
    <div id="modalBody" class="detail-list"></div>
  </div>
</div>

<script>
  const INITIAL_PAGE_SIZE = 20;
  const LOAD_MORE_STEP = 10;
  let visibleLimit = INITIAL_PAGE_SIZE;
  let currentVersion = '';
  const LIVE_URL = <?= json_encode(base_url('api/live.php?seed=' . $sortSeed)) ?>;

  const searchInput = document.getElementById('searchInput');
  const projectFilter = document.getElementById('projectFilter');
  const pillButtons = document.querySelectorAll('.pill-btn');
  const tbody = document.getElementById('contribTableBody');
  const filterSummaryText = document.getElementById('filterSummaryText');
  const filteredTotals = document.getElementById('filteredTotals');
  const loadMoreWrap = document.getElementById('loadMoreWrap');
  const loadMoreBtn = document.getElementById('loadMoreBtn');
  let activeStatus = 'all';

  function toBn(num) {
    const map = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
    return String(num).replace(/\d/g, d => map[d]);
  }

  function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
  }

  function getRows() {
    return Array.from(tbody.querySelectorAll('tr.clickable-row'));
  }

  function applyFilters(resetLimit = true) {
    if (resetLimit) {
      visibleLimit = INITIAL_PAGE_SIZE;
    }
    const query = searchInput.value.trim().toLowerCase();
    const proj = projectFilter.value;
    const rows = getRows();
    const matched = [];
    let sum = 0;

    rows.forEach(row => {
      const name = row.dataset.name || '';
      const status = row.dataset.status || '';
      const project = row.dataset.project || '';
      const amount = parseFloat(row.dataset.amount || '0');

      const matchName = !query || name.includes(query);
      const matchStatus = activeStatus === 'all' || status === activeStatus;
      const matchProject = proj === 'all' || project === proj;

      if (matchName && matchStatus && matchProject) {
        matched.push(row);
        row.classList.add('print-match');
        row.classList.remove('print-hide');
        sum += amount;
      } else {
        row.style.display = 'none';
        row.classList.remove('print-match');
        row.classList.add('print-hide');
      }
    });

    const shownCount = Math.min(matched.length, visibleLimit);
    matched.forEach((row, index) => {
      row.style.display = index < visibleLimit ? '' : 'none';
    });

    const remaining = matched.length - shownCount;
    if (remaining > 0) {
      loadMoreWrap.style.display = 'flex';
      const nextBatch = Math.min(LOAD_MORE_STEP, remaining);
      loadMoreBtn.textContent = `আরও দেখুন (+${toBn(nextBatch)} জন · মোট বাকি ${toBn(remaining)} জন)`;
    } else {
      loadMoreWrap.style.display = 'none';
    }

    filterSummaryText.textContent = `দেখানো হচ্ছে: ${toBn(shownCount)} / ${toBn(matched.length)} জন`;
    filteredTotals.innerHTML = `ফিল্টারকৃত মোট: <strong style="color:var(--text);">${toBn(sum.toLocaleString('en-US'))} ৳</strong>`;
    if (typeof renderPageWatermarks === 'function') renderPageWatermarks();
  }

  function renderPageWatermarks() {
    const layer = document.getElementById('pageWatermarks');
    const mainEl = document.querySelector('.page-main');
    if (!layer || !mainEl) return;
    const heroEl = document.querySelector('.hero');
    const startY = (heroEl ? heroEl.offsetHeight : 320) + 90;
    const totalH = mainEl.scrollHeight;
    const isMobile = window.innerWidth <= 768;
    const size = isMobile ? 210 : 320;
    const cut = Math.round(size * 0.25);
    const stepY = isMobile ? 420 : 540;

    let html = '';
    for (let y = startY, idx = 0; y + size <= totalH + 60; y += stepY, idx++) {
      const sideCss = (idx % 2 === 0) ? `left:-${cut}px;` : `right:-${cut}px;`;
      html += `<div class="pw-crest" style="top:${y}px;${sideCss}width:${size}px;height:${size}px;"></div>`;
    }
    layer.innerHTML = html;
  }
  window.addEventListener('resize', renderPageWatermarks);
  document.addEventListener('DOMContentLoaded', renderPageWatermarks);

  function printA4List() {
    window.print();
  }

  function bindRowClicks() {
    getRows().forEach(row => {
      row.onclick = () => {
        const d = JSON.parse(row.dataset.detail);
        const badgeClass = d.status === 'জমা' ? 'badge-paid' : 'badge-due';
        document.getElementById('modalBody').innerHTML = `
          <div class="detail-row"><span>ক্রমিক নং</span><strong>${escapeHtml(d.serial)}</strong></div>
          <div class="detail-row"><span>অংশগ্রহণকারীর নাম</span><strong>${escapeHtml(d.name)}</strong></div>
          <div class="detail-row"><span>কর্মকাণ্ড</span><span class="short-tag">${escapeHtml(d.project)}</span></div>
          <div class="detail-row"><span>টাকার পরিমাণ</span><strong>${escapeHtml(d.amount)}</strong></div>
          <div class="detail-row"><span>অবস্থা</span><span class="badge ${badgeClass}">${escapeHtml(d.status)}</span></div>
          <div class="detail-row"><span>জমার তারিখ</span><span>${escapeHtml(d.paid_date)}</span></div>
        `;
        document.getElementById('detailModal').classList.add('open');
      };
    });
  }

  loadMoreBtn.addEventListener('click', () => {
    visibleLimit += LOAD_MORE_STEP;
    applyFilters(false);
  });

  pillButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      pillButtons.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      activeStatus = btn.dataset.status;
      applyFilters(true);
    });
  });

  searchInput.addEventListener('input', () => applyFilters(true));
  projectFilter.addEventListener('change', () => applyFilters(true));

  function filterByProject(projectId) {
    projectFilter.value = String(projectId);
    applyFilters(true);
    document.getElementById('list').scrollIntoView({ behavior: 'smooth' });
  }

  function closeDetailModal() {
    document.getElementById('detailModal').classList.remove('open');
  }

  function buildRowElement(it) {
    const tr = document.createElement('tr');
    tr.className = 'clickable-row print-match';
    tr.dataset.id = String(it.id);
    updateRowElement(tr, it, false);
    return tr;
  }

  function updateRowElement(tr, it, highlightIfChanged = true) {
    const isPaid = it.status === 'জমা';
    const detailStr = JSON.stringify({
      serial: it.serial_bn,
      name: it.name,
      project: it.project_short,
      amount: it.amount_fmt,
      status: it.status,
      paid_date: it.date_bn
    });
    const metaLine = escapeHtml(it.project_short) + (it.date_bn !== '—' ? ' · ' + escapeHtml(it.date_bn) : '');
    const changed = highlightIfChanged && (tr.dataset.detail !== detailStr);

    tr.dataset.name = it.name_lower;
    tr.dataset.status = it.status;
    tr.dataset.project = String(it.project_id);
    tr.dataset.amount = String(it.amount);
    tr.dataset.detail = detailStr;
    tr.classList.toggle('row-paid', isPaid);

    const newBadge = it.is_new ? '<sup class="new-entry-badge">নতুন</sup>' : '';
    if (!tr.children.length || changed || tr.dataset.isNew !== (it.is_new ? '1' : '0')) {
      tr.dataset.isNew = it.is_new ? '1' : '0';
      tr.innerHTML = `
        <td class="col-serial text-center" style="color:var(--muted);font-weight:700;">${escapeHtml(it.serial_bn)}</td>
        <td class="col-name"><span class="mobile-only" style="color:var(--muted);font-weight:700;">${escapeHtml(it.serial_bn)}. </span><strong>${escapeHtml(it.name)}</strong>${newBadge}</td>
        <td class="col-project"><span class="short-tag">${escapeHtml(it.project_short)}</span></td>
        <td class="col-amount text-right"><strong>${escapeHtml(it.amount_fmt)}</strong></td>
        <td class="col-mobile-meta">${metaLine}</td>
        <td class="col-status text-center"><span class="badge ${isPaid ? 'badge-paid' : 'badge-due'}">${escapeHtml(it.status)}</span></td>
        <td class="col-date" style="color:var(--muted);font-size:.86rem;">${escapeHtml(it.date_bn)}</td>
      `;
    }
    if (changed) {
      tr.classList.remove('row-flash');
      void tr.offsetWidth;
      tr.classList.add('row-flash');
    }
  }

  async function syncLiveData() {
    if (document.hidden) return;
    try {
      const res = await fetch(LIVE_URL, { cache: 'no-store' });
      if (!res.ok) return;
      const data = await res.json();
      if (!currentVersion) {
        currentVersion = data.version;
        return;
      }
      if (data.version === currentVersion) return;
      currentVersion = data.version;

      const s = data.summary;
      animateCounter(document.getElementById('heroTotalPledged'), s.total_pledged, ' ৳', 0, 750);
      animateCounter(document.getElementById('heroPctNum'), s.hero_pct, '%', s.hero_pct_decimals, 750);
      const heroBar = document.getElementById('heroProgressFill');
      if (heroBar) {
        heroBar.dataset.targetWidth = String(s.hero_pct_width);
        heroBar.style.width = `${s.hero_pct_width}%`;
        if (s.hero_tier === 'success') {
          heroBar.style.background = 'linear-gradient(90deg,#10b981,#059669)';
        } else if (s.hero_tier === 'progress') {
          heroBar.style.background = 'linear-gradient(90deg,#f59e0b,#ea580c)';
        } else {
          heroBar.style.background = 'linear-gradient(90deg,#f59e0b,#ef4444)';
        }
      }
      const spot = document.getElementById('heroSpotlight');
      if (spot) {
        spot.classList.remove('is-warning', 'is-progress', 'is-success');
        spot.classList.add(
          s.hero_tier === 'success' ? 'is-success' : (s.hero_tier === 'progress' ? 'is-progress' : 'is-warning')
        );
      }
      const heroNote = document.getElementById('heroWarningNote');
      if (heroNote) {
        if (s.hero_tier === 'success') {
          heroNote.innerHTML = '<span>✓ আলহামদুলিল্লাহ! লক্ষ্যমাত্রার ৭০%+ অর্জিত হয়েছে</span>';
        } else if (s.hero_tier === 'progress') {
          heroNote.innerHTML = '<span>🔥 লক্ষ্যমাত্রার পথে এগিয়ে চলেছে — আরও সহায়তা দিন</span> <a href="' + <?= json_encode(base_url('contribute.php')) ?> + '" style="color:#c2410c;text-decoration:underline;">অংশগ্রহণ করুন →</a>';
        } else {
          heroNote.innerHTML = '<span>⚠ লক্ষ্যমাত্রার তুলনায় সংগ্রহ এখনো কম</span> <a href="' + <?= json_encode(base_url('contribute.php')) ?> + '" style="color:#b91c1c;text-decoration:underline;">অংশগ্রহণ করুন →</a>';
        }
      }

      animateCounter(document.getElementById('kpiTotalPaid'), s.total_paid, ' ৳', 0, 750);
      document.getElementById('kpiPaidMeta').textContent = `${s.paid_count_bn} জন জমা দিয়েছেন`;
      animateCounter(document.getElementById('kpiTotalDue'), s.total_due, ' ৳', 0, 750);
      document.getElementById('kpiDueMeta').textContent = `${s.due_count_bn} জনের বকেয়া`;
      animateCounter(document.getElementById('kpiNetBalance'), s.net_balance, ' ৳', 0, 750);
      document.getElementById('kpiExpenseMeta').textContent = `মোট ব্যয়: ${s.total_expense_fmt}`;
      animateCounter(document.getElementById('kpiTotalCount'), s.total_count, ' জন', 0, 750);
      document.getElementById('pillAll').textContent = `সবাই (${s.total_count_bn})`;
      document.getElementById('pillPaid').textContent = `জমা (${s.paid_count_bn})`;
      document.getElementById('pillDue').textContent = `বকেয়া (${s.due_count_bn})`;

      const stageNamesMap = {1: 'প্রস্তুতি ও তহবিল', 2: 'সরঞ্জাম সংগ্রহ', 3: 'ক্যামেরা স্থাপন', 4: 'সম্পূর্ণ চালু'};
      const stageWidthsMap = {1: '6%', 2: '28%', 3: '52%', 4: '75%'};
      data.projects.forEach(p => {
        const card = document.querySelector(`[data-proj-card="${p.id}"]`);
        if (card) {
          animateCounter(card.querySelector('.proj-paid-val'), p.paid, ' ৳', 0, 750);
          animateCounter(card.querySelector('.proj-pct-val'), p.pct, '', p.pct_decimals, 750);
          const pBar = card.querySelector('.proj-progress-fill');
          if (pBar) {
            pBar.dataset.targetWidth = String(p.pct_width);
            pBar.style.width = `${p.pct_width}%`;
          }
          const st = Math.max(1, Math.min(4, parseInt(p.implementation_stage || 1, 10)));
          const stPill = card.querySelector('.js-stage-pill');
          if (stPill) stPill.textContent = `ধাপ ${toBn(st)}/৪ · ${stageNamesMap[st] || ''}`;
          const stLine = card.querySelector('.js-stage-line');
          if (stLine) stLine.style.width = stageWidthsMap[st] || '0%';
          card.querySelectorAll('.milestone-step[data-stage-num]').forEach(stepEl => {
            const num = parseInt(stepEl.dataset.stageNum || '1', 10);
            stepEl.classList.toggle('done', num < st);
            stepEl.classList.toggle('current', num === st);
            const node = stepEl.querySelector('.m-node');
            if (node) node.textContent = num < st ? '✓' : toBn(num);
          });
        }
      });

      // Granular in-place DOM diffing by data-id (no full table flicker)
      if (data.items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="col-empty" style="padding:28px;color:var(--muted);">এখনো কোনো এন্ট্রি যুক্ত করা হয়নি।</td></tr>';
      } else {
        const existingMap = new Map();
        Array.from(tbody.querySelectorAll('tr.clickable-row')).forEach(tr => {
          existingMap.set(tr.dataset.id, tr);
        });
        const emptyRow = tbody.querySelector('.col-empty')?.closest('tr');
        if (emptyRow) emptyRow.remove();

        const incomingIds = new Set(data.items.map(it => String(it.id)));
        existingMap.forEach((tr, id) => {
          if (!incomingIds.has(id)) tr.remove();
        });

        data.items.forEach((it, idx) => {
          const id = String(it.id);
          let tr = existingMap.get(id);
          if (tr) {
            updateRowElement(tr, it, true);
          } else {
            tr = buildRowElement(it);
            tr.classList.add('row-flash');
          }
          const currentAtIdx = tbody.children[idx];
          if (currentAtIdx !== tr) {
            tbody.insertBefore(tr, currentAtIdx || null);
          }
        });
      }
      bindRowClicks();
      applyFilters(false);
    } catch (e) {
      // Silent retry
    }
  }

  function animateCounter(el, targetVal, suffix = '', decimals = 0, duration = 1250) {
    if (!el) return;
    const startVal = parseFloat(el.dataset.currentVal || '0') || 0;
    el.dataset.currentVal = String(targetVal);
    const t0 = performance.now();

    function frame(now) {
      const p = Math.min(1, (now - t0) / duration);
      const eased = 1 - Math.pow(1 - p, 4);
      const current = startVal + (targetVal - startVal) * eased;
      const formatted = decimals > 0
        ? current.toFixed(decimals)
        : Math.round(current).toLocaleString('en-US');
      el.textContent = toBn(formatted) + suffix;
      if (p < 1) {
        requestAnimationFrame(frame);
      }
    }
    requestAnimationFrame(frame);
  }

  function runInitialAnimations() {
    document.querySelectorAll('[data-count-to]').forEach(el => {
      const target = parseFloat(el.dataset.countTo || '0');
      const suffix = el.dataset.suffix || '';
      const decimals = parseInt(el.dataset.decimals || '0', 10);
      el.dataset.currentVal = '0';
      animateCounter(el, target, suffix, decimals, 1300);
    });

    // Sweep progress bars to 100% first, then settle down to actual target width
    const bars = Array.from(document.querySelectorAll('.js-sweep-bar'));
    requestAnimationFrame(() => {
      setTimeout(() => {
        bars.forEach(bar => {
          bar.style.width = '100%';
        });
        setTimeout(() => {
          bars.forEach(bar => {
            const actual = bar.dataset.targetWidth || '0';
            bar.style.width = `${actual}%`;
          });
        }, 950);
      }, 120);
    });
  }

  bindRowClicks();
  applyFilters(true);
  runInitialAnimations();
  syncLiveData();
  setInterval(syncLiveData, 3000);
</script>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
