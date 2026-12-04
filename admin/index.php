<?php
declare(strict_types=1);

require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add') {
        $projectId = (int)($_POST['project_id'] ?? 0);
        $serialNo = max(0, (int)($_POST['serial_no'] ?? 0));
        $memberName = trim((string)($_POST['member_name'] ?? ''));
        $amount = max(0, (float)($_POST['amount'] ?? 0));
        $status = ($_POST['status'] ?? 'বকেয়া') === 'জমা' ? 'জমা' : 'বকেয়া';
        $phone = trim((string)($_POST['phone'] ?? ''));
        $note = trim((string)($_POST['note'] ?? ''));
        $paidDate = trim((string)($_POST['paid_date'] ?? ''));

        if ($memberName === '' || $projectId <= 0) {
            set_flash('error', 'দয়া করে প্রজেক্ট ও অংশগ্রহণকারীর নাম সঠিকভাবে দিন।');
        } else {
            if ($serialNo === 0) {
                $maxSerial = (int)$pdo->query('SELECT COALESCE(MAX(serial_no), 0) FROM contributions')->fetchColumn();
                $serialNo = $maxSerial + 1;
            }
            $finalPaidDate = $status === 'জমা' ? ($paidDate !== '' ? $paidDate : date('Y-m-d')) : null;
            $stmt = $pdo->prepare(
                "INSERT INTO contributions (project_id, serial_no, member_name, amount, status, phone, note, source, approval_status, paid_date)
                 VALUES (:pid, :serial, :name, :amount, :status, :phone, :note, 'admin', 'অনুমোদিত', :paid_date)"
            );
            $stmt->execute([
                ':pid' => $projectId,
                ':serial' => $serialNo,
                ':name' => $memberName,
                ':amount' => $amount,
                ':status' => $status,
                ':phone' => $phone !== '' ? $phone : null,
                ':note' => $note !== '' ? $note : null,
                ':paid_date' => $finalPaidDate,
            ]);
            set_flash('success', "'{$memberName}' সফলভাবে তালিকায় যুক্ত হয়েছেন এবং লাইভ সাইটে আপডেট হয়েছে।");
        }
        redirect(base_url('admin/index.php'));
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $projectId = (int)($_POST['project_id'] ?? 0);
        $serialNo = max(1, (int)($_POST['serial_no'] ?? 1));
        $memberName = trim((string)($_POST['member_name'] ?? ''));
        $amount = max(0, (float)($_POST['amount'] ?? 0));
        $status = ($_POST['status'] ?? 'বকেয়া') === 'জমা' ? 'জমা' : 'বকেয়া';
        $phone = trim((string)($_POST['phone'] ?? ''));
        $note = trim((string)($_POST['note'] ?? ''));
        $paidDate = trim((string)($_POST['paid_date'] ?? ''));

        if ($id <= 0 || $memberName === '' || $projectId <= 0) {
            set_flash('error', 'সঠিক তথ্য দিয়ে আপডেট করুন।');
        } else {
            $finalPaidDate = $status === 'জমা' ? ($paidDate !== '' ? $paidDate : date('Y-m-d')) : null;
            $stmt = $pdo->prepare(
                'UPDATE contributions
                 SET project_id = :pid, serial_no = :serial, member_name = :name, amount = :amount,
                     status = :status, phone = :phone, note = :note, paid_date = :paid_date
                 WHERE id = :id'
            );
            $stmt->execute([
                ':pid' => $projectId,
                ':serial' => $serialNo,
                ':name' => $memberName,
                ':amount' => $amount,
                ':status' => $status,
                ':phone' => $phone !== '' ? $phone : null,
                ':note' => $note !== '' ? $note : null,
                ':paid_date' => $finalPaidDate,
                ':id' => $id,
            ]);
            set_flash('success', "'{$memberName}'-এর তথ্য সফলভাবে আপডেট হয়েছে।");
        }
        redirect(base_url('admin/index.php'));
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $row = $pdo->prepare('SELECT member_name, status, paid_date FROM contributions WHERE id = :id');
            $row->execute([':id' => $id]);
            $current = $row->fetch();
            if ($current) {
                $newStatus = $current['status'] === 'জমা' ? 'বকেয়া' : 'জমা';
                $newDate = $newStatus === 'জমা' ? date('Y-m-d') : ($current['paid_date'] ?? date('Y-m-d'));
                $upd = $pdo->prepare('UPDATE contributions SET status = :s, paid_date = :d WHERE id = :id');
                $upd->execute([':s' => $newStatus, ':d' => $newDate, ':id' => $id]);
                set_flash('success', "'{$current['member_name']}'-এর অবস্থা '{$newStatus}' করা হয়েছে।");
            }
        }
        redirect(base_url('admin/index.php'));
    }

    if ($action === 'approve_online' || $action === 'reject_online') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $newApp = $action === 'approve_online' ? 'অনুমোদিত' : 'বাতিল';
            $pdo->prepare('UPDATE contributions SET approval_status = :app WHERE id = :id')
                ->execute([':app' => $newApp, ':id' => $id]);
            set_flash('success', $action === 'approve_online' ? 'অনলাইন আবেদনটি অনুমোদন করে মূল তালিকায় যুক্ত করা হয়েছে।' : 'আবেদনটি বাতিল করা হয়েছে।');
        }
        redirect(base_url('admin/index.php'));
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $del = $pdo->prepare('DELETE FROM contributions WHERE id = :id');
            $del->execute([':id' => $id]);
            set_flash('success', 'এন্ট্রিটি তালিকা থেকে মুছে ফেলা হয়েছে।');
        }
        redirect(base_url('admin/index.php'));
    }

    if ($action === 'bulk') {
        $bulkType = (string)($_POST['bulk_type'] ?? '');
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['selected_ids'] ?? [])), fn($v) => $v > 0));
        if (empty($ids)) {
            set_flash('error', 'দয়া করে অন্তত একজন অংশগ্রহণকারী নির্বাচন করুন।');
        } else {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            if ($bulkType === 'mark_paid') {
                $stmt = $pdo->prepare("UPDATE contributions SET status = 'জমা', paid_date = COALESCE(paid_date, ?) WHERE id IN ($placeholders)");
                $stmt->execute(array_merge([date('Y-m-d')], $ids));
                set_flash('success', bn_digits(count($ids)) . ' জনের অবস্থা জমা করা হয়েছে।');
            } elseif ($bulkType === 'mark_due') {
                $stmt = $pdo->prepare("UPDATE contributions SET status = 'বকেয়া', paid_date = NULL WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                set_flash('success', bn_digits(count($ids)) . ' জনের অবস্থা বকেয়া করা হয়েছে।');
            } elseif ($bulkType === 'delete_selected') {
                $stmt = $pdo->prepare("DELETE FROM contributions WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                set_flash('success', bn_digits(count($ids)) . 'টি এন্ট্রি ডিলিট করা হয়েছে।');
            }
        }
        redirect(base_url('admin/index.php'));
    }

    if ($action === 'reindex_serials') {
        $allIds = $pdo->query("SELECT id FROM contributions WHERE approval_status = 'অনুমোদিত' ORDER BY serial_no ASC, id ASC")->fetchAll(PDO::FETCH_COLUMN);
        $upd = $pdo->prepare('UPDATE contributions SET serial_no = :s WHERE id = :id');
        foreach ($allIds as $idx => $cid) {
            $upd->execute([':s' => $idx + 1, ':id' => $cid]);
        }
        set_flash('success', 'সকল অংশগ্রহণকারীর ক্রমিক নম্বর ১ থেকে ধারাবাহিকভাবে সাজানো হয়েছে।');
        redirect(base_url('admin/index.php'));
    }
}

