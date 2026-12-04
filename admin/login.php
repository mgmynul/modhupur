<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_admin_logged_in()) {
    redirect(base_url('admin/index.php'));
}

$pdo = get_pdo();
$settings = get_site_settings($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'ইউজারনেম এবং পাসওয়ার্ড দিন।';
    } elseif (login_admin($pdo, $username, $password)) {
        set_flash('success', 'সফলভাবে লগইন হয়েছে, ' . ($_SESSION['admin_name'] ?? 'অ্যাডমিন') . '।');
        redirect(base_url('admin/index.php'));
    } else {
        $error = 'ইউজারনেম অথবা পাসওয়ার্ড সঠিক নয়।';
    }
}
?>
<!DOCTYPE html>
<html lang="bn" translate="no" class="notranslate">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="google" content="notranslate">
  <title>অ্যাডমিন লগইন — <?= e($settings['site_title']) ?></title>
  <link rel="icon" type="image/png" href="<?= e(base_url('assets/img/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=44">
</head>
<body style="min-height:100vh;display:flex;flex-direction:column;background:linear-gradient(135deg,#064e3b 0%,#0f766e 40%,#0369a1 75%,#4338ca 100%);">
  <div class="alpona-ribbon"></div>
  <div style="flex:1;display:flex;align-items:center;justify-content:center;padding:20px;position:relative;">
    <div class="card" style="width:100%;max-width:410px;padding:30px 28px;box-shadow:var(--shadow-lg);border-top:4px solid #0d9488;">
      <div style="text-align:center;margin-bottom:22px;">
        <img src="<?= e(base_url('assets/img/logo.png')) ?>" alt="<?= e($settings['site_title']) ?>" class="brand-logo" style="width:64px;height:64px;margin:0 auto 10px;">
        <h1 style="margin:0;font-size:1.35rem;font-weight:700;">অ্যাডমিন লগইন</h1>
        <p style="margin:4px 0 0;color:var(--muted);font-size:.9rem;"><?= e($settings['site_title']) ?></p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" style="display:grid;gap:14px;">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="username">ইউজারনেম</label>
          <input id="username" name="username" type="text" class="input" required autofocus autocomplete="username" placeholder="admin">
        </div>
        <div class="form-group">
          <label for="password">পাসওয়ার্ড</label>
          <div class="password-wrap">
            <input id="password" name="password" type="password" class="input" required autocomplete="current-password" placeholder="••••••••">
            <button type="button" class="toggle-pass-btn" onclick="togglePass()">দেখুন</button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;padding:11px;">লগইন করুন</button>
      </form>

      <div style="text-align:center;margin-top:18px;padding-top:14px;border-top:1px solid var(--border);">
        <a href="<?= e(base_url()) ?>" style="color:var(--teal);font-size:.9rem;font-weight:700;">← পাবলিক হোম পেজে ফিরে যান</a>
      </div>
    </div>
  </div>
  <script>
    function togglePass() {
      const inp = document.getElementById('password');
      const btn = document.querySelector('.toggle-pass-btn');
      if (inp.type === 'password') {
        inp.type = 'text';
        btn.textContent = 'লুকান';
      } else {
        inp.type = 'password';
        btn.textContent = 'দেখুন';
      }
    }
  </script>
</body>
</html>
