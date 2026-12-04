<?php
declare(strict_types=1);

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$pdo = get_pdo();
$settings = get_site_settings($pdo);
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$flash = get_flash();
$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM contributions WHERE approval_status = 'অপেক্ষমাণ'")->fetchColumn();
$approvedCount = (int)$pdo->query("SELECT COUNT(*) FROM contributions WHERE approval_status = 'অনুমোদিত'")->fetchColumn();

$defaultTitles = [
    'index.php' => 'ড্যাশবোর্ড ও পরিসংখ্যান',
    'contributors.php' => 'অংশগ্রহণকারী তালিকা',
    'add.php' => 'নতুন অংশগ্রহণকারী যুক্ত',
    'requests.php' => 'অনলাইন আবেদন ও যাচাই',
    'projects.php' => 'প্রজেক্ট ম্যানেজমেন্ট',
    'target.php' => 'লক্ষ্যমাত্রা পরিবর্তন',
    'expenses.php' => 'ব্যয়ের হিসাব',
    'settings.php' => 'সেটিংস ও পাসওয়ার্ড',
];
$pageHeading = $adminPageTitle ?? ($defaultTitles[$currentScript] ?? 'অ্যাডমিন প্যানেল');
$pageSub = $adminPageSub ?? $settings['site_title'];
?>
<!DOCTYPE html>
<html lang="bn" translate="no" class="notranslate">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="google" content="notranslate">
  <title><?= e($pageHeading) ?> — অ্যাডমিন | <?= e($settings['site_title']) ?></title>
  <link rel="icon" type="image/png" href="<?= e(base_url('assets/img/favicon.png')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=44">
</head>
<body class="admin-body">
  <div class="alpona-ribbon"></div>
  <div class="admin-shell">
    <div class="admin-backdrop" id="adminBackdrop" onclick="toggleAdminSidebar(false)"></div>

    <aside class="admin-sidebar" id="adminSidebar" aria-label="অ্যাডমিন নেভিগেশন">
      <div class="admin-sidebar-head">
        <a href="<?= e(base_url('admin/index.php')) ?>" class="admin-sidebar-brand">
          <img src="<?= e(base_url('assets/img/logo.png')) ?>" alt="<?= e($settings['site_title']) ?>">
          <div style="min-width:0;">
            <div class="s-title">অ্যাডমিন প্যানেল</div>
            <div class="s-sub"><?= e($settings['area_name']) ?></div>
          </div>
        </a>
        <button type="button" class="admin-sidebar-close" aria-label="মেনু বন্ধ করুন" onclick="toggleAdminSidebar(false)">✕</button>
      </div>

      <nav class="admin-sidebar-nav">
        <div class="admin-nav-group">প্রধান মেনু</div>
        <a href="<?= e(base_url('admin/index.php')) ?>" class="admin-nav-item <?= $currentScript === 'index.php' ? 'active' : '' ?>">
          <span class="admin-nav-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
            <span>ড্যাশবোর্ড</span>
          </span>
        </a>

        <a href="<?= e(base_url('admin/contributors.php')) ?>" class="admin-nav-item <?= $currentScript === 'contributors.php' ? 'active' : '' ?>">
          <span class="admin-nav-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <span>অংশগ্রহণকারী তালিকা</span>
          </span>
          <span class="admin-nav-badge"><?= bn_digits($approvedCount) ?></span>
        </a>

        <a href="<?= e(base_url('admin/add.php')) ?>" class="admin-nav-item <?= $currentScript === 'add.php' ? 'active' : '' ?>">
          <span class="admin-nav-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
            <span>নতুন তালিকা যুক্ত</span>
          </span>
        </a>

        <a href="<?= e(base_url('admin/requests.php')) ?>" class="admin-nav-item <?= $currentScript === 'requests.php' ? 'active' : '' ?>">
          <span class="admin-nav-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span>অনলাইন আবেদন</span>
          </span>
          <?php if ($pendingCount > 0): ?>
            <span class="admin-nav-badge alert"><?= bn_digits($pendingCount) ?></span>
          <?php endif; ?>
        </a>

        <div class="admin-nav-group">তহবিল ও সিস্টেম</div>
        <a href="<?= e(base_url('admin/projects.php')) ?>" class="admin-nav-item <?= $currentScript === 'projects.php' ? 'active' : '' ?>">
          <span class="admin-nav-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
            <span>প্রজেক্ট ম্যানেজ</span>
          </span>
        </a>
        <div class="admin-nav-sub-wrap">
          <a href="<?= e(base_url('admin/target.php')) ?>" class="admin-nav-subitem <?= $currentScript === 'target.php' ? 'active' : '' ?>">
            <span>↳ লক্ষ্যমাত্রা পরিবর্তন</span>
          </a>
        </div>

        <a href="<?= e(base_url('admin/expenses.php')) ?>" class="admin-nav-item <?= $currentScript === 'expenses.php' ? 'active' : '' ?>">
          <span class="admin-nav-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            <span>ব্যয়ের হিসাব</span>
          </span>
        </a>

        <a href="<?= e(base_url('admin/export.php')) ?>" class="admin-nav-item">
          <span class="admin-nav-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <span>CSV ডাউনলোড</span>
          </span>
        </a>

        <a href="<?= e(base_url('admin/settings.php')) ?>" class="admin-nav-item <?= $currentScript === 'settings.php' ? 'active' : '' ?>">
          <span class="admin-nav-left">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            <span>সেটিংস ও পাসওয়ার্ড</span>
          </span>
        </a>
      </nav>

      <div class="admin-sidebar-foot">
        <a href="<?= e(base_url()) ?>" target="_blank" rel="noopener noreferrer" class="admin-foot-btn live">লাইভ সাইট দেখুন ↗</a>
        <a href="<?= e(base_url('admin/logout.php')) ?>" class="admin-foot-btn logout">লগআউট</a>
      </div>
    </aside>

    <div class="admin-main-wrap">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <button type="button" class="admin-menu-btn" aria-label="সাইডবার মেনু খুলুন" onclick="toggleAdminSidebar(true)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            <span>মেনু</span>
          </button>
          <div style="min-width:0;">
            <h1 class="admin-page-title"><?= e($pageHeading) ?></h1>
            <div class="admin-page-sub"><?= e($pageSub) ?></div>
          </div>
        </div>

        <div class="admin-topbar-actions">
          <?php if ($currentScript !== 'add.php'): ?>
            <a href="<?= e(base_url('admin/add.php')) ?>" class="btn btn-primary btn-sm hide-sm">+ নতুন যুক্ত</a>
          <?php endif; ?>
          <a href="<?= e(base_url()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">লাইভ সাইট ↗</a>
        </div>
      </header>

      <main class="admin-content">
        <?php if ($flash): ?>
          <div class="alert <?= $flash['type'] === 'error' ? 'alert-error' : 'alert-success' ?>" style="margin-bottom:14px;">
            <?= e($flash['message']) ?>
          </div>
        <?php endif; ?>