$projects = $pdo->query('SELECT id, title, COALESCE(NULLIF(short_title, ""), title) AS short_title FROM projects ORDER BY id ASC')->fetchAll();
$nextSerial = (int)$pdo->query('SELECT COALESCE(MAX(serial_no), 0) + 1 FROM contributions')->fetchColumn();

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
$netBalance = (float)($summary['total_paid'] ?? 0) - $totalExpense;

$pendingRows = $pdo->query("
    SELECT c.*, COALESCE(NULLIF(p.short_title, ''), p.title) AS project_short
    FROM contributions c
    INNER JOIN projects p ON p.id = c.project_id
    WHERE c.approval_status = 'অপেক্ষমাণ'
    ORDER BY c.id DESC
")->fetchAll();

$contributions = $pdo->query("
    SELECT c.*, p.title AS project_title, COALESCE(NULLIF(p.short_title, ''), p.title) AS project_short
    FROM contributions c
    INNER JOIN projects p ON p.id = c.project_id
    WHERE c.approval_status = 'অনুমোদিত'
    ORDER BY c.serial_no ASC, c.id ASC
")->fetchAll();
?>

<div class="kpi-grid" style="margin-bottom:22px;">
  <div class="kpi-card total">
    <div class="kpi-top"><span class="kpi-label">তালিকাভুক্ত মোট</span></div>
    <div class="kpi-value"><?= format_taka($summary['total_pledged'] ?? 0) ?></div>
    <div class="kpi-meta"><?= bn_digits($summary['total_count'] ?? 0) ?> জন অংশগ্রহণকারী</div>
  </div>
  <div class="kpi-card paid">
    <div class="kpi-top"><span class="kpi-label">মোট জমা</span></div>
    <div class="kpi-value"><?= format_taka($summary['total_paid'] ?? 0) ?></div>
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

<!-- Pending Online Requests -->
<section id="pendingOnlineSection" class="card" style="margin-bottom:20px;<?= empty($pendingRows) ? 'display:none;' : 'border-top:4px solid #e11d48;' ?>">
  <div class="section-header" style="margin-bottom:12px;">
    <div>
      <h2 class="section-title"><span class="section-title-accent"></span>অনলাইনে প্রাপ্ত আবেদন (যাচাইয়ের অপেক্ষায়: <?= bn_digits(count($pendingRows)) ?>)</h2>
      <p class="section-sub">সরাসরি হাতে জমা বা পরে জমার আবেদন অনুমোদন করলে লাইভ তালিকায় প্রদর্শিত হবে</p>
    </div>
  </div>
  <div class="table-wrap">
    <table class="admin-mobile-table">
      <thead>
        <tr>
          <th>নাম ও মোবাইল</th>
          <th>কর্মকাণ্ড</th>
          <th class="text-right">টাকা</th>
          <th>মাধ্যম</th>
          <th class="text-center">সিদ্ধান্ত</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pendingRows as $pr): ?>
          <tr>
            <td class="a-name">
              <strong><?= e($pr['member_name']) ?></strong>
              <div style="font-size:.82rem;color:var(--muted);">মোবাইল: <?= e($pr['phone'] ?: '—') ?><?= !empty($pr['note']) ? ' · ' . e($pr['note']) : '' ?></div>
            </td>
            <td class="a-project"><span class="short-tag"><?= e($pr['project_short']) ?></span></td>
            <td class="a-amount text-right"><strong><?= format_taka($pr['amount']) ?></strong></td>
            <td class="a-status"><span class="badge badge-status"><?= e($pr['payment_method'] ?: 'অনলাইন') ?></span></td>
            <td class="a-actions text-center" style="white-space:nowrap;">
              <form method="POST" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="approve_online">
                <input type="hidden" name="id" value="<?= (int)$pr['id'] ?>">
                <button type="submit" class="btn btn-primary btn-sm">অনুমোদন করুন</button>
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
</section>

<!-- Manage Entries Table -->
<section id="manageListSection" class="card">
  <div class="toolbar">
    <div>
      <h2 class="section-title"><span class="section-title-accent"></span>সকল অংশগ্রহণকারী ম্যানেজ করুন</h2>
      <p class="section-sub">এক ক্লিকে জমা/বকেয়া পরিবর্তন, এডিট, ডিলিট অথবা একসাথে একাধিক সিলেক্ট করুন</p>
    </div>
    <div class="search-box">
      <a href="<?= e(base_url('admin/add.php')) ?>" class="btn btn-primary btn-sm">+ নতুন তালিকা যুক্ত</a>
      <input type="search" id="adminSearch" class="input" placeholder="নাম বা মোবাইল খুঁজুন..." style="width:190px;">
      <select id="adminStatusFilter" class="select" style="width:135px;">
        <option value="all">সব অবস্থা</option>
        <option value="জমা">জমা</option>
        <option value="বকেয়া">বকেয়া</option>
      </select>
      <form method="POST" style="display:inline;" onsubmit="return confirm('সবাইকে ১ থেকে ক্রমানুসারে সাজাবেন?');">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="reindex_serials">
        <button type="submit" class="btn btn-outline btn-sm">ক্রমিক ঠিক করুন</button>
      </form>
    </div>
  </div>

  <form method="POST" id="bulkForm">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="bulk">
    <input type="hidden" name="bulk_type" id="bulkTypeInput">

    <div id="bulkBar" class="bulk-bar" style="display:none;">
      <span id="bulkCountText" style="font-weight:700;color:#0f766e;">০ জন নির্বাচিত</span>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="btn btn-primary btn-sm" onclick="submitBulk('mark_paid')">নির্বাচিতগুলো জমা করুন</button>
        <button type="button" class="btn btn-outline btn-sm" onclick="submitBulk('mark_due')">নির্বাচিতগুলো বকেয়া করুন</button>
        <button type="button" class="btn btn-ghost-danger btn-sm" onclick="submitBulk('delete_selected')">নির্বাচিত ডিলিট</button>
      </div>
    </div>

    <div class="table-wrap">
      <table class="admin-mobile-table">
        <thead>
          <tr>
            <th class="text-center" style="width:42px;"><input type="checkbox" id="selectAllBox"></th>
            <th class="text-center" style="width:64px;">ক্রমিক</th>
            <th>নাম ও মোবাইল</th>
            <th>কর্মকাণ্ড</th>
            <th class="text-right">টাকা</th>
            <th class="text-center">অবস্থা</th>
            <th class="text-center">অ্যাকশন</th>
          </tr>
        </thead>
        <tbody id="adminTableBody">
          <?php foreach ($contributions as $row): ?>
            <?php $isPaid = $row['status'] === 'জমা'; ?>
            <tr
              data-name="<?= e(mb_strtolower($row['member_name'] . ' ' . ($row['phone'] ?? ''), 'UTF-8')) ?>"
              data-status="<?= e($row['status']) ?>"
            >
              <td class="a-check text-center">
                <input type="checkbox" class="row-check" name="selected_ids[]" value="<?= (int)$row['id'] ?>">
              </td>
              <td class="a-serial text-center" style="color:var(--muted);font-weight:700;"><?= bn_digits($row['serial_no']) ?></td>
              <td class="a-name">
                <span class="mobile-only" style="color:var(--muted);font-weight:700;"><?= bn_digits($row['serial_no']) ?>. </span>
                <strong><?= e($row['member_name']) ?></strong>
                <div style="font-size:.82rem;color:var(--muted);">
                  <?php if (!empty($row['phone'])): ?>
                    মোবাইল: <?= e($row['phone']) ?>
                  <?php endif; ?>
                  <?php if (!empty($row['trx_id'])): ?>
                    · TrxID: <?= e($row['trx_id']) ?>
                  <?php elseif (!empty($row['paid_date'])): ?>
                    <?= !empty($row['phone']) ? ' · ' : '' ?><?= e(format_bn_date($row['paid_date'])) ?>
                  <?php endif; ?>
                </div>
              </td>
              <td class="a-project"><span class="short-tag"><?= e($row['project_short']) ?></span></td>
              <td class="a-amount text-right"><strong><?= format_taka($row['amount']) ?></strong></td>
              <td class="a-status text-center">
                <span class="badge <?= $isPaid ? 'badge-paid' : 'badge-due' ?>"><?= e($row['status']) ?></span>
              </td>
              <td class="a-actions text-center" style="white-space:nowrap;">
                <button
                  type="button"
                  class="btn btn-outline btn-sm"
                  onclick="submitSingleAction('toggle', <?= (int)$row['id'] ?>)"
                ><?= $isPaid ? 'বকেয়া করুন' : 'জমা করুন' ?></button>
                <button
                  type="button"
                  class="btn btn-outline btn-sm"
                  onclick='openEditModal(<?= json_encode($row, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                >এডিট</button>
                <button
                  type="button"
                  class="btn btn-ghost-danger btn-sm"
                  onclick="if(confirm('আপনি কি নিশ্চিতভাবে এই এন্ট্রিটি মুছে ফেলতে চান?')) submitSingleAction('delete', <?= (int)$row['id'] ?>)"
                >ডিলিট</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </form>
</section>

<form method="POST" id="singleActionForm" style="display:none;">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" id="singleActionType">
  <input type="hidden" name="id" id="singleActionId">
</form>

<!-- Edit Modal -->
<div id="editModal" class="modal-backdrop" onclick="if(event.target===this) closeEditModal()">
  <div class="modal" style="max-width:560px;">
    <div class="modal-head">
      <h3>অংশগ্রহণকারীর তথ্য এডিট করুন</h3>
      <button type="button" class="close-btn" onclick="closeEditModal()">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="edit_id">

      <div class="form-grid">
        <div class="form-group">
          <label for="edit_project">প্রজেক্ট</label>
          <select id="edit_project" name="project_id" class="select" required>
            <?php foreach ($projects as $proj): ?>
              <option value="<?= (int)$proj['id'] ?>"><?= e($proj['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="edit_serial">ক্রমিক নং</label>
          <input id="edit_serial" name="serial_no" type="number" min="1" class="input" required>
        </div>
        <div class="form-group">
          <label for="edit_name">অংশগ্রহণকারীর নাম</label>
          <input id="edit_name" name="member_name" type="text" class="input" required>
        </div>
        <div class="form-group">
          <label for="edit_amount">টাকার পরিমাণ</label>
          <input id="edit_amount" name="amount" type="number" min="0" step="1" class="input" required>
        </div>
        <div class="form-group">
          <label for="edit_status">অবস্থা</label>
          <select id="edit_status" name="status" class="select">
            <option value="জমা">জমা</option>
            <option value="বকেয়া">বকেয়া</option>
          </select>
        </div>
        <div class="form-group">
          <label for="edit_date">জমার তারিখ</label>
          <input id="edit_date" name="paid_date" type="date" class="input">
        </div>
        <div class="form-group">
          <label for="edit_phone">মোবাইল নম্বর</label>
          <input id="edit_phone" name="phone" type="text" class="input">
        </div>
        <div class="form-group">
          <label for="edit_note">মন্তব্য</label>
          <input id="edit_note" name="note" type="text" class="input">
        </div>
      </div>

      <div style="margin-top:16px;display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="btn btn-outline" onclick="closeEditModal()">বাতিল</button>
        <button type="submit" class="btn btn-primary">আপডেট সেভ করুন</button>
      </div>
    </form>
  </div>
</div>

<script>
  const adminSearch = document.getElementById('adminSearch');
  const adminStatusFilter = document.getElementById('adminStatusFilter');
  const adminRows = Array.from(document.querySelectorAll('#adminTableBody tr'));

  function toBn(num) {
    const map = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
    return String(num).replace(/\d/g, d => map[d]);
  }

  function filterAdminTable() {
    const q = adminSearch.value.trim().toLowerCase();
    const st = adminStatusFilter.value;
    adminRows.forEach(r => {
      const okName = !q || (r.dataset.name || '').includes(q);
      const okStatus = st === 'all' || r.dataset.status === st;
      r.style.display = (okName && okStatus) ? '' : 'none';
    });
  }
  adminSearch.addEventListener('input', filterAdminTable);
  adminStatusFilter.addEventListener('change', filterAdminTable);

  const selectAllBox = document.getElementById('selectAllBox');
  const rowChecks = Array.from(document.querySelectorAll('.row-check'));
  const bulkBar = document.getElementById('bulkBar');
  const bulkCountText = document.getElementById('bulkCountText');

  function updateBulkBar() {
    const checked = rowChecks.filter(c => c.checked).length;
    if (checked > 0) {
      bulkBar.style.display = 'flex';
      bulkCountText.textContent = `${toBn(checked)} জন নির্বাচিত`;
    } else {
      bulkBar.style.display = 'none';
    }
  }

  selectAllBox.addEventListener('change', () => {
    rowChecks.forEach(c => {
      if (c.closest('tr').style.display !== 'none') {
        c.checked = selectAllBox.checked;
      }
    });
    updateBulkBar();
  });
  rowChecks.forEach(c => c.addEventListener('change', updateBulkBar));

  function submitBulk(type) {
    if (type === 'delete_selected' && !confirm('নির্বাচিত সকল এন্ট্রি ডিলিট করবেন?')) return;
    document.getElementById('bulkTypeInput').value = type;
    document.getElementById('bulkForm').submit();
  }

  function submitSingleAction(action, id) {
    document.getElementById('singleActionType').value = action;
    document.getElementById('singleActionId').value = id;
    document.getElementById('singleActionForm').submit();
  }

  function openEditModal(row) {
    document.getElementById('edit_id').value = row.id;
    document.getElementById('edit_project').value = row.project_id;
    document.getElementById('edit_serial').value = row.serial_no;
    document.getElementById('edit_name').value = row.member_name;
    document.getElementById('edit_amount').value = Math.round(parseFloat(row.amount || 0));
    document.getElementById('edit_status').value = row.status;
    document.getElementById('edit_date').value = row.paid_date || '';
    document.getElementById('edit_phone').value = row.phone || '';
    document.getElementById('edit_note').value = row.note || '';
    document.getElementById('editModal').classList.add('open');
  }

  function closeEditModal() {
    document.getElementById('editModal').classList.remove('open');
  }
</script>

  </main>
  <div class="alpona-ribbon"></div>
  <footer class="footer" style="margin-top:0;">
    <div class="container footer-inner">
      <span><?= e($settings['site_title']) ?> — অ্যাডমিন প্যানেল</span>
      <span>ডেভেলপার: <a href="https://facebook.com/mgmynul" target="_blank" rel="noopener noreferrer" style="color:#fde68a;font-weight:700;">MG Mynul</a></span>
    </div>
  </footer>
</body>
</html>
