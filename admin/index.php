<?php
declare(strict_types=1);

$adminPageTitle = 'ড্যাশবোর্ড ও পরিসংখ্যান';
$adminPageSub = 'এক নজরে তহবিলের সারসংক্ষেপ ও সকল পরিচালনা মেনু';
require_once __DIR__ . '/_header.php';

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

$totalExpense = (float)$pdo->query('SELECT COALESCE(SUM(amount), 0) FROM expenses')->fetchColumn();
$expenseCount = (int)$pdo->query('SELECT COUNT(*) FROM expenses')->fetchColumn();
$projectCount = (int)$pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
$netBalance = (float)($summary['total_paid'] ?? 0) - $totalExpense;

$activeProject = $pdo->query("
    SELECT id, title, COALESCE(NULLIF(short_title, ''), title) AS short_title, target_amount, status
    FROM projects
    ORDER BY (status = 'চলমান') DESC, id ASC
    LIMIT 1
")->fetch();

$targetAmount = (float)($activeProject['target_amount'] ?? 0);
$totalPaid = (float)($summary['total_paid'] ?? 0);
$targetPct = $targetAmount > 0 ? min(100, ($totalPaid / $targetAmount) * 100) : 0;

$recentTxRows = $pdo->query("
    SELECT c.id, c.member_name, c.phone, c.amount, c.status, c.payment_method, c.trx_id, c.approval_status, c.paid_date, c.created_at,
           COALESCE(NULLIF(p.short_title, ''), p.title) AS project_short
    FROM contributions c
    INNER JOIN projects p ON p.id = c.project_id
    WHERE c.trx_id IS NOT NULL OR c.source = 'online' OR c.status = 'জমা'
    ORDER BY c.id DESC
    LIMIT 15
")->fetchAll();
?>

<!-- Statistics / KPIs directly on top -->
<section aria-label="সার্বিক পরিসংখ্যান" style="margin-bottom:20px;">
  <div class="kpi-grid">
    <div class="kpi-card total">
      <div class="kpi-top"><span class="kpi-label">তালিকাভুক্ত মোট</span></div>
      <div class="kpi-value"><?= format_taka($summary['total_pledged'] ?? 0) ?></div>
      <div class="kpi-meta"><?= bn_digits($summary['total_count'] ?? 0) ?> জন অংশগ্রহণকারী</div>
    </div>
    <div class="kpi-card paid">
      <div class="kpi-top"><span class="kpi-label">মোট জমা</span></div>
      <div class="kpi-value"><?= format_taka($totalPaid) ?></div>
      <div class="kpi-meta"><?= bn_digits($summary['paid_count'] ?? 0) ?> জন জমা দিয়েছেন</div>
    </div>
    <div class="kpi-card due">
      <div class="kpi-top"><span class="kpi-label">মোট বকেয়া</span></div>
      <div class="kpi-value"><?= format_taka($summary['total_due'] ?? 0) ?></div>
      <div class="kpi-meta"><?= bn_digits($summary['due_count'] ?? 0) ?> জনের বকেয়া</div>
    </div>
    <div class="kpi-card balance">
      <div class="kpi-top"><span class="kpi-label">হাতে থাকা ব্যালেন্স</span></div>
      <div class="kpi-value"><?= format_taka($netBalance) ?></div>
      <div class="kpi-meta">মোট ব্যয়: <?= format_taka($totalExpense) ?></div>
    </div>
  </div>
</section>

<!-- Responsive Dashboard Menu Hub directly below Statistics -->
<section aria-label="ড্যাশবোর্ড মেনু" style="margin-bottom:22px;">
  <div class="section-header" style="margin-bottom:14px;">
    <div>
      <h2 class="section-title"><span class="section-title-accent"></span>ড্যাশবোর্ড মেনু ও ব্যবস্থাপনা</h2>
      <p class="section-sub">প্রতিটি বিভাগের কাজ আলাদা পেজে পরিচালনা করতে নিচের মেনু থেকে নির্বাচন করুন</p>
    </div>
  </div>

  <div class="admin-dash-grid">
    <a href="<?= e(base_url('admin/contributors.php')) ?>" class="admin-dash-tile">
      <div class="admin-dash-tile-top">
        <span class="admin-dash-icon indigo">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </span>
        <span class="admin-dash-pill"><?= bn_digits($summary['total_count'] ?? 0) ?> জন</span>
      </div>
      <div>
        <div class="admin-dash-title">অংশগ্রহণকারী তালিকা</div>
        <div class="admin-dash-desc">জমা/বকেয়া আপডেট, সার্চ, এডিট ও ডিলিট করুন</div>
      </div>
    </a>

    <a href="<?= e(base_url('admin/add.php')) ?>" class="admin-dash-tile">
      <div class="admin-dash-tile-top">
        <span class="admin-dash-icon teal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
        </span>
        <span class="admin-dash-pill">+ নতুন এন্ট্রি</span>
      </div>
      <div>
        <div class="admin-dash-title">নতুন তালিকা যুক্ত</div>
        <div class="admin-dash-desc">নতুন দাতা বা অংশগ্রহণকারী যোগ করুন</div>
      </div>
    </a>

    <a href="<?= e(base_url('admin/requests.php')) ?>" class="admin-dash-tile">
      <div class="admin-dash-tile-top">
        <span class="admin-dash-icon rose">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </span>
        <span class="admin-dash-pill <?= $pendingCount > 0 ? 'urgent' : '' ?>">
          <?= $pendingCount > 0 ? bn_digits($pendingCount) . ' টি অপেক্ষমাণ' : 'সব যাচাইকৃত' ?>
        </span>
      </div>
      <div>
        <div class="admin-dash-title">অনলাইন আবেদন</div>
        <div class="admin-dash-desc">অনলাইন জমা ও প্রতিশ্রুতি আবেদন যাচাই করুন</div>
      </div>
    </a>

    <a href="<?= e(base_url('admin/projects.php')) ?>" class="admin-dash-tile">
      <div class="admin-dash-tile-top">
        <span class="admin-dash-icon sky">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
        </span>
        <span class="admin-dash-pill"><?= bn_digits($projectCount) ?> টি প্রজেক্ট</span>
      </div>
      <div>
        <div class="admin-dash-title">প্রজেক্ট ম্যানেজ</div>
        <div class="admin-dash-desc">নতুন উন্নয়ন কর্মকাণ্ড তৈরি ও সম্পাদনা করুন</div>
      </div>
    </a>

    <a href="<?= e(base_url('admin/target.php')) ?>" class="admin-dash-tile">
      <div class="admin-dash-tile-top">
        <span class="admin-dash-icon amber">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>
        </span>
        <span class="admin-dash-pill"><?= format_taka($targetAmount) ?></span>
      </div>
      <div>
        <div class="admin-dash-title">লক্ষ্যমাত্রা পরিবর্তন</div>
        <div class="admin-dash-desc">প্রজেক্টের মোট টাকার টার্গেট আপডেট করুন</div>
      </div>
    </a>

    <a href="<?= e(base_url('admin/expenses.php')) ?>" class="admin-dash-tile">
      <div class="admin-dash-tile-top">
        <span class="admin-dash-icon amber">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        </span>
        <span class="admin-dash-pill"><?= bn_digits($expenseCount) ?> টি এন্ট্রি</span>
      </div>
      <div>
        <div class="admin-dash-title">ব্যয়ের হিসাব</div>
        <div class="admin-dash-desc">মোট ব্যয়: <?= format_taka($totalExpense) ?> · ভাউচার যুক্ত করুন</div>
      </div>
    </a>

    <a href="<?= e(base_url('admin/export.php')) ?>" class="admin-dash-tile">
      <div class="admin-dash-tile-top">
        <span class="admin-dash-icon teal">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        </span>
        <span class="admin-dash-pill">CSV এক্সপোর্ট</span>
      </div>
      <div>
        <div class="admin-dash-title">রিপোর্ট ডাউনলোড</div>
        <div class="admin-dash-desc">সম্পূর্ণ তালিকা এক্সেল/CSV আকারে সংরক্ষণ করুন</div>
      </div>
    </a>

    <a href="<?= e(base_url('admin/settings.php')) ?>" class="admin-dash-tile">
      <div class="admin-dash-tile-top">
        <span class="admin-dash-icon slate">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        </span>
        <span class="admin-dash-pill">সিস্টেম</span>
      </div>
      <div>
        <div class="admin-dash-title">সেটিংস ও পাসওয়ার্ড</div>
        <div class="admin-dash-desc">পোর্টাল নাম, অটো-অ্যাপ্রুভ ও পাসওয়ার্ড পরিবর্তন</div>
      </div>
    </a>
  </div>
</section>

<?php if ($pendingCount > 0): ?>
  <section class="card" style="margin-bottom:16px;border-left:4px solid #e11d48;background:#fff1f2;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
      <div>
        <strong style="color:#be123c;font-size:.98rem;">নতুন অনলাইন আবেদন অপেক্ষমাণ আছে (<?= bn_digits($pendingCount) ?>টি)</strong>
        <div style="font-size:.84rem;color:#881337;">অনুমোদন বা বাতিল করতে অনলাইন আবেদন পেজে যান।</div>
      </div>
      <a href="<?= e(base_url('admin/requests.php')) ?>" class="btn btn-primary btn-sm">আবেদন যাচাই করুন →</a>
    </div>
  </section>
<?php endif; ?>

<?php if ($activeProject): ?>
  <section class="card watermark-card" style="margin-bottom:20px;padding:16px 20px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
      <div>
        <strong style="font-size:.96rem;color:var(--text);">প্রধান চলমান প্রজেক্ট: <?= e($activeProject['title']) ?></strong>
        <div style="font-size:.82rem;color:var(--muted);">সংগৃহীত <?= format_taka($totalPaid) ?> / লক্ষ্যমাত্রা <?= format_taka($targetAmount) ?></div>
      </div>
      <a href="<?= e(base_url('admin/target.php')) ?>" class="btn btn-outline btn-sm">লক্ষ্যমাত্রা পরিবর্তন</a>
    </div>
    <div class="progress-track" style="height:10px;">
      <div class="progress-fill" style="width:<?= number_format($targetPct, 1, '.', '') ?>%;"></div>
    </div>
    <div style="margin-top:6px;font-size:.82rem;font-weight:700;color:var(--teal-dark);">
      অগ্রগতি: <?= bn_digits(number_format($targetPct, 1)) ?>% সম্পন্ন
    </div>
  </section>
<?php endif; ?>

<!-- Recent Transactions & TrxID Verification -->
<section class="card">
  <div class="toolbar" style="margin-bottom:12px;">
    <div>
      <h2 class="section-title"><span class="section-title-accent"></span>সাম্প্রতিক লেনদেন ও ট্রানজ্যাকশন আইডি (TrxID)</h2>
      <p class="section-sub">বিকাশ ও অনলাইন/জমা পেমেন্টগুলোর ট্রানজ্যাকশন আইডি, মোবাইল ও অবস্থা সহজেই যাচাই করুন</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <input type="search" id="dashTxSearch" class="input" placeholder="নাম, মোবাইল বা TrxID খুঁজুন..." style="width:220px;">
      <a href="<?= e(base_url('admin/contributors.php')) ?>" class="btn btn-outline btn-sm">সব তালিকা →</a>
    </div>
  </div>

  <div class="table-wrap">
    <table class="admin-mobile-table">
      <thead>
        <tr>
          <th>নাম ও মোবাইল</th>
          <th>মাধ্যম ও TrxID</th>
          <th class="text-right">টাকা</th>
          <th class="text-center">অবস্থা ও অনুমোদন</th>
          <th class="text-center">তারিখ</th>
        </tr>
      </thead>
      <tbody id="dashTxBody">
        <?php if (empty($recentTxRows)): ?>
          <tr><td colspan="5" class="text-center" style="padding:20px;color:var(--muted);">এখনো কোনো লেনদেন রেকর্ড নেই।</td></tr>
        <?php else: ?>
          <?php foreach ($recentTxRows as $tx): ?>
            <?php
              $txSearchStr = mb_strtolower($tx['member_name'] . ' ' . ($tx['phone'] ?? '') . ' ' . ($tx['trx_id'] ?? '') . ' ' . ($tx['payment_method'] ?? ''), 'UTF-8');
            ?>
            <tr data-tx-search="<?= e($txSearchStr) ?>">
              <td class="a-name">
                <strong><?= e($tx['member_name']) ?></strong>
                <div style="font-size:.82rem;color:var(--muted);">
                  মোবাইল: <?= e($tx['phone'] ?: '—') ?> · <?= e($tx['project_short']) ?>
                </div>
              </td>
              <td class="a-project">
                <span class="short-tag"><?= e($tx['payment_method'] ?: 'অ্যাডমিন এন্ট্রি') ?></span>
                <?php if (!empty($tx['trx_id'])): ?>
                  <div style="font-size:.82rem;font-weight:700;color:#0f766e;margin-top:3px;">TrxID: <?= e($tx['trx_id']) ?></div>
                <?php endif; ?>
              </td>
              <td class="a-amount text-right"><strong><?= format_taka($tx['amount']) ?></strong></td>
              <td class="a-status text-center">
                <span class="badge <?= $tx['status'] === 'জমা' ? 'badge-paid' : 'badge-due' ?>"><?= e($tx['status']) ?></span>
                <div style="font-size:.76rem;color:var(--muted);margin-top:3px;"><?= e($tx['approval_status']) ?></div>
              </td>
              <td class="a-actions text-center" style="font-size:.84rem;color:var(--muted);">
                <?= e(format_bn_date($tx['paid_date'])) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
  const dashTxSearch = document.getElementById('dashTxSearch');
  if (dashTxSearch) {
    const dashRows = Array.from(document.querySelectorAll('#dashTxBody tr[data-tx-search]'));
    dashTxSearch.addEventListener('input', () => {
      const q = dashTxSearch.value.trim().toLowerCase();
      dashRows.forEach(r => {
        r.style.display = (!q || (r.dataset.txSearch || '').includes(q)) ? '' : 'none';
      });
    });
  }
</script>

<?php require_once __DIR__ . '/_footer.php'; ?>
