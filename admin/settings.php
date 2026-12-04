<?php
declare(strict_types=1);

require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'site_settings') {
        $areaName = trim((string)($_POST['area_name'] ?? ''));
        $siteTitle = trim((string)($_POST['site_title'] ?? ''));
        $siteSubtitle = trim((string)($_POST['site_subtitle'] ?? ''));
        $autoApprove = isset($_POST['auto_approve_online']) ? '1' : '0';

        if ($areaName === '' || $siteTitle === '') {
            set_flash('error', 'এলাকার নাম ও পোর্টাল টাইটেল খালি রাখা যাবে না।');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            $stmt->execute([':k' => 'area_name', ':v' => $areaName]);
            $stmt->execute([':k' => 'site_title', ':v' => $siteTitle]);
            $stmt->execute([':k' => 'site_subtitle', ':v' => $siteSubtitle]);
            $stmt->execute([':k' => 'auto_approve_online', ':v' => $autoApprove]);
            set_flash('success', 'সাইটের তথ্য সফলভাবে আপডেট হয়েছে।');
        }
        redirect(base_url('admin/settings.php'));
    }

    if ($action === 'change_password') {
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        $adminStmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = :id');
        $adminStmt->execute([':id' => (int)$_SESSION['admin_id']]);
        $hash = (string)$adminStmt->fetchColumn();

        if (!password_verify($currentPass, $hash)) {
            set_flash('error', 'বর্তমান পাসওয়ার্ড সঠিক নয়।');
        } elseif (strlen($newPass) < 6) {
            set_flash('error', 'নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।');
        } elseif ($newPass !== $confirmPass) {
            set_flash('error', 'নতুন পাসওয়ার্ড ও কনফার্ম পাসওয়ার্ড মেলেনি।');
        } else {
            $upd = $pdo->prepare('UPDATE admins SET password_hash = :h WHERE id = :id');
            $upd->execute([
                ':h' => password_hash($newPass, PASSWORD_DEFAULT),
                ':id' => (int)$_SESSION['admin_id'],
            ]);
            set_flash('success', 'অ্যাডমিন পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে।');
        }
        redirect(base_url('admin/settings.php'));
    }
}
?>

<div class="projects-grid">
  <section class="card">
    <h2 class="section-title" style="margin-bottom:14px;">ওয়েবসাইট সেটিংস</h2>
    <form method="POST" style="display:grid;gap:12px;">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="site_settings">

      <div class="form-group">
        <label for="area_name">এলাকার নাম</label>
        <input id="area_name" name="area_name" type="text" class="input" required value="<?= e($settings['area_name']) ?>">
      </div>
      <div class="form-group">
        <label for="site_title">পোর্টালের শিরোনাম</label>
        <input id="site_title" name="site_title" type="text" class="input" required value="<?= e($settings['site_title']) ?>">
      </div>
      <div class="form-group">
        <label for="site_subtitle">সাবটাইটেল / উদ্দেশ্য</label>
        <textarea id="site_subtitle" name="site_subtitle" rows="3" class="textarea"><?= e($settings['site_subtitle']) ?></textarea>
      </div>
      <label style="display:flex;align-items:center;gap:8px;font-size:.9rem;cursor:pointer;">
        <input type="checkbox" name="auto_approve_online" value="1" <?= ($settings['auto_approve_online'] ?? '0') === '1' ? 'checked' : '' ?>>
        <span>অফলাইন / পরবর্তীতে পেমেন্ট আবেদন স্বয়ংক্রিয়ভাবে লাইভ তালিকায় দেখান (বিকাশ পেমেন্ট সর্বদা স্বয়ংক্রিয়)</span>
      </label>
      <div>
        <button type="submit" class="btn btn-primary">সেটিংস সেভ করুন</button>
      </div>
    </form>
  </section>

  <section class="card">
    <h2 class="section-title" style="margin-bottom:14px;">অ্যাডমিন পাসওয়ার্ড পরিবর্তন</h2>
    <form method="POST" style="display:grid;gap:12px;">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="change_password">

      <div class="form-group">
        <label for="current_password">বর্তমান পাসওয়ার্ড</label>
        <input id="current_password" name="current_password" type="password" class="input" required>
      </div>
      <div class="form-group">
        <label for="new_password">নতুন পাসওয়ার্ড</label>
        <input id="new_password" name="new_password" type="password" class="input" required minlength="6">
      </div>
      <div class="form-group">
        <label for="confirm_password">নতুন পাসওয়ার্ড নিশ্চিত করুন</label>
        <input id="confirm_password" name="confirm_password" type="password" class="input" required minlength="6">
      </div>
      <div>
        <button type="submit" class="btn btn-primary">পাসওয়ার্ড আপডেট করুন</button>
      </div>
    </form>
  </section>
</div>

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
