<?php
declare(strict_types=1);

require_once __DIR__ . '/_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add') {
        $projectId = (int)($_POST['project_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $amount = max(0, (float)($_POST['amount'] ?? 0));
        $expenseDate = trim((string)($_POST['expense_date'] ?? date('Y-m-d')));
        $note = trim((string)($_POST['note'] ?? ''));

        if ($projectId <= 0 || $title === '' || $amount <= 0) {
            set_flash('error', 'দয়া করে প্রজেক্ট, ব্যয়ের বিবরণ এবং সঠিক টাকার পরিমাণ দিন।');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO expenses (project_id, title, amount, expense_date, note)
                 VALUES (:pid, :t, :a, :d, :n)'
            );
            $stmt->execute([
                ':pid' => $projectId,
                ':t' => $title,
                ':a' => $amount,
                ':d' => $expenseDate !== '' ? $expenseDate : date('Y-m-d'),
                ':n' => $note !== '' ? $note : null,
            ]);
            set_flash('success', 'খরচের হিসাব সফলভাবে যুক্ত হয়েছে।');
        }
        redirect(base_url('admin/expenses.php'));
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $del = $pdo->prepare('DELETE FROM expenses WHERE id = :id');
            $del->execute([':id' => $id]);
            set_flash('success', 'ব্যয়ের এন্ট্রিটি মুছে ফেলা হয়েছে।');
        }
        redirect(base_url('admin/expenses.php'));
    }
}

$projects = $pdo->query('SELECT id, title FROM projects ORDER BY id ASC')->fetchAll();
$expenses = $pdo->query("
    SELECT ex.*, p.title AS project_title
    FROM expenses ex
    INNER JOIN projects p ON p.id = ex.project_id
    ORDER BY ex.expense_date DESC, ex.id DESC
")->fetchAll();
$totalExpense = (float)$pdo->query('SELECT COALESCE(SUM(amount), 0) FROM expenses')->fetchColumn();
?>

<section class="card" style="margin-bottom:20px;">
  <h2 class="section-title" style="margin-bottom:14px;">নতুন ব্যয় যুক্ত করুন</h2>
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="add">
    <div class="form-grid">
      <div class="form-group">
        <label for="ex_proj">প্রজেক্ট</label>
        <select id="ex_proj" name="project_id" class="select" required>
          <?php foreach ($projects as $p): ?>
            <option value="<?= (int)$p['id'] ?>"><?= e($p['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="ex_title">ব্যয়ের খাত / বিবরণ *</label>
        <input id="ex_title" name="title" type="text" class="input" required placeholder="যেমন: ২টি সিসি ক্যামেরা ও ক্যাবল ক্রয়">
      </div>
      <div class="form-group">
        <label for="ex_amount">টাকার পরিমাণ (৳) *</label>
        <input id="ex_amount" name="amount" type="number" min="1" step="1" class="input" required placeholder="5000">
      </div>
      <div class="form-group">
        <label for="ex_date">তারিখ</label>
        <input id="ex_date" name="expense_date" type="date" class="input" value="<?= e(date('Y-m-d')) ?>">
      </div>
      <div class="form-group">
        <label for="ex_note">মন্তব্য / ভাউচার নং (ঐচ্ছিক)</label>
        <input id="ex_note" name="note" type="text" class="input" placeholder="বিস্তারিত...">
      </div>
    </div>
    <div style="margin-top:14px;">
      <button type="submit" class="btn btn-primary">খরচ সেভ করুন</button>
    </div>
  </form>
</section>

<section class="card">
  <div class="section-header" style="margin-bottom:14px;">
    <h2 class="section-title">ব্যয়ের তালিকা</h2>
    <div>মোট ব্যয়: <strong style="color:var(--danger);"><?= format_taka($totalExpense) ?></strong></div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th class="text-center">ক্রমিক</th>
          <th>বিবরণ</th>
          <th>প্রজেক্ট</th>
          <th>তারিখ</th>
          <th class="text-right">টাকা</th>
          <th class="text-center">অ্যাকশন</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($expenses)): ?>
          <tr><td colspan="6" class="text-center" style="padding:20px;color:var(--muted);">এখনো কোনো খরচ যুক্ত করা হয়নি।</td></tr>
        <?php else: ?>
          <?php foreach ($expenses as $i => $ex): ?>
            <tr>
              <td class="text-center"><?= bn_digits($i + 1) ?></td>
              <td>
                <strong><?= e($ex['title']) ?></strong>
                <?php if (!empty($ex['note'])): ?>
                  <div style="font-size:.82rem;color:var(--muted);"><?= e($ex['note']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= e($ex['project_title']) ?></td>
              <td><?= e(format_bn_date($ex['expense_date'])) ?></td>
              <td class="text-right"><strong><?= format_taka($ex['amount']) ?></strong></td>
              <td class="text-center">
                <form method="POST" onsubmit="return confirm('খরচের এন্ট্রিটি মুছে ফেলবেন?');">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$ex['id'] ?>">
                  <button type="submit" class="btn btn-ghost-danger btn-sm">ডিলিট</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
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
