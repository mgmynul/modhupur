<?php
declare(strict_types=1);

require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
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
        $finalPaidDate = $paidDate !== '' ? $paidDate : date('Y-m-d');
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
        redirect(base_url('admin/index.php'));
    }
}

$projects = $pdo->query('SELECT id, title FROM projects ORDER BY id ASC')->fetchAll();
$nextSerial = (int)$pdo->query('SELECT COALESCE(MAX(serial_no), 0) + 1 FROM contributions')->fetchColumn();
?>

<section class="card" style="max-width:780px;margin:0 auto;">
  <div class="section-header" style="margin-bottom:16px;">
    <div>
      <h2 class="section-title"><span class="section-title-accent"></span>নতুন অংশগ্রহণকারী যুক্ত করুন</h2>
      <p class="section-sub">এখানে সেভ করার সাথে সাথেই লাইভ পোর্টালে প্রদর্শিত হবে</p>
    </div>
    <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-outline btn-sm">← তালিকায় ফিরুন</a>
  </div>

  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div class="form-grid">
      <div class="form-group">
        <label for="add_project">প্রজেক্ট / কর্মকাণ্ড *</label>
        <select id="add_project" name="project_id" class="select" required>
          <?php foreach ($projects as $proj): ?>
            <option value="<?= (int)$proj['id'] ?>"><?= e($proj['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="add_serial">ক্রমিক নং</label>
        <input id="add_serial" name="serial_no" type="number" min="1" class="input" value="<?= (int)$nextSerial ?>">
      </div>
      <div class="form-group">
        <label for="add_name">অংশগ্রহণকারীর নাম *</label>
        <input id="add_name" name="member_name" type="text" class="input" required autofocus placeholder="যেমন: মোঃ করিম">
      </div>
      <div class="form-group">
        <label for="add_amount">টাকার পরিমাণ (৳) *</label>
        <input id="add_amount" name="amount" type="number" min="0" step="1" class="input" required placeholder="500">
      </div>
      <div class="form-group">
        <label for="add_status">জমার অবস্থা *</label>
        <select id="add_status" name="status" class="select">
          <option value="বকেয়া">বকেয়া</option>
          <option value="জমা">জমা</option>
        </select>
      </div>
      <div class="form-group">
        <label for="add_date">তারিখ</label>
        <input id="add_date" name="paid_date" type="date" class="input" value="<?= e(date('Y-m-d')) ?>">
      </div>
      <div class="form-group">
        <label for="add_phone">মোবাইল নম্বর (অ্যাডমিনের জন্য)</label>
        <input id="add_phone" name="phone" type="tel" class="input" placeholder="017XXXXXXXX">
      </div>
      <div class="form-group">
        <label for="add_note">মন্তব্য / ঠিকানা (ঐচ্ছিক)</label>
        <input id="add_note" name="note" type="text" class="input" placeholder="পাড়া বা নোট">
      </div>
    </div>

    <div style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
      <button type="submit" class="btn btn-primary">তালিকায় যুক্ত করুন</button>
      <a href="<?= e(base_url('admin/index.php')) ?>" class="btn btn-outline">বাতিল করুন</a>
    </div>
  </form>
</section>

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
