<?php
declare(strict_types=1);

$adminPageTitle = 'অনলাইন আবেদন ও যাচাই';
$adminPageSub = 'অনলাইনে প্রাপ্ত প্রতিশ্রুতি, হাতে জমা ও বিকাশ পেমেন্ট পর্যালোচনা';
require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0 && ($action === 'approve_online' || $action === 'approve_paid_online' || $action === 'reject_online')) {
        if ($action === 'approve_paid_online') {
            $pdo->prepare("UPDATE contributions SET approval_status = 'অনুমোদিত', status = 'জমা', paid_date = :d WHERE id = :id")
                ->execute([':d' => date('Y-m-d'), ':id' => $id]);
            set_flash('success', 'অনলাইন আবেদনটি জমা হিসেবে অনুমোদন করে মূল তালিকায় যুক্ত করা হয়েছে।');
        } else {
            $newApp = $action === 'approve_online' ? 'অনুমোদিত' : 'বাতিল';
            $pdo->prepare('UPDATE contributions SET approval_status = :app WHERE id = :id')
                ->execute([':app' => $newApp, ':id' => $id]);
            set_flash('success', $action === 'approve_online' ? 'অনলাইন আবেদনটি অনুমোদন করে মূল তালিকায় যুক্ত করা হয়েছে।' : 'আবেদনটি বাতিল করা হয়েছে।');
        }
    } elseif ($id > 0 && $action === 'delete') {
        $pdo->prepare('DELETE FROM contributions WHERE id = :id')->execute([':id' => $id]);
        set_flash('success', 'আবেদনটি স্থায়ীভাবে মুছে ফেলা হয়েছে।');
    }
    redirect(base_url('admin/requests.php'));
}

