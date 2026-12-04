<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/bkash.php';

$pdo = get_pdo();
$settings = get_site_settings($pdo);
$defaultProjectId = (int)($_GET['project'] ?? $pdo->query("SELECT id FROM projects WHERE status = 'চলমান' ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1);

$error = '';
$bkashErrorDetails = null;
$successReceipt = null;
$offlineReceipt = null;

// Handle bKash callback success/failure display
if (!empty($_GET['bkash_success']) && !empty($_GET['trx'])) {
    $trx = trim((string)$_GET['trx']);
    $stmt = $pdo->prepare(
        'SELECT c.*, p.title AS project_title FROM contributions c
         INNER JOIN projects p ON p.id = c.project_id
         WHERE c.trx_id = :trx LIMIT 1'
    );
    $stmt->execute([':trx' => $trx]);
    $row = $stmt->fetch();
    if ($row) {
        $successReceipt = [
            'serial' => bn_digits($row['serial_no']),
            'name' => $row['member_name'],
            'phone' => $row['phone'] ?? '',
            'project' => $row['project_title'] ?? 'উন্নয়ন প্রকল্প',
            'amount' => format_taka($row['amount']),
            'trx' => $row['trx_id'],
            'date' => format_bn_date($row['paid_date']),
        ];
    }
} elseif (!empty($_GET['bkash_error'])) {
    $errCode = (string)$_GET['bkash_error'];
    $rawMsg = (string)($_GET['message'] ?? '');
    $bkashErrorDetails = BkashClient::errorDetails($errCode, $rawMsg);
    $bkashErrorDetails['code'] = $errCode;
    $bkashErrorDetails['payment_id'] = (string)($_GET['paymentID'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $allowedModes = ['bkash_now', 'cash_hand', 'later'];
    $payMode = in_array($_POST['pay_mode'] ?? '', $allowedModes, true) ? (string)$_POST['pay_mode'] : 'bkash_now';
    $projectId = (int)($_POST['project_id'] ?? $defaultProjectId);
    if ($projectId <= 0) {
        $projectId = 1;
    }
    $memberName = trim((string)($_POST['member_name'] ?? ''));
    $rawPhone = trim((string)($_POST['phone'] ?? ''));
    $cleanPhone = BkashClient::normalizePhone($rawPhone);
    $amount = (float)($_POST['amount'] ?? 0);
    $note = trim((string)($_POST['note'] ?? ''));

    if ($memberName === '') {
        $error = 'দয়া করে আপনার পূর্ণ নাম লিখুন।';
    } elseif ($cleanPhone === null) {
        $error = 'সঠিক ১১ ডিজিটের বাংলাদেশি মোবাইল নম্বর দিন (যেমন: 017XXXXXXXX)।';
    } elseif ($amount < 10) {
        $error = 'সর্বনিম্ন ১০ টাকা থেকে যেকোনো পরিমাণ অনুদান দেওয়া যাবে।';
    } elseif ($payMode === 'bkash_now') {
        $bkash = new BkashClient($pdo);
        $invoice = 'MD_' . time() . '_' . random_int(1000, 9999);
        $callbackUrl = absolute_url('bkash_callback.php');

        $_SESSION['bkash_pending'] = [
            'project_id' => $projectId,
            'member_name' => $memberName,
            'phone' => $cleanPhone,
            'amount' => $amount,
            'note' => $note,
        ];

        $res = $bkash->createPayment($amount, $invoice, $callbackUrl, $cleanPhone);
        if (!empty($res['ok']) && !empty($res['bkashURL'])) {
            $insTx = $pdo->prepare(
                "INSERT INTO bkash_transactions (payment_id, invoice_number, project_id, member_name, phone, amount, note, status)
                 VALUES (:pid, :inv, :proj, :name, :phone, :amt, :note, 'Initiated')"
            );
            $insTx->execute([
                ':pid' => $res['paymentID'],
                ':inv' => $invoice,
                ':proj' => $projectId,
                ':name' => $memberName,
                ':phone' => $cleanPhone,
                ':amt' => $amount,
                ':note' => $note !== '' ? $note : null,
            ]);
            redirect((string)$res['bkashURL']);
        } else {
            $errCode = (string)($res['code'] ?? 'CREATE_ERR');
            $errMsg = (string)($res['message'] ?? 'বিকাশ পেমেন্ট গেটওয়ের সাথে সংযোগ করা যায়নি।');
            $bkashErrorDetails = BkashClient::errorDetails($errCode, $errMsg);
            $bkashErrorDetails['code'] = $errCode;
            $bkashErrorDetails['payment_id'] = '';
        }
    } else {
        // Offline cash in hand OR pay later pledge: ALWAYS goes to admin review before appearing on public list
        $approvalStatus = 'অপেক্ষমাণ';
        $maxSerial = (int)$pdo->query('SELECT COALESCE(MAX(serial_no), 0) FROM contributions')->fetchColumn();
        $serialNo = $maxSerial + 1;
        $methodLabel = $payMode === 'cash_hand' ? 'সরাসরি হাতে জমা' : 'পরবর্তীতে পেমেন্ট';

        $projTitleStmt = $pdo->prepare('SELECT title FROM projects WHERE id = :pid LIMIT 1');
        $projTitleStmt->execute([':pid' => $projectId]);
        $projectTitle = (string)($projTitleStmt->fetchColumn() ?: 'উন্নয়ন প্রকল্প');

        $stmt = $pdo->prepare(
            "INSERT INTO contributions (project_id, serial_no, member_name, amount, status, phone, note, payment_method, source, approval_status, paid_date)
             VALUES (:pid, :serial, :name, :amount, 'বকেয়া', :phone, :note, :pm, 'online', :app, :pdate)"
        );
        $stmt->execute([
            ':pid' => $projectId,
            ':serial' => $serialNo,
            ':name' => $memberName,
            ':amount' => $amount,
            ':phone' => $cleanPhone,
            ':note' => $note !== '' ? $note : null,
            ':pm' => $methodLabel,
            ':app' => $approvalStatus,
            ':pdate' => date('Y-m-d'),
        ]);

        $newId = (int)$pdo->lastInsertId();
        $_SESSION['offline_receipt'] = [
            'id' => 'MD-' . str_pad((string)$newId, 4, '0', STR_PAD_LEFT),
            'name' => $memberName,
            'phone' => $cleanPhone,
            'project' => $projectTitle,
            'amount' => format_taka($amount),
            'method' => $methodLabel,
            'note' => $note,
            'approval' => $approvalStatus,
            'date' => format_bn_date(date('Y-m-d')),
        ];
        redirect(base_url('contribute.php?submitted=1'));
    }
}

if (!empty($_GET['submitted']) && !empty($_SESSION['offline_receipt'])) {
    $offlineReceipt = $_SESSION['offline_receipt'];
    unset($_SESSION['offline_receipt']);
}

$pageTitle = 'অংশগ্রহণ করুন — ' . $settings['site_title'];
$activeNav = 'contribute';
require __DIR__ . '/includes/public_header.php';
?>

<section class="hero contribute-hero">
  <div class="hero-pattern"></div>
  <div class="container hero-layout contribute-hero-layout">
    <div>
      <h1>আমাদের এলাকার উন্নয়নে আপনিও অংশীদার হোন</h1>
      <p>আপনার একটি ক্ষুদ্র অবদান আমাদের পাড়ার নিরাপত্তা, সড়ক ও সার্বিক উন্নয়নকে এগিয়ে নিয়ে যাবে। সবার সম্মিলিত প্রচেষ্টায় গড়ে উঠুক নিরাপদ ও আধুনিক মধুপুর দক্ষিণপাড়া।</p>
    </div>
    <div>
      <a href="<?= e(base_url('#list')) ?>" class="btn btn-light">← অংশগ্রহণকারী তালিকা দেখুন</a>
    </div>
  </div>
</section>

<section class="section contribute-main-section">
  <div class="container" style="max-width:760px;">

    <?php if ($successReceipt): ?>
      <div class="card watermark-card success-celebration-card" style="margin-bottom:20px;">
        <div class="success-hero-banner">
          <div class="success-anim-emblem" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
              <polyline class="success-check-path" points="20 6 9 17 4 12"></polyline>
            </svg>
          </div>
          <h2 style="margin:0 0 6px;font-size:1.3rem;color:#065f46;font-weight:700;">
            জাযাকাল্লাহু খাইরান! বিকাশ পেমেন্ট সফল হয়েছে
          </h2>
          <p style="margin:0;font-size:.94rem;color:var(--text-secondary);line-height:1.6;">
            আপনার অনুদান সফলভাবে গৃহীত হয়েছে এবং সাথে সাথেই লাইভ মূল তালিকায় যুক্ত করা হয়েছে।
          </p>
        </div>

        <div style="font-weight:700;font-size:.94rem;color:var(--text);margin-bottom:8px;">পেমেন্ট ও ট্রানজ্যাকশনের বিস্তারিত বিবরণ:</div>
        <div class="detail-list">
          <div class="detail-row"><span>ক্রমিক নং</span><strong><?= e($successReceipt['serial']) ?></strong></div>
          <div class="detail-row"><span>অংশগ্রহণকারীর নাম</span><strong><?= e($successReceipt['name']) ?></strong></div>
          <?php if (!empty($successReceipt['phone'])): ?>
            <div class="detail-row"><span>মোবাইল নম্বর</span><strong><?= e($successReceipt['phone']) ?></strong></div>
          <?php endif; ?>
          <div class="detail-row"><span>প্রজেক্ট / কর্মকাণ্ড</span><strong><?= e($successReceipt['project']) ?></strong></div>
          <div class="detail-row"><span>জমাকৃত পরিমাণ</span><strong style="color:var(--success);font-size:1.05rem;"><?= e($successReceipt['amount']) ?></strong></div>
          <div class="detail-row"><span>পেমেন্ট মাধ্যম</span><span class="badge badge-paid">বিকাশ (অনলাইন পেমেন্ট)</span></div>
          <div class="detail-row"><span>ট্রানজ্যাকশন আইডি (TrxID)</span><strong style="color:#0f766e;"><?= e($successReceipt['trx']) ?></strong></div>
          <div class="detail-row"><span>জমার তারিখ</span><strong><?= e($successReceipt['date']) ?></strong></div>
        </div>
        <div style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
          <a href="<?= e(base_url('#list')) ?>" class="btn btn-primary">লাইভ তালিকা দেখুন</a>
          <a href="<?= e(base_url('contribute.php')) ?>" class="btn btn-outline">নতুন অনুদান দিন</a>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($offlineReceipt): ?>
      <div class="card watermark-card success-celebration-card" style="margin-bottom:20px;">
        <div class="success-hero-banner">
          <div class="success-anim-emblem" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
              <polyline class="success-check-path" points="20 6 9 17 4 12"></polyline>
            </svg>
          </div>
          <h2 style="margin:0 0 6px;font-size:1.3rem;color:#065f46;font-weight:700;">
            জাযাকাল্লাহু খাইরান! আপনার আবেদনটি সফলভাবে সাবমিট হয়েছে
          </h2>
          <p style="margin:0;font-size:.94rem;color:var(--text-secondary);line-height:1.6;">
            আপনি আমাদের <strong><?= e($settings['site_title']) ?></strong>-এ অংশগ্রহণ করতে আগ্রহী জেনে আমরা অত্যন্ত আনন্দিত ও কৃতজ্ঞ।
          </p>
        </div>

        <div class="admin-contact-notice">
          <div style="font-size:.9rem;color:#0f172a;line-height:1.58;">
            <strong style="color:#0f766e;">পরবর্তী ধাপ: অ্যাডমিন যোগাযোগ ও অনুমোদন</strong><br>
            আমাদের একজন দায়িত্বশীল অ্যাডমিন শীঘ্রই আপনার মোবাইল নম্বরে (<strong><?= e($offlineReceipt['phone']) ?></strong>) যোগাযোগ করে তথ্য যাচাই ও অনুমোদন করবেন। অনুমোদনের পরপরই আপনার নাম মূল তালিকায় প্রদর্শিত হবে।
          </div>
        </div>

        <div style="font-weight:700;font-size:.94rem;color:var(--text);margin-bottom:8px;">আপনার প্রদত্ত তথ্যের বিস্তারিত রিভিউ:</div>
        <div class="detail-list">
          <div class="detail-row"><span>আবেদন নম্বর</span><strong><?= e($offlineReceipt['id']) ?></strong></div>
          <div class="detail-row"><span>অংশগ্রহণকারীর নাম</span><strong><?= e($offlineReceipt['name']) ?></strong></div>
          <div class="detail-row"><span>মোবাইল নম্বর</span><strong><?= e($offlineReceipt['phone']) ?></strong></div>
          <div class="detail-row"><span>প্রজেক্ট / কর্মকাণ্ড</span><strong><?= e($offlineReceipt['project']) ?></strong></div>
          <div class="detail-row"><span>টাকার পরিমাণ</span><strong style="color:#047857;font-size:1.05rem;"><?= e($offlineReceipt['amount']) ?></strong></div>
          <div class="detail-row"><span>পেমেন্ট পদ্ধতি</span><span class="badge badge-status"><?= e($offlineReceipt['method']) ?></span></div>
          <?php if (!empty($offlineReceipt['note'])): ?>
            <div class="detail-row"><span>মন্তব্য / পাড়া</span><strong><?= e($offlineReceipt['note']) ?></strong></div>
          <?php endif; ?>
          <div class="detail-row">
            <span>বর্তমান অবস্থা</span>
            <span class="pending-pulse-badge"><span class="pending-pulse-dot"></span>অ্যাডমিন অনুমোদনের অপেক্ষায়</span>
          </div>
          <div class="detail-row"><span>আবেদনের তারিখ</span><strong><?= e($offlineReceipt['date']) ?></strong></div>
        </div>

        <div style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
          <a href="<?= e(base_url()) ?>" class="btn btn-primary">হোম পেজ ও মূল তালিকা দেখুন</a>
          <a href="<?= e(base_url('contribute.php')) ?>" class="btn btn-outline">নতুন আবেদন করুন</a>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($bkashErrorDetails): ?>
      <div class="card" style="border-top:5px solid #e11d48;margin-bottom:20px;background:#fff1f2;">
        <h3 style="margin:0 0 6px;color:#be123c;font-size:1.15rem;"><?= e($bkashErrorDetails['title']) ?></h3>
        <p style="margin:0 0 8px;color:#881337;"><?= e($bkashErrorDetails['message']) ?></p>
        <p style="margin:0;font-size:.9rem;color:#475569;"><strong>পরামর্শ:</strong> <?= e($bkashErrorDetails['suggestion']) ?></p>
        <?php if (!empty($bkashErrorDetails['code']) || !empty($bkashErrorDetails['payment_id'])): ?>
          <div style="margin-top:8px;font-size:.82rem;color:#64748b;">
            এরর কোড: <?= e($bkashErrorDetails['code']) ?>
            <?= !empty($bkashErrorDetails['payment_id']) ? ' · পেমেন্ট আইডি: ' . e($bkashErrorDetails['payment_id']) : '' ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (!$offlineReceipt && !$successReceipt): ?>
    <div class="contrib-motto-strip" style="background:linear-gradient(135deg,#f0fdfa,#eef2ff);border:1px solid #99f6e4;border-left:4px solid #0d9488;border-radius:10px;padding:10px 14px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
      <span style="font-weight:700;font-size:.88rem;color:#0f766e;">একতাই বল — মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল</span>
      <span style="font-size:.78rem;color:var(--muted);">সকল অবদান সরাসরি তহবিলে যুক্ত হয়</span>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" style="margin-bottom:14px;"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Mobile Wizard Progress Bar -->
    <div class="mobile-wizard-bar" id="mobileWizardBar">
      <div class="mobile-wizard-pill active" data-pill-step="1">১. ব্যক্তিগত তথ্য</div>
      <div class="mobile-wizard-pill" data-pill-step="2">২. টাকার পরিমাণ</div>
      <div class="mobile-wizard-pill" data-pill-step="3">৩. পেমেন্ট</div>
    </div>

    <form method="POST" class="contrib-steps-form" id="contribForm" data-mobile-step="1">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="project_id" value="<?= (int)$defaultProjectId ?>">

      <!-- Section 1: Personal Info -->
      <div class="contrib-step-card contrib-step-panel" data-step="1">
        <div class="contrib-step-head">
          <span class="contrib-step-num">১</span>
          <div>
            <h2 class="contrib-step-title">ব্যক্তিগত তথ্য</h2>
            <div class="contrib-step-sub">তালিকায় আপনার নাম ও যোগাযোগের তথ্য</div>
          </div>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label for="member_name">আপনার পূর্ণ নাম *</label>
            <input id="member_name" name="member_name" type="text" class="input" required placeholder="যেমন: মোঃ করিম হোসেন" value="<?= e($_POST['member_name'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label for="phone">মোবাইল নম্বর (গোপন থাকবে) *</label>
            <input id="phone" name="phone" type="tel" class="input" required placeholder="017XXXXXXXX" value="<?= e($_POST['phone'] ?? '') ?>">
          </div>
        </div>

        <div class="form-group" style="margin-top:12px;">
          <label for="note">মন্তব্য / পাড়া (ঐচ্ছিক)</label>
          <input id="note" name="note" type="text" class="input" placeholder="কোনো বিশেষ তথ্য থাকলে লিখুন" value="<?= e($_POST['note'] ?? '') ?>">
        </div>

        <div class="mobile-step-actions">
          <button type="button" class="btn btn-primary" onclick="goWizardStep(2)">পরবর্তী: টাকার পরিমাণ →</button>
        </div>
      </div>

      <!-- Section 2: Amount Selection -->
      <div class="contrib-step-card contrib-step-panel" data-step="2">
        <div class="contrib-step-head">
          <span class="contrib-step-num">২</span>
          <div>
            <h2 class="contrib-step-title">টাকার পরিমাণ নির্বাচন</h2>
            <div class="contrib-step-sub">নিচের যেকোনো পরিমাণ বাছাই করুন অথবা নিজে লিখুন</div>
          </div>
        </div>

        <div class="form-group">
          <label for="amount">টাকার পরিমাণ (৳) *</label>
          <input id="amount" name="amount" type="number" min="10" step="1" class="input" required placeholder="টাকার পরিমাণ লিখুন" value="<?= e($_POST['amount'] ?? '500') ?>" style="font-size:1.12rem;font-weight:700;">
          <div class="amount-chips">
            <button type="button" class="amount-chip" onclick="setAmount(100, this)">১০০ ৳</button>
            <button type="button" class="amount-chip active" onclick="setAmount(500, this)">৫০০ ৳</button>
            <button type="button" class="amount-chip" onclick="setAmount(1000, this)">১,০০০ ৳</button>
            <button type="button" class="amount-chip" onclick="setAmount(2000, this)">২,০০০ ৳</button>
            <button type="button" class="amount-chip" onclick="setAmount(5000, this)">৫,০০০ ৳</button>
            <button type="button" class="amount-chip" onclick="setAmount(10000, this)">১০,০০০ ৳</button>
            <button type="button" class="amount-chip" onclick="setAmount(20000, this)">২০,০০০ ৳</button>
          </div>
        </div>

        <div class="mobile-step-actions">
          <button type="button" class="btn btn-outline" onclick="goWizardStep(1)">← পূর্ববর্তী</button>
          <button type="button" class="btn btn-primary" onclick="goWizardStep(3, true)">পরবর্তী: পেমেন্ট →</button>
        </div>
      </div>

      <!-- Section 3 & 4: Payment Method + Submit -->
      <div class="contrib-step-panel contrib-step3-wrap" data-step="3">
        <div class="contrib-step-card">
          <div class="contrib-step-head">
            <span class="contrib-step-num">৩</span>
            <div>
              <h2 class="contrib-step-title">পেমেন্ট পদ্ধতি</h2>
              <div class="contrib-step-sub">আপনার সুবিধামতো একটি মাধ্যম বেছে নিন</div>
            </div>
          </div>

          <div class="mobile-recap-bar" id="mobileRecapBar">
            <div>
              <div style="font-weight:700;color:var(--text);" id="recapName">-</div>
              <div style="color:var(--muted);font-size:.78rem;" id="recapAmount">-</div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="goWizardStep(2)">পরিবর্তন</button>
          </div>

          <div class="choice-cards-3">
            <label class="choice-card selected" id="cardBkash">
              <input type="radio" name="pay_mode" value="bkash_now" checked onchange="updatePayMode()">
              <strong style="color:#c10d5d;font-size:0.98rem;">এখনই অনলাইনে (বিকাশ)</strong>
              <span style="font-size:.82rem;color:var(--muted);">বিকাশ অটো-পেমেন্টের সাথে সাথেই তালিকায় জমা যুক্ত হবে</span>
            </label>
            <label class="choice-card" id="cardCash">
              <input type="radio" name="pay_mode" value="cash_hand" onchange="updatePayMode()">
              <strong style="color:#0f766e;font-size:0.98rem;">সরাসরি হাতে পেমেন্ট</strong>
              <span style="font-size:.82rem;color:var(--muted);">দায়িত্বশীল প্রতিনিধির হাতে সরাসরি নগদ জমা দেবেন</span>
            </label>
            <label class="choice-card" id="cardLater">
              <input type="radio" name="pay_mode" value="later" onchange="updatePayMode()">
              <strong style="color:#4338ca;font-size:0.98rem;">পরবর্তীতে পেমেন্ট করব</strong>
              <span style="font-size:.82rem;color:var(--muted);">নাম তালিকাভুক্ত রাখুন, পরে সুবিধা মতো জমা দেবেন</span>
            </label>
          </div>
        </div>

        <div class="contrib-step-card watermark-card" style="padding:18px 20px;">
          <button type="submit" id="submitContribBtn" class="btn btn-bkash" style="width:100%;padding:13px 20px;font-size:1.02rem;">
            বিকাশের মাধ্যমে পেমেন্ট করুন →
          </button>
          <div class="mobile-step-actions" style="border-top:none;padding-top:10px;margin-top:6px;">
            <button type="button" class="btn btn-outline btn-sm" onclick="goWizardStep(2)">← পূর্ববর্তী ধাপে ফিরুন</button>
          </div>
        <p style="margin:10px 0 0;font-size:.82rem;color:var(--muted);text-align:center;">
          আপনার মোবাইল নম্বর জনসম্মুখে প্রকাশ করা হবে না, শুধুমাত্র অ্যাডমিন প্যানেলে সংরক্ষিত থাকবে
        </p>
      </div>
    </div>
    </form>
    <?php endif; ?>
  </div>
</section>

<!-- Smooth Transition & Submit Loading Screen -->
<div class="contrib-loading-overlay" id="contribLoadingOverlay" role="status" aria-live="polite">
  <div class="contrib-loading-box">
    <div class="contrib-spinner"></div>
    <div style="font-weight:700;font-size:1.06rem;color:var(--text);margin-bottom:4px;" id="loadingTitle">অপেক্ষা করুন...</div>
    <div style="font-size:.86rem;color:var(--muted);" id="loadingSub">পেমেন্ট অপশন প্রস্তুত করা হচ্ছে</div>
  </div>
</div>

<script>
  const contribForm = document.getElementById('contribForm');
  const loadingOverlay = document.getElementById('contribLoadingOverlay');
  const loadingTitle = document.getElementById('loadingTitle');
  const loadingSub = document.getElementById('loadingSub');

  function toBnNum(num) {
    const map = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
    return String(num).replace(/\d/g, d => map[d]);
  }

  function setLoading(show, title = 'অপেক্ষা করুন...', sub = 'পেমেন্ট সেকশন লোড হচ্ছে...') {
    if (!loadingOverlay) return;
    loadingTitle.textContent = title;
    loadingSub.textContent = sub;
    loadingOverlay.classList.toggle('open', show);
  }

  function applyWizardStep(step) {
    if (!contribForm) return;
    contribForm.dataset.mobileStep = String(step);
    document.querySelectorAll('.mobile-wizard-pill').forEach(pill => {
      const pStep = parseInt(pill.dataset.pillStep || '1', 10);
      pill.classList.toggle('active', pStep === step);
      pill.classList.toggle('done', pStep < step);
    });
    if (step === 3) {
      const nameVal = document.getElementById('member_name').value.trim();
      const amountVal = parseFloat(document.getElementById('amount').value || '0') || 0;
      const recapName = document.getElementById('recapName');
      const recapAmount = document.getElementById('recapAmount');
      if (recapName) recapName.textContent = 'অংশগ্রহণকারী: ' + (nameVal || '—');
      if (recapAmount) recapAmount.textContent = 'পরিমাণ: ' + toBnNum(Math.round(amountVal).toLocaleString('en-US')) + ' ৳';
    }
    const wizardBar = document.getElementById('mobileWizardBar');
    if (wizardBar && window.innerWidth <= 768) {
      wizardBar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  }

  function goWizardStep(targetStep, withLoader = false) {
    const nameEl = document.getElementById('member_name');
    const phoneEl = document.getElementById('phone');
    const amountEl = document.getElementById('amount');

    if (targetStep >= 2) {
      if (!nameEl.checkValidity()) { nameEl.reportValidity(); return; }
      if (!phoneEl.checkValidity()) { phoneEl.reportValidity(); return; }
    }
    if (targetStep >= 3) {
      if (!amountEl.checkValidity()) { amountEl.reportValidity(); return; }
    }

    if (withLoader && targetStep === 3) {
      setLoading(true, 'পেমেন্ট সেকশন ওপেন হচ্ছে...', 'আপনার প্রদত্ত তথ্য যাচাই ও লোড করা হচ্ছে');
      setTimeout(() => {
        applyWizardStep(3);
        setLoading(false);
      }, 550);
      return;
    }

    applyWizardStep(targetStep);
  }

  // Prevent Enter key inside Step 1/Step 2 on mobile from skipping ahead prematurely
  if (contribForm) {
    contribForm.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && window.innerWidth <= 768) {
        const curStep = parseInt(contribForm.dataset.mobileStep || '1', 10);
        if (curStep === 1) {
          e.preventDefault();
          goWizardStep(2);
        } else if (curStep === 2) {
          e.preventDefault();
          goWizardStep(3, true);
        }
      }
    });

    contribForm.addEventListener('submit', (e) => {
      const nameEl = document.getElementById('member_name');
      const phoneEl = document.getElementById('phone');
      const amountEl = document.getElementById('amount');
      if (!nameEl.checkValidity() || !phoneEl.checkValidity()) {
        e.preventDefault();
        applyWizardStep(1);
        setTimeout(() => (!nameEl.checkValidity() ? nameEl : phoneEl).reportValidity(), 30);
        return;
      }
      if (!amountEl.checkValidity()) {
        e.preventDefault();
        applyWizardStep(2);
        setTimeout(() => amountEl.reportValidity(), 30);
        return;
      }
      const mode = document.querySelector('input[name="pay_mode"]:checked')?.value;
      if (mode === 'bkash_now') {
        setLoading(true, 'বিকাশ পেমেন্ট গেটওয়ে...', 'নিরাপদ বিকাশ চেকআউটে নিয়ে যাওয়া হচ্ছে');
      } else {
        setLoading(true, 'তথ্য সংরক্ষণ হচ্ছে...', 'অনুগ্রহ করে কয়েক সেকেন্ড অপেক্ষা করুন');
      }
    });
  }

  function setAmount(val, btn) {
    document.getElementById('amount').value = val;
    document.querySelectorAll('.amount-chip').forEach(c => c.classList.remove('active'));
    btn.classList.add('active');
  }

  function updatePayMode() {
    const mode = document.querySelector('input[name="pay_mode"]:checked').value;
    const cardBkash = document.getElementById('cardBkash');
    const cardCash = document.getElementById('cardCash');
    const cardLater = document.getElementById('cardLater');
    const btn = document.getElementById('submitContribBtn');

    cardBkash.className = 'choice-card';
    cardCash.className = 'choice-card';
    cardLater.className = 'choice-card';

    if (mode === 'bkash_now') {
      cardBkash.classList.add('selected');
      btn.className = 'btn btn-bkash';
      btn.textContent = 'বিকাশের মাধ্যমে পেমেন্ট করুন →';
    } else if (mode === 'cash_hand') {
      cardCash.classList.add('selected-due');
      btn.className = 'btn btn-primary';
      btn.textContent = 'সরাসরি জমার জন্য তথ্য পাঠান';
    } else {
      cardLater.classList.add('selected-due');
      btn.className = 'btn btn-primary';
      btn.textContent = 'তালিকায় নাম যুক্ত করুন';
    }
  }
</script>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
