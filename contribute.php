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
        // Offline cash in hand OR pay later pledge
        $autoApprove = ($settings['auto_approve_online'] ?? '0') === '1';
        $approvalStatus = $autoApprove ? 'অনুমোদিত' : 'অপেক্ষমাণ';
        $maxSerial = (int)$pdo->query('SELECT COALESCE(MAX(serial_no), 0) FROM contributions')->fetchColumn();
        $serialNo = $maxSerial + 1;
        $methodLabel = $payMode === 'cash_hand' ? 'সরাসরি হাতে জমা' : 'পরবর্তীতে পেমেন্ট';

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
        $offlineReceipt = [
            'id' => 'MD-' . str_pad((string)$newId, 4, '0', STR_PAD_LEFT),
            'name' => $memberName,
            'amount' => format_taka($amount),
            'method' => $methodLabel,
            'approval' => $approvalStatus,
            'date' => format_bn_date(date('Y-m-d')),
        ];
    }
}

$pageTitle = 'অংশগ্রহণ করুন — ' . $settings['site_title'];
$activeNav = 'contribute';
require __DIR__ . '/includes/public_header.php';
?>

<section class="hero" style="padding:34px 0 64px;">
  <div class="hero-pattern"></div>
  <div class="container hero-layout" style="grid-template-columns:1fr auto;">
    <div>
      <h1>আমাদের এলাকার উন্নয়নে আপনিও অংশীদার হোন</h1>
      <p>আপনার একটি ক্ষুদ্র অবদান আমাদের পাড়ার নিরাপত্তা, সড়ক ও সার্বিক উন্নয়নকে এগিয়ে নিয়ে যাবে। সবার সম্মিলিত প্রচেষ্টায় গড়ে উঠুক নিরাপদ ও আধুনিক মধুপুর দক্ষিণপাড়া।</p>
    </div>
    <div>
      <a href="<?= e(base_url('#list')) ?>" class="btn btn-light">← অংশগ্রহণকারী তালিকা দেখুন</a>
    </div>
  </div>
</section>