$pendingRows = $pdo->query("
    SELECT c.*, COALESCE(NULLIF(p.short_title, ''), p.title) AS project_short
    FROM contributions c
    INNER JOIN projects p ON p.id = c.project_id
    WHERE c.approval_status = 'অপেক্ষমাণ'
    ORDER BY c.id DESC
")->fetchAll();

$historyRows = $pdo->query("
    SELECT c.*, COALESCE(NULLIF(p.short_title, ''), p.title) AS project_short
    FROM contributions c
    INNER JOIN projects p ON p.id = c.project_id
    WHERE c.source = 'online' AND c.approval_status <> 'অপেক্ষমাণ'
    ORDER BY c.id DESC
    LIMIT 50
")->fetchAll();
?>

<section id="pendingOnlineSection" class="card" style="margin-bottom:20px;<?= !empty($pendingRows) ? 'border-top:4px solid #e11d48;' : '' ?>">
  <div class="section-header" style="margin-bottom:14px;">
    <div>
      <h2 class="section-title"><span class="section-title-accent"></span>যাচাইয়ের অপেক্ষায় থাকা অনলাইন আবেদন (<?= bn_digits(count($pendingRows)) ?>টি)</h2>
      <p class="section-sub">সরাসরি হাতে জমা বা পরে জমার আবেদন অনুমোদন করলে লাইভ তালিকায় প্রদর্শিত হবে</p>
    </div>
    <a href="<?= e(base_url('admin/contributors.php')) ?>" class="btn btn-outline btn-sm">মূল তালিকা দেখুন →</a>
  </div>

  <?php if (empty($pendingRows)): ?>
    <div style="padding:26px 16px;text-align:center;background:#f8fafc;border:1px dashed var(--border);border-radius:12px;color:var(--muted);">
      এই মুহূর্তে কোনো নতুন অনলাইন আবেদন যাচাইয়ের অপেক্ষায় নেই।
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="admin-mobile-table">
        <thead>
          <tr>
            <th>নাম ও মোবাইল</th>
            <th>কর্মকাণ্ড</th>
            <th class="text-right">টাকা</th>
            <th>মাধ্যম ও অবস্থা</th>
            <th class="text-center">সিদ্ধান্ত</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pendingRows as $pr): ?>
            <tr>
              <td class="a-name">
                <strong><?= e($pr['member_name']) ?></strong>
                <div style="font-size:.82rem;color:var(--muted);">
                  মোবাইল: <?= e($pr['phone'] ?: '—') ?>
                  <?= !empty($pr['trx_id']) ? ' · TrxID: ' . e($pr['trx_id']) : '' ?>
                  <?= !empty($pr['note']) ? ' · ' . e($pr['note']) : '' ?>
                </div>
              </td>
              <td class="a-project"><span class="short-tag"><?= e($pr['project_short']) ?></span></td>
              <td class="a-amount text-right"><strong><?= format_taka($pr['amount']) ?></strong></td>
              <td class="a-status">
                <span class="badge badge-status"><?= e($pr['payment_method'] ?: 'অনলাইন') ?> · <?= e($pr['status']) ?></span>
              </td>
              <td class="a-actions text-center" style="white-space:nowrap;">
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="approve_paid_online">
                  <input type="hidden" name="id" value="<?= (int)$pr['id'] ?>">
                  <button type="submit" class="btn btn-primary btn-sm">জমা ও অনুমোদন</button>
                </form>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="approve_online">
                  <input type="hidden" name="id" value="<?= (int)$pr['id'] ?>">
                  <button type="submit" class="btn btn-outline btn-sm">বকেয়া অনুমোদন</button>
                </form>
                <form method="POST" style="display:inline;" onsubmit="return confirm('আবেদনটি বাতিল করবেন?');">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="reject_online">
                  <input type="hidden" name="id" value="<?= (int)$pr['id'] ?>">
                  <button type="submit" class="btn btn-ghost-danger btn-sm">বাতিল</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="card">
  <div class="section-header" style="margin-bottom:12px;">
    <div>
      <h2 class="section-title"><span class="section-title-accent"></span>পূর্ববর্তী অনলাইন আবেদনের তালিকা</h2>
      <p class="section-sub">অনলাইনে পাওয়া ও অনুমোদিত/বাতিল করা সাম্প্রতিক রেকর্ডসমূহ</p>
    </div>
  </div>
  <div class="table-wrap">
    <table class="admin-mobile-table">
      <thead>
        <tr>
          <th>নাম ও তথ্য</th>
          <th>কর্মকাণ্ড</th>
          <th class="text-right">টাকা</th>
          <th>মাধ্যম / অবস্থা</th>
          <th class="text-center">অ্যাকশন</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($historyRows)): ?>
          <tr><td colspan="5" class="text-center" style="padding:22px;color:var(--muted);">এখনো কোনো অনলাইন আবেদন সম্পন্ন হয়নি।</td></tr>
        <?php else: ?>
          <?php foreach ($historyRows as $hr): ?>
            <tr>
              <td class="a-name">
                <strong><?= e($hr['member_name']) ?></strong>
                <div style="font-size:.82rem;color:var(--muted);">
                  <?= !empty($hr['phone']) ? 'মোবাইল: ' . e($hr['phone']) : '' ?>
                  <?= !empty($hr['trx_id']) ? ' · TrxID: ' . e($hr['trx_id']) : '' ?>
                </div>
              </td>
              <td class="a-project"><span class="short-tag"><?= e($hr['project_short']) ?></span></td>
              <td class="a-amount text-right"><strong><?= format_taka($hr['amount']) ?></strong></td>
              <td class="a-status">
                <span class="badge <?= $hr['approval_status'] === 'অনুমোদিত' ? 'badge-paid' : 'badge-due' ?>">
                  <?= e($hr['approval_status']) ?> · <?= e($hr['status']) ?>
                </span>
              </td>
              <td class="a-actions text-center" style="white-space:nowrap;">
                <?php if ($hr['approval_status'] === 'বাতিল'): ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="approve_online">
                    <input type="hidden" name="id" value="<?= (int)$hr['id'] ?>">
                    <button type="submit" class="btn btn-outline btn-sm">পুনরায় অনুমোদন</button>
                  </form>
                <?php endif; ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('রেকর্ডটি স্থায়ীভাবে মুছবেন?');">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$hr['id'] ?>">
                  <button type="submit" class="btn btn-ghost-danger btn-sm">ডিলিট</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/_footer.php'; ?>
