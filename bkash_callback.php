<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/bkash.php';

$pdo = get_pdo();
$paymentId = trim((string)($_GET['paymentID'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));

if ($paymentId === '') {
    redirect(base_url('contribute.php?bkash_error=default&message=' . urlencode('বিকাশ পেমেন্ট আইডি পাওয়া যায়নি।')));
}

$txStmt = $pdo->prepare('SELECT * FROM bkash_transactions WHERE payment_id = :pid LIMIT 1');
$txStmt->execute([':pid' => $paymentId]);
$tx = $txStmt->fetch();

if ($status === 'cancel') {
    if ($tx && $tx['status'] === 'Initiated') {
        $pdo->prepare("UPDATE bkash_transactions SET status = 'Cancelled', error_code = '5003', error_message = 'ব্যবহারকারী পেমেন্ট বাতিল করেছেন' WHERE id = :id")
            ->execute([':id' => $tx['id']]);
    }
    redirect(base_url('contribute.php?bkash_error=5003&paymentID=' . urlencode($paymentId)));
}

if ($status === 'failure') {
    if ($tx && $tx['status'] === 'Initiated') {
        $pdo->prepare("UPDATE bkash_transactions SET status = 'Failed', error_code = 'default', error_message = 'পেমেন্ট ব্যর্থ হয়েছে' WHERE id = :id")
            ->execute([':id' => $tx['id']]);
    }
    redirect(base_url('contribute.php?bkash_error=default&paymentID=' . urlencode($paymentId) . '&message=' . urlencode('পেমেন্ট সম্পন্ন হয়নি অথবা ব্যর্থ হয়েছে।')));
}

// Replay check
if ($tx && $tx['status'] === 'Completed' && !empty($tx['trx_id'])) {
    redirect(base_url('contribute.php?bkash_success=1&trx=' . urlencode((string)$tx['trx_id'])));
}

$bkash = new BkashClient($pdo);
$exec = $bkash->executePayment($paymentId);

if (
    is_array($exec)
    && ($exec['statusCode'] ?? '') === '0000'
    && ($exec['transactionStatus'] ?? '') === 'Completed'
) {
    $trxId = (string)($exec['trxID'] ?? '');
    $paidAmount = (float)($exec['amount'] ?? ($tx['amount'] ?? 0));
    $customerMsisdn = (string)($exec['customerMsisdn'] ?? ($tx['phone'] ?? ''));

    $projectId = (int)($tx['project_id'] ?? ($_SESSION['bkash_pending']['project_id'] ?? 1));
    $memberName = (string)($tx['member_name'] ?? ($_SESSION['bkash_pending']['member_name'] ?? 'অনলাইন অংশগ্রহণকারী'));
    $phone = (string)($tx['phone'] ?? ($_SESSION['bkash_pending']['phone'] ?? $customerMsisdn));
    $note = $tx['note'] ?? ($_SESSION['bkash_pending']['note'] ?? null);

    $pdo->beginTransaction();
    try {
        $maxSerial = (int)$pdo->query('SELECT COALESCE(MAX(serial_no), 0) FROM contributions')->fetchColumn();
        $serialNo = $maxSerial + 1;
        $today = date('Y-m-d');

        $ins = $pdo->prepare(
            "INSERT INTO contributions (project_id, serial_no, member_name, amount, status, phone, note, payment_method, trx_id, source, approval_status, paid_date)
             VALUES (:pid, :serial, :name, :amount, 'জমা', :phone, :note, 'বিকাশ', :trx, 'online', 'অনুমোদিত', :pdate)"
        );
        $ins->execute([
            ':pid' => $projectId,
            ':serial' => $serialNo,
            ':name' => $memberName,
            ':amount' => $paidAmount,
            ':phone' => $phone,
            ':note' => $note ?: null,
            ':trx' => $trxId,
            ':pdate' => $today,
        ]);
        $contribId = (int)$pdo->lastInsertId();

        if ($tx) {
            $pdo->prepare(
                "UPDATE bkash_transactions
                 SET status = 'Completed', trx_id = :trx, customer_msisdn = :msisdn, contribution_id = :cid
                 WHERE id = :id"
            )->execute([
                ':trx' => $trxId,
                ':msisdn' => $customerMsisdn,
                ':cid' => $contribId,
                ':id' => $tx['id'],
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        redirect(base_url('contribute.php?bkash_error=default&paymentID=' . urlencode($paymentId) . '&message=' . urlencode('তালিকায় যুক্ত করতে ডাটাবেজ ত্রুটি হয়েছে। ট্রানজ্যাকশন আইডি: ' . $trxId)));
    }

    unset($_SESSION['bkash_pending']);
    redirect(base_url('contribute.php?bkash_success=1&trx=' . urlencode($trxId)));
}

$errCode = (string)($exec['statusCode'] ?? 'default');
$errMsg = (string)($exec['statusMessage'] ?? 'বিকাশ পেমেন্ট যাচাইকরণ ব্যর্থ হয়েছে।');
if ($tx) {
    $pdo->prepare("UPDATE bkash_transactions SET status = 'Failed', error_code = :code, error_message = :msg WHERE id = :id")
        ->execute([':code' => $errCode, ':msg' => mb_substr($errMsg, 0, 250, 'UTF-8'), ':id' => $tx['id']]);
}

redirect(base_url('contribute.php?bkash_error=' . urlencode($errCode) . '&paymentID=' . urlencode($paymentId) . '&message=' . urlencode($errMsg)));
