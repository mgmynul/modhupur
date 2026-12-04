<?php
declare(strict_types=1);

$adminPageTitle = 'লক্ষ্যমাত্রা পরিবর্তন';
$adminPageSub = 'প্রজেক্টভিত্তিক তহবিলের মোট লক্ষ্যমাত্রা (Target Amount) আপডেট করুন';
require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['project_id'] ?? 0);
    $targetAmount = max(0, (float)($_POST['target_amount'] ?? 0));

    if ($id <= 0) {
        set_flash('error', 'সঠিক প্রজেক্ট নির্বাচন করুন।');
    } else {
        $stmt = $pdo->prepare('UPDATE projects SET target_amount = :t WHERE id = :id');
        $stmt->execute([':t' => $targetAmount, ':id' => $id]);
        set_flash('success', 'লক্ষ্যমাত্রা সফলভাবে আপডেট করা হয়েছে (নতুন লক্ষ্যমাত্রা: ' . format_taka($targetAmount) . ') এবং লাইভ সাইটে প্রদর্শিত হচ্ছে।');
    }
    redirect(base_url('admin/target.php'));
}

$projects = $pdo->query("
    SELECT
        p.*,
        COALESCE(c.total_paid, 0) AS total_paid,
        COALESCE(c.total_pledged, 0) AS total_pledged
    FROM projects p
    LEFT JOIN (
        SELECT
            project_id,
            SUM(amount) AS total_pledged,
            SUM(CASE WHEN status = 'জমা' THEN amount ELSE 0 END) AS total_paid
        FROM contributions
        WHERE approval_status = 'অনুমোদিত'
        GROUP BY project_id
    ) c ON c.project_id = p.id
    ORDER BY p.id ASC
")->fetchAll();
?>

<section class="card">
  <div class="section-header" style="margin-bottom:16px;">
    <div>
      <h2 class="section-title"><span class="section-title-accent"></span>প্রজেক্টসমূহের লক্ষ্যমাত্রা নির্ধারণ ও পরিবর্তন</h2>
      <p class="section-sub">এখান থেকে লক্ষ্যমাত্রা আপডেট করলে সাথে সাথেই হোম পেজের স্পটলাইট ও প্রজেক্ট কার্ডে পরিবর্তিত হবে</p>
    </div>
    <a href="<?= e(base_url('admin/projects.php')) ?>" class="btn btn-outline btn-sm">প্রজেক্ট তালিকা →</a>
  </div>

  <div style="display:grid;gap:14px;">
    <?php foreach ($projects as $p): ?>
      <?php
        $target = (float)$p['target_amount'];
        $paid = (float)$p['total_paid'];
        $pct = $target > 0 ? min(100, ($paid / $target) * 100) : 0;
      ?>
      <form method="POST" style="border:1px solid var(--border);border-radius:14px;padding:16px 18px;background:#f8fafc;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="project_id" value="<?= (int)$p['id'] ?>">

        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
          <div>
            <strong style="font-size:1.04rem;color:var(--text);"><?= e($p['title']) ?></strong>
            <div style="font-size:.84rem;color:var(--muted);margin-top:2px;">
              মোট তালিকাভুক্ত: <?= format_taka($p['total_pledged']) ?> ·
              মোট জমা: <strong style="color:var(--success);"><?= format_taka($paid) ?></strong> ·
              অগ্রগতি: <strong><?= bn_digits(number_format($pct, 1)) ?>%</strong>
            </div>
          </div>
          <span class="badge badge-status"><?= e($p['status']) ?></span>
        </div>

        <div class="progress-track" style="height:8px;margin-bottom:12px;">
          <div class="progress-fill" style="width:<?= number_format($pct, 1, '.', '') ?>%;"></div>
        </div>

        <div style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;">
          <div class="form-group" style="flex:1;min-width:200px;">
            <label for="target_<?= (int)$p['id'] ?>">নতুন লক্ষ্যমাত্রা (৳)</label>
            <input id="target_<?= (int)$p['id'] ?>" name="target_amount" type="number" min="0" step="100" class="input" value="<?= (int)round($target) ?>" required>
          </div>
          <button type="submit" class="btn btn-primary">লক্ষ্যমাত্রা সেভ করুন</button>
        </div>
      </form>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/_footer.php'; ?>
