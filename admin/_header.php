<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$pdo = get_pdo();
$settings = get_site_settings($pdo);
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$flash = get_flash();
$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM contributions WHERE approval_status = 'অপেক্ষমাণ'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>অ্যাডমিন প্যানেল — <?= e($settings['site_title']) ?></title>
  <link rel="icon" type="image/png" href="<?= e(base_url('assets/img/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=12">
</head>
<body>
  <div class="alpona-ribbon"></div>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="<?= e(base_url('admin/index.php')) ?>" class="brand">
        <img src="<?= e(base_url('assets/img/logo.png')) ?>" alt="<?= e($settings['site_title']) ?>" class="brand-logo">
        <div>
          <div class="brand-title">অ্যাডমিন প্যানেল</div>
          <div class="brand-sub"><?= e($settings['site_title']) ?></div>
        </div>
      </a>

      <div class="nav-mobile-actions">
        <a href="<?= e(base_url()) ?>" target="_blank" class="btn btn-primary btn-sm">লাইভ সাইট</a>
        <button type="button" class="nav-toggle" aria-label="মেনু" onclick="toggleAdminNav(true)">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
      </div>

      <nav class="nav-links" id="adminNavLinks">
        <div class="drawer-head">
          <div style="display:flex;align-items:center;gap:9px;">
            <img src="<?= e(base_url('assets/img/logo.png')) ?>" alt="লোগো" style="width:32px;height:32px;border-radius:50%;">
            <strong style="font-size:.98rem;">অ্যাডমিন মেনু</strong>
          </div>
          <button type="button" class="close-btn" aria-label="বন্ধ করুন" onclick="toggleAdminNav(false)">✕</button>
        </div>
        <a href="<?= e(base_url('admin/index.php')) ?>" class="nav-link <?= $currentScript === 'index.php' ? 'active' : '' ?>">ড্যাশবোর্ড</a>
        <a href="<?= e(base_url('admin/projects.php')) ?>" class="nav-link <?= $currentScript === 'projects.php' ? 'active' : '' ?>">প্রজেক্ট</a>
        <a href="<?= e(base_url('admin/expenses.php')) ?>" class="nav-link <?= $currentScript === 'expenses.php' ? 'active' : '' ?>">ব্যয়ের হিসাব</a>
        <a href="<?= e(base_url('admin/settings.php')) ?>" class="nav-link <?= $currentScript === 'settings.php' ? 'active' : '' ?>">সেটিংস</a>
        <span class="nav-divider"></span>
        <a href="<?= e(base_url()) ?>" target="_blank" class="btn btn-primary btn-sm">লাইভ সাইট ↗</a>
        <a href="<?= e(base_url('admin/logout.php')) ?>" class="btn btn-ghost-danger btn-sm">লগআউট</a>
      </nav>
    </div>
  </header>
  <div class="nav-backdrop" id="adminNavBackdrop" onclick="toggleAdminNav(false)"></div>
  <script>
    function toggleAdminNav(open) {
      const nav = document.getElementById('adminNavLinks');
      const bd = document.getElementById('adminNavBackdrop');
      if (nav) nav.classList.toggle('open', open);
      if (bd) bd.classList.toggle('open', open);
      document.body.style.overflow = open ? 'hidden' : '';
    }
  </script>

  <main class="container page-main" style="padding-top:22px;padding-bottom:36px;">
    <div class="shortcut-bar">
      <a href="<?= e(base_url('admin/add.php')) ?>" class="shortcut-item s-teal">
        <span class="shortcut-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></span>
        <span>নতুন তালিকা যুক্ত</span>
      </a>
      <a href="<?= e(base_url('admin/index.php#manageListSection')) ?>" class="shortcut-item s-indigo">
        <span class="shortcut-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg></span>
        <span>তালিকা ও এডিট</span>
      </a>
      <a href="<?= e(base_url('admin/index.php#pendingOnlineSection')) ?>" class="shortcut-item s-rose">
        <span class="shortcut-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></span>
        <span>অনলাইন আবেদন</span>
        <?php if ($pendingCount > 0): ?>
          <span class="count-pill"><?= bn_digits($pendingCount) ?></span>
        <?php endif; ?>
      </a>
      <a href="<?= e(base_url('admin/projects.php')) ?>" class="shortcut-item s-sky">
        <span class="shortcut-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg></span>
        <span>প্রজেক্ট ম্যানেজ</span>
      </a>
      <a href="<?= e(base_url('admin/expenses.php')) ?>" class="shortcut-item s-amber">
        <span class="shortcut-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></span>
        <span>ব্যয়ের হিসাব</span>
      </a>
      <a href="<?= e(base_url('admin/export.php')) ?>" class="shortcut-item s-teal">
        <span class="shortcut-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg></span>
        <span>CSV ডাউনলোড</span>
      </a>
    </div>

    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'error' ? 'alert-error' : 'alert-success' ?>">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>
