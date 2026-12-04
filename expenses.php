<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_pdo();
$settings = get_site_settings($pdo);

$totalPaid = (float)$pdo->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM contributions
    WHERE status = 'জমা' AND approval_status = 'অনুমোদিত'
")->fetchColumn();

$totalExpense = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses")->fetchColumn();
$netBalance = $totalPaid - $totalExpense;

$expenses = $pdo->query("
    SELECT ex.*, p.title AS project_title, COALESCE(NULLIF(p.short_title, ''), p.title) AS project_short
    FROM expenses ex
    INNER JOIN projects p ON p.id = ex.project_id
    ORDER BY ex.expense_date DESC, ex.id DESC
")->fetchAll();

$pageTitle = 'ব্যয়ের হিসাব — ' . $settings['site_title'];
$activeNav = 'expenses';
require __DIR__ . '/includes/public_header.php';
?>

<section class="hero" style="padding:34px 0 68px;">
  <div class="hero-pattern"></div>
  <div class="container hero-layout" style="grid-template-columns:1fr auto;">
    <div>
      <h1>উন্নয়ন কাজের ব্যয়ের হিসাব</h1>
      <p>সংগৃহীত তহবিল থেকে কোন খাতে কত টাকা ব্যয় হয়েছে তার পূর্ণাঙ্গ ও স্বচ্ছ তালিকা</p>
    </div>
    <div>
      <a href="<?= e(base_url()) ?>" class="btn btn-light">← মূল তালিকায় ফিরুন</a>
    </div>
  </div>
</section>

<section class="stats-section">
  <div class="container">
    <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));">
      <div class="kpi-card paid">
        <div class="kpi-top"><span class="kpi-label">মোট সংগৃহীত (জমা)</span></div>
        <div class="kpi-value"><?= format_taka($totalPaid) ?></div>
        <div class="kpi-meta">অনুমোদিত জমা</div>
      </div>
      <div class="kpi-card due">
        <div class="kpi-top"><span class="kpi-label">সর্বমোট ব্যয়</span></div>
        <div class="kpi-value"><?= format_taka($totalExpense) ?></div>
        <div class="kpi-meta"><?= bn_digits(count($expenses)) ?>টি খাতে ব্যয়</div>
      </div>
      <div class="kpi-card balance">
        <div class="kpi-top"><span class="kpi-label">হাতে থাকা ব্যালেন্স</span></div>
        <div class="kpi-value"><?= format_taka($netBalance) ?></div>
        <div class="kpi-meta">জমা থেকে ব্যয় বাদে</div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="card watermark-card">
      <div class="section-header">
        <div>
          <h2 class="section-title"><span class="section-title-accent"></span>খাতভিত্তিক ব্যয়ের তালিকা</h2>
          <p class="section-sub">তারিখ ও প্রজেক্ট অনুযায়ী বিস্তারিত হিসাব</p>
        </div>
        <button type="button" class="btn btn-outline btn-sm no-print" onclick="window.print()">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
          প্রিন্ট / PDF (A4)
        </button>
      </div>

      <div class="print-only" style="margin-bottom:14px;border-bottom:2px solid #0f172a;padding-bottom:8px;">
        <h2 style="margin:0;font-size:16pt;"><?= e($settings['site_title']) ?> — ব্যয়ের হিসাব</h2>
        <div style="font-size:10pt;color:#475569;">তারিখ: <?= e(format_bn_date(date('Y-m-d'))) ?> | মোট জমা: <?= format_taka($totalPaid) ?> | মোট ব্যয়: <?= format_taka($totalExpense) ?> | ব্যালেন্স: <?= format_taka($netBalance) ?></div>
      </div>

      <div class="table-wrap">
        <table class="mobile-cards-table">
          <thead>
            <tr>
              <th class="text-center" style="width:70px;">ক্রমিক</th>
              <th>ব্যয়ের বিবরণ</th>
              <th>কর্মকাণ্ড</th>
              <th>তারিখ</th>
              <th class="text-right">টাকার পরিমাণ</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($expenses)): ?>
              <tr>
                <td colspan="5" class="col-empty" style="padding:26px;color:var(--muted);">
                  এখনো কোনো খরচের হিসাব যুক্ত করা হয়নি।
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($expenses as $i => $ex): ?>
                <?php $bnExDate = format_bn_date($ex['expense_date']); ?>
                <tr>
                  <td class="col-serial text-center" style="color:var(--muted);"><?= bn_digits($i + 1) ?></td>
                  <td class="col-name">
                    <span class="mobile-only" style="color:var(--muted);font-weight:700;"><?= bn_digits($i + 1) ?>. </span>
                    <strong><?= e($ex['title']) ?></strong>
                    <?php if (!empty($ex['note'])): ?>
                      <div style="font-size:.84rem;color:var(--muted);"><?= e($ex['note']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="col-project"><span class="short-tag"><?= e($ex['project_short']) ?></span></td>
                  <td class="col-date" style="color:var(--muted);"><?= e($bnExDate) ?></td>
                  <td class="col-amount text-right"><strong><?= format_taka($ex['amount']) ?></strong></td>
                  <td class="col-mobile-meta"><?= e($ex['project_short']) ?> · <?= e($bnExDate) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