<section class="section" style="margin-top:-36px;position:relative;z-index:4;">
  <div class="container" style="max-width:740px;">

    <?php if ($successReceipt): ?>
      <div class="card" style="border-top:5px solid var(--emerald);margin-bottom:20px;">
        <div class="alert alert-success" style="margin-bottom:14px;">
          জাযাকাল্লাহু খাইরান! বিকাশ পেমেন্ট সফল হয়েছে এবং আপনার নাম স্বয়ংক্রিয়ভাবে লাইভ অংশগ্রহণকারী তালিকায় যুক্ত হয়েছে।
        </div>
        <div class="detail-list">
          <div class="detail-row"><span>ক্রমিক নং</span><strong><?= e($successReceipt['serial']) ?></strong></div>
          <div class="detail-row"><span>অংশগ্রহণকারীর নাম</span><strong><?= e($successReceipt['name']) ?></strong></div>
          <div class="detail-row"><span>জমাকৃত পরিমাণ</span><strong style="color:var(--success);"><?= e($successReceipt['amount']) ?></strong></div>
          <div class="detail-row"><span>বিকাশ ট্রানজ্যাকশন (TrxID)</span><strong><?= e($successReceipt['trx']) ?></strong></div>
          <div class="detail-row"><span>জমার তারিখ</span><strong><?= e($successReceipt['date']) ?></strong></div>
        </div>
        <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;">
          <a href="<?= e(base_url('#list')) ?>" class="btn btn-primary">লাইভ তালিকা দেখুন</a>
          <a href="<?= e(base_url('contribute.php')) ?>" class="btn btn-outline">আরেকটি অংশগ্রহণ করুন</a>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($offlineReceipt): ?>
      <div class="card" style="border-top:5px solid var(--teal);margin-bottom:20px;">
        <div class="alert alert-success" style="margin-bottom:14px;">
          আপনার অংশগ্রহণের তথ্য সাদরে গৃহীত হয়েছে!
          <?= $offlineReceipt['approval'] === 'অনুমোদিত' ? 'মূল তালিকায় যুক্ত করা হয়েছে।' : 'অ্যাডমিন যাচাইয়ের পরপরই লাইভ তালিকায় যুক্ত হবে।' ?>
        </div>
        <div class="detail-list">
          <div class="detail-row"><span>রসিদ নম্বর</span><strong><?= e($offlineReceipt['id']) ?></strong></div>
          <div class="detail-row"><span>অংশগ্রহণকারীর নাম</span><strong><?= e($offlineReceipt['name']) ?></strong></div>
          <div class="detail-row"><span>টাকার পরিমাণ</span><strong><?= e($offlineReceipt['amount']) ?></strong></div>
          <div class="detail-row"><span>পেমেন্ট মাধ্যম</span><span class="badge badge-status"><?= e($offlineReceipt['method']) ?></span></div>
          <div class="detail-row"><span>তারিখ</span><strong><?= e($offlineReceipt['date']) ?></strong></div>
        </div>
        <div style="margin-top:16px;">
          <a href="<?= e(base_url('#list')) ?>" class="btn btn-primary">মূল তালিকায় যান</a>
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

    <div class="card" style="border-top:4px solid #0d9488;">
      <div style="background:linear-gradient(135deg,#f0fdfa,#eef2ff);border:1px solid #ccfbf1;border-radius:12px;padding:14px 16px;margin-bottom:18px;">
        <div style="font-weight:700;font-size:1.05rem;color:#0f766e;">একতাই বল, সম্মিলিত উদ্যোগেই এগিয়ে যাবে আমাদের মধুপুর দক্ষিণপাড়া</div>
        <div style="font-size:.9rem;color:var(--text-secondary);margin-top:3px;">
          আপনার সামর্থ্য ও আন্তরিকতা অনুযায়ী স্বতঃস্ফূর্তভাবে তহবিলে অংশগ্রহণ করুন। প্রতিটি অবদানই আমাদের পাড়ার সড়ক নিরাপত্তা ও সার্বিক উন্নয়ন কাজে স্বচ্ছভাবে ব্যয় করা হবে।
        </div>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" style="display:grid;gap:16px;" id="contribForm">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="project_id" value="<?= (int)$defaultProjectId ?>">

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

        <div class="form-group">
          <label for="amount">টাকার পরিমাণ (৳) *</label>
          <input id="amount" name="amount" type="number" min="10" step="1" class="input" required placeholder="টাকার পরিমাণ লিখুন" value="<?= e($_POST['amount'] ?? '500') ?>">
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

        <div>
          <label style="display:block;font-size:.94rem;font-weight:700;margin-bottom:8px;">কীভাবে পেমেন্ট করতে চান? *</label>
          <div class="choice-cards" style="grid-template-columns:repeat(auto-fit, minmax(195px, 1fr));">
            <label class="choice-card selected" id="cardBkash">
              <input type="radio" name="pay_mode" value="bkash_now" checked onchange="updatePayMode()">
              <strong style="color:#c10d5d;font-size:1rem;">এখনই অনলাইনে (বিকাশ)</strong>
              <span style="font-size:.83rem;color:var(--muted);">বিকাশ অটো-পেমেন্টের সাথে সাথেই তালিকায় জমা যুক্ত হবে</span>
            </label>
            <label class="choice-card" id="cardCash">
              <input type="radio" name="pay_mode" value="cash_hand" onchange="updatePayMode()">
              <strong style="color:#0f766e;font-size:1rem;">সরাসরি হাতে পেমেন্ট</strong>
              <span style="font-size:.83rem;color:var(--muted);">দায়িত্বশীল প্রতিনিধির হাতে সরাসরি নগদ জমা দেবেন</span>
            </label>
            <label class="choice-card" id="cardLater">
              <input type="radio" name="pay_mode" value="later" onchange="updatePayMode()">
              <strong style="color:#4338ca;font-size:1rem;">পরবর্তীতে পেমেন্ট করব</strong>
              <span style="font-size:.83rem;color:var(--muted);">নাম তালিকাভুক্ত রাখুন, পরে সুবিধা মতো জমা দেবেন</span>
            </label>
          </div>
        </div>

        <div class="form-group">
          <label for="note">মন্তব্য / পাড়া (ঐচ্ছিক)</label>
          <input id="note" name="note" type="text" class="input" placeholder="কোনো বিশেষ তথ্য থাকলে লিখুন" value="<?= e($_POST['note'] ?? '') ?>">
        </div>

        <div>
          <button type="submit" id="submitContribBtn" class="btn btn-bkash" style="width:100%;padding:12px 20px;font-size:1.02rem;">
            বিকাশের মাধ্যমে পেমেন্ট করুন →
          </button>
          <p style="margin:8px 0 0;font-size:.82rem;color:var(--muted);text-align:center;">
            আপনার মোবাইল নম্বর জনসম্মুখে প্রকাশ করা হবে না, শুধুমাত্র অ্যাডমিন প্যানেলে সংরক্ষিত থাকবে
          </p>
        </div>
      </form>
    </div>
  </div>
</section>

<script>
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
