<?php
declare(strict_types=1);

$adminPageTitle = 'প্রজেক্ট ম্যানেজমেন্ট';
$adminPageSub = 'উন্নয়ন কর্মকাণ্ডের তালিকা, লক্ষ্যমাত্রা ও অবস্থা পরিবর্তন';
require_once __DIR__ . '/_header.php';

$allowedStatuses = ['চলমান', 'সম্পন্ন', 'পরিকল্পিত'];
$stageLabels = [
    1 => '১. প্রস্তুতি ও তহবিল',
    2 => '২. সরঞ্জাম সংগ্রহ',
    3 => '৩. ক্যামেরা স্থাপন',
    4 => '৪. সম্পূর্ণ চালু',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add') {
        $title = trim((string)($_POST['title'] ?? ''));
        $shortTitle = trim((string)($_POST['short_title'] ?? ''));
        $category = trim((string)($_POST['category'] ?? 'উন্নয়ন কর্মকাণ্ড'));
        $description = trim((string)($_POST['description'] ?? ''));
        $targetAmount = max(0, (float)($_POST['target_amount'] ?? 0));
        $status = in_array($_POST['status'] ?? '', $allowedStatuses, true) ? $_POST['status'] : 'চলমান';
        $stage = max(1, min(4, (int)($_POST['implementation_stage'] ?? 1)));

        if ($title === '') {
            set_flash('error', 'প্রজেক্টের নাম দিন।');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO projects (title, short_title, category, description, target_amount, status, implementation_stage)
                 VALUES (:t, :st, :c, :d, :target, :s, :stage)'
            );
            $stmt->execute([
                ':t' => $title,
                ':st' => $shortTitle !== '' ? $shortTitle : $title,
                ':c' => $category !== '' ? $category : 'উন্নয়ন কর্মকাণ্ড',
                ':d' => $description !== '' ? $description : null,
                ':target' => $targetAmount,
                ':s' => $status,
                ':stage' => $stage,
            ]);
            set_flash('success', "নতুন প্রজেক্ট '{$title}' যুক্ত করা হয়েছে।");
        }
        redirect(base_url('admin/projects.php'));
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $shortTitle = trim((string)($_POST['short_title'] ?? ''));
        $category = trim((string)($_POST['category'] ?? 'উন্নয়ন কর্মকাণ্ড'));
        $description = trim((string)($_POST['description'] ?? ''));
        $targetAmount = max(0, (float)($_POST['target_amount'] ?? 0));
        $status = in_array($_POST['status'] ?? '', $allowedStatuses, true) ? $_POST['status'] : 'চলমান';
        $stage = max(1, min(4, (int)($_POST['implementation_stage'] ?? 1)));

        if ($id <= 0 || $title === '') {
            set_flash('error', 'সঠিক তথ্য দিয়ে আপডেট করুন।');
        } else {
            $stmt = $pdo->prepare(
                'UPDATE projects SET title = :t, short_title = :st, category = :c, description = :d, target_amount = :target, status = :s, implementation_stage = :stage WHERE id = :id'
            );
            $stmt->execute([
                ':t' => $title,
                ':st' => $shortTitle !== '' ? $shortTitle : $title,
                ':c' => $category !== '' ? $category : 'উন্নয়ন কর্মকাণ্ড',
                ':d' => $description !== '' ? $description : null,
                ':target' => $targetAmount,
                ':s' => $status,
                ':stage' => $stage,
                ':id' => $id,
            ]);
            set_flash('success', 'প্রজেক্টের তথ্য ও বাস্তবায়ন ধাপ আপডেট করা হয়েছে।');
        }
        redirect(base_url('admin/projects.php'));
    }

    if ($action === 'update_stage') {
        $id = (int)($_POST['id'] ?? 0);
        $stage = max(1, min(4, (int)($_POST['implementation_stage'] ?? 1)));
        if ($id > 0) {
            $pdo->prepare('UPDATE projects SET implementation_stage = :stage WHERE id = :id')
                ->execute([':stage' => $stage, ':id' => $id]);
            set_flash('success', 'বাস্তবায়ন অগ্রগতির ধাপ (' . $stageLabels[$stage] . ') আপডেট হয়েছে।');
        }
        redirect(base_url('admin/projects.php'));
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $totalProjects = (int)$pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
        if ($totalProjects <= 1) {
            set_flash('error', 'অন্তত একটি প্রজেক্ট থাকতে হবে, তাই এটি ডিলিট করা যাবে না।');
        } elseif ($id > 0) {
            $del = $pdo->prepare('DELETE FROM projects WHERE id = :id');
            $del->execute([':id' => $id]);
            set_flash('success', 'প্রজেক্টটি ডিলিট করা হয়েছে।');
        }
        redirect(base_url('admin/projects.php'));
    }
}

