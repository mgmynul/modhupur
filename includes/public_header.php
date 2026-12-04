<?php
declare(strict_types=1);
/**
 * Shared public header & slide-in side drawer navigation.
 * Expected variables: $settings (array), $pageTitle (string), $activeNav (string), optional $extraHeadHtml (string)
 */
$activeNav = $activeNav ?? 'home';
$pageTitle = $pageTitle ?? ($settings['site_title'] ?? 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল');
?>
<!DOCTYPE html>
<html lang="bn" translate="no" class="notranslate">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="google" content="notranslate">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/png" href="<?= e(base_url('assets/img/favicon.png')) ?>">
  <?php if (!empty($extraHeadHtml)): ?>
    <?= $extraHeadHtml ?>
  <?php else: ?>
    <?php $defaultOgImg = absolute_url('assets/img/og-share.png?v=1'); ?>
    <meta name="description" content="মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল — রাস্তায় সিসি ক্যামেরা স্থাপন ও এলাকার সার্বিক উন্নয়ন কর্মকাণ্ডের স্বচ্ছ তহবিল পোর্টাল।">
    <meta property="og:site_name" content="<?= e($settings['site_title'] ?? 'মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল') ?>">
    <meta property="og:locale" content="bn_BD">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="রাস্তায় সিসি ক্যামেরা স্থাপন ও এলাকার সার্বিক উন্নয়ন কর্মকাণ্ডে স্বচ্ছ তহবিল পোর্টাল।">
    <meta property="og:url" content="<?= e(absolute_url()) ?>">
    <meta property="og:image" content="<?= e($defaultOgImg) ?>">
    <meta property="og:image:secure_url" content="<?= e($defaultOgImg) ?>">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:image" content="<?= e($defaultOgImg) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=44">
</head>
<body>
  <div class="alpona-ribbon"></div>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="<?= e(base_url()) ?>" class="brand">
        <img src="<?= e(base_url('assets/img/logo.png')) ?>" alt="<?= e($settings['site_title']) ?>" class="brand-logo">
        <div>
          <div class="brand-title"><?= e($settings['site_title']) ?></div>
          <div class="brand-sub">স্বচ্ছ হিসাব ও অংশগ্রহণ পোর্টাল</div>
        </div>
      </a>

      <div class="nav-mobile-actions">
        <a href="<?= e(base_url('contribute.php')) ?>" class="btn btn-vivid btn-sm" style="display:inline-flex;align-items:center;gap:5px;">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          <span>অংশগ্রহণ</span>
        </a>
        <button type="button" class="nav-toggle" aria-label="মেনু" onclick="toggleMobileNav(true)">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
      </div>

      <div class="nav-backdrop" id="publicNavBackdrop" onclick="toggleMobileNav(false)"></div>
      <nav class="nav-links" id="publicNavLinks">
        <div class="drawer-head">
          <div style="display:flex;align-items:center;gap:9px;">
            <img src="<?= e(base_url('assets/img/logo.png')) ?>" alt="লোগো" style="width:32px;height:32px;border-radius:50%;">
            <strong style="font-size:.98rem;">মেনু</strong>
          </div>
          <button type="button" class="close-btn" aria-label="বন্ধ করুন" onclick="toggleMobileNav(false)">✕</button>
        </div>
        <a href="<?= e(base_url()) ?>" class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" style="display:inline-flex;align-items:center;gap:6px;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
          <span>হোম পেজ</span>
        </a>
        <a href="<?= e(base_url('#projects')) ?>" class="nav-link">কর্মকাণ্ড</a>
        <a href="<?= e(base_url('#list')) ?>" class="nav-link">অংশগ্রহণকারী</a>
        <a href="<?= e(base_url('expenses.php')) ?>" class="nav-link <?= $activeNav === 'expenses' ? 'active' : '' ?>">ব্যয়ের হিসাব</a>
        <a href="<?= e(base_url('contribute.php')) ?>" class="btn btn-vivid btn-sm <?= $activeNav === 'contribute' ? 'active' : '' ?>" style="display:inline-flex;align-items:center;gap:6px;">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          <span>অংশগ্রহণ করুন</span>
        </a>
      </nav>
    </div>
  </header>
  <main class="page-main">