$projects = $pdo->query("
    SELECT p.*,
        COALESCE((SELECT SUM(amount) FROM contributions c WHERE c.project_id = p.id AND c.status = 'জমা' AND c.approval_status = 'অনুমোদিত'), 0) AS total_paid
    FROM projects p
    ORDER BY p.id ASC
")->fetchAll();
?>

<section class="card" style="margin-bottom:20px;">
  <h2 class="section-title" style="margin-bottom:14px;"><span class="section-title-accent"></span>নতুন উন্নয়ন প্রজেক্ট যুক্ত করুন</h2>
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <div class="form-grid">
      <div class="form-group">
        <label for="proj_title">প্রজেক্টের পূর্ণ নাম *</label>
        <input id="proj_title" name="title" type="text" class="input" required placeholder="যেমন: রাস্তার সোলার লাইট স্থাপন">
      </div>
      <div class="form-group">
        <label for="proj_short">সংক্ষিপ্ত নাম (তালিকায় দেখাবে)</label>
        <input id="proj_short" name="short_title" type="text" class="input" placeholder="যেমন: সোলার লাইট">
      </div>
      <div class="form-group">
        <label for="proj_cat">ক্যাটাগরি</label>
        <input id="proj_cat" name="category" type="text" class="input" value="এলাকার উন্নয়ন কর্মকাণ্ড">
      </div>
      <div class="form-group">
        <label for="proj_target">লক্ষ্যমাত্রা (৳)</label>
        <input id="proj_target" name="target_amount" type="number" min="0" step="1" class="input" value="100000">
      </div>
      <div class="form-group">
        <label for="proj_status">অবস্থা</label>
        <select id="proj_status" name="status" class="select">
          <option value="চলমান">চলমান</option>
          <option value="পরিকল্পিত">পরিকল্পিত</option>
          <option value="সম্পন্ন">সম্পন্ন</option>
        </select>
      </div>
      <div class="form-group">
        <label for="proj_stage">বাস্তবায়ন ধাপ</label>
        <select id="proj_stage" name="implementation_stage" class="select">
          <?php foreach ($stageLabels as $stNum => $stLabel): ?>
            <option value="<?= (int)$stNum ?>"><?= e($stLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group" style="margin-top:12px;">
      <label for="proj_desc">সংক্ষিপ্ত বিবরণ</label>
      <textarea id="proj_desc" name="description" rows="2" class="textarea" placeholder="প্রজেক্টের উদ্দেশ্য ও বিবরণ..."></textarea>
    </div>
    <div style="margin-top:14px;">
      <button type="submit" class="btn btn-primary">প্রজেক্ট সেভ করুন</button>
    </div>
  </form>
</section>

<section class="card">
  <h2 class="section-title" style="margin-bottom:14px;"><span class="section-title-accent"></span>চলমান ও পরিকল্পিত প্রজেক্টসমূহ</h2>
  <div class="table-wrap">
    <table class="admin-mobile-table">
      <thead>
        <tr>
          <th>প্রজেক্টের নাম</th>
          <th>সংক্ষিপ্ত নাম</th>
          <th class="text-right">লক্ষ্যমাত্রা</th>
          <th class="text-right">সংগৃহীত (জমা)</th>
          <th>বাস্তবায়ন ধাপ (লাইভ কন্ট্রোল)</th>
          <th class="text-center">অবস্থা</th>
          <th class="text-center">অ্যাকশন</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($projects as $p): ?>
          <?php $curStage = max(1, min(4, (int)($p['implementation_stage'] ?? 1))); ?>
          <tr>
            <td class="a-name">
              <strong><?= e($p['title']) ?></strong>
              <?php if (!empty($p['description'])): ?>
                <div style="font-size:.82rem;color:var(--muted);"><?= e($p['description']) ?></div>
              <?php endif; ?>
            </td>
            <td class="a-project"><span class="short-tag"><?= e($p['short_title'] ?: $p['title']) ?></span></td>
            <td class="a-serial text-right"><?= format_taka($p['target_amount']) ?></td>
            <td class="a-amount text-right" style="color:var(--success);"><strong><?= format_taka($p['total_paid']) ?></strong></td>
            <td class="a-project">
              <form method="POST" style="display:flex;gap:6px;align-items:center;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_stage">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <select name="implementation_stage" class="select" style="padding:5px 8px;font-size:.82rem;min-width:148px;" onchange="this.form.submit()">
                  <?php foreach ($stageLabels as $stNum => $stLabel): ?>
                    <option value="<?= (int)$stNum ?>" <?= $curStage === $stNum ? 'selected' : '' ?>><?= e($stLabel) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>
            <td class="a-status text-center"><span class="badge badge-status"><?= e($p['status']) ?></span></td>
            <td class="a-actions text-center" style="white-space:nowrap;">
              <button
                type="button"
                class="btn btn-outline btn-sm"
                onclick='openProjEdit(<?= json_encode($p, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
              >এডিট</button>
              <form method="POST" style="display:inline;" onsubmit="return confirm('এই প্রজেক্ট ডিলিট করলে এর সাথে যুক্ত সকল এন্ট্রিও মুছে যাবে। আপনি কি নিশ্চিত?');">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn btn-ghost-danger btn-sm">ডিলিট</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<div id="projModal" class="modal-backdrop" onclick="if(event.target===this) closeProjModal()">
  <div class="modal" style="max-width:540px;">
    <div class="modal-head">
      <h3>প্রজেক্ট এডিট করুন</h3>
      <button type="button" class="close-btn" onclick="closeProjModal()">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="pe_id">
      <div class="form-grid">
        <div class="form-group">
          <label for="pe_title">পূর্ণ নাম</label>
          <input id="pe_title" name="title" type="text" class="input" required>
        </div>
        <div class="form-group">
          <label for="pe_short">সংক্ষিপ্ত নাম</label>
          <input id="pe_short" name="short_title" type="text" class="input">
        </div>
        <div class="form-group">
          <label for="pe_cat">ক্যাটাগরি</label>
          <input id="pe_cat" name="category" type="text" class="input">
        </div>
        <div class="form-group">
          <label for="pe_target">লক্ষ্যমাত্রা (৳)</label>
          <input id="pe_target" name="target_amount" type="number" min="0" step="1" class="input">
        </div>
        <div class="form-group">
          <label for="pe_status">অবস্থা</label>
          <select id="pe_status" name="status" class="select">
            <option value="চলমান">চলমান</option>
            <option value="পরিকল্পিত">পরিকল্পিত</option>
            <option value="সম্পন্ন">সম্পন্ন</option>
          </select>
        </div>
        <div class="form-group">
          <label for="pe_stage">বাস্তবায়ন ধাপ</label>
          <select id="pe_stage" name="implementation_stage" class="select">
            <?php foreach ($stageLabels as $stNum => $stLabel): ?>
              <option value="<?= (int)$stNum ?>"><?= e($stLabel) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group" style="margin-top:12px;">
        <label for="pe_desc">বিবরণ</label>
        <textarea id="pe_desc" name="description" rows="2" class="textarea"></textarea>
      </div>
      <div style="margin-top:14px;display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="btn btn-outline" onclick="closeProjModal()">বাতিল</button>
        <button type="submit" class="btn btn-primary">আপডেট করুন</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openProjEdit(p) {
    document.getElementById('pe_id').value = p.id;
    document.getElementById('pe_title').value = p.title;
    document.getElementById('pe_short').value = p.short_title || '';
    document.getElementById('pe_cat').value = p.category;
    document.getElementById('pe_target').value = Math.round(parseFloat(p.target_amount || 0));
    document.getElementById('pe_status').value = p.status;
    document.getElementById('pe_stage').value = p.implementation_stage || 1;
    document.getElementById('pe_desc').value = p.description || '';
    document.getElementById('projModal').classList.add('open');
  }
  function closeProjModal() {
    document.getElementById('projModal').classList.remove('open');
  }
</script>

<?php require_once __DIR__ . '/_footer.php'; ?>
