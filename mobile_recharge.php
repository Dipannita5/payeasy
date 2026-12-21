<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user($pdo);
$operators = ['GP' => 'Grameenphone', 'Robi' => 'Robi', 'Banglalink' => 'Banglalink', 'Teletalk' => 'Teletalk', 'Airtel' => 'Airtel'];

$errors = [];
$receipt = null;
$old = ['operator' => '', 'mobile_number' => '', 'amount' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $old['operator']      = $_POST['operator'] ?? '';
    $old['mobile_number'] = trim($_POST['mobile_number'] ?? '');
    $old['amount']        = trim($_POST['amount'] ?? '');
    $amount                = (float) $old['amount'];

    if (!array_key_exists($old['operator'], $operators)) {
        $errors['operator'] = 'Select a valid mobile operator.';
    }
    if (!is_valid_bd_mobile($old['mobile_number'])) {
        $errors['mobile_number'] = 'Enter a valid mobile number to recharge.';
    }
    if (!is_numeric($old['amount']) || $amount <= 0) {
        $errors['amount'] = 'Enter a valid amount greater than 0.';
    } elseif ($amount < 10 || $amount > 1000) {
        $errors['amount'] = 'Recharge amount must be between ৳10 and ৳1,000.';
    } elseif ($amount > (float) $user['balance']) {
        $errors['amount'] = 'Insufficient balance.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
            $stmt->execute([$user['id']]);
            $freshBalance = (float) $stmt->fetchColumn();

            if ($freshBalance < $amount) {
                throw new RuntimeException('Insufficient balance.');
            }

            $txnId = generate_transaction_id('RC');

            $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?')
                ->execute([$amount, $user['id']]);

            $pdo->prepare(
                'INSERT INTO transactions (transaction_id, sender_id, type, amount, charge, status, note)
                 VALUES (?, ?, "mobile_recharge", ?, 0.00, "completed", ?)'
            )->execute([$txnId, $user['id'], $amount, $operators[$old['operator']] . ' recharge for ' . $old['mobile_number']]);

            $pdo->prepare(
                'INSERT INTO recharge_requests (user_id, transaction_id, operator, mobile_number, amount, status)
                 VALUES (?, ?, ?, ?, ?, "completed")'
            )->execute([$user['id'], $txnId, $old['operator'], $old['mobile_number'], $amount]);

            $pdo->commit();

            $receipt = [
                'txn_id'   => $txnId,
                'operator' => $operators[$old['operator']],
                'number'   => $old['mobile_number'],
                'amount'   => $amount,
                'date'     => date('d M Y, h:i A'),
            ];
            $user = current_user($pdo);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors['general'] = $e instanceof RuntimeException ? $e->getMessage() : 'Recharge failed. Please try again.';
            if (!($e instanceof RuntimeException)) {
                error_log('recharge error: ' . $e->getMessage());
            }
        }
    }
}

$pageTitle = 'Mobile Recharge';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width:560px;padding-top:30px;padding-bottom:50px;">

  <?php if ($receipt): ?>
    <div class="receipt">
      <div class="check">✓</div>
      <h3>Recharge Successful (Simulated)</h3>
      <div class="receipt-row"><span>Transaction ID</span><span><?= e($receipt['txn_id']) ?></span></div>
      <div class="receipt-row"><span>Operator</span><span><?= e($receipt['operator']) ?></span></div>
      <div class="receipt-row"><span>Number</span><span><?= e($receipt['number']) ?></span></div>
      <div class="receipt-row"><span>Amount</span><span>৳<?= money($receipt['amount']) ?></span></div>
      <div class="receipt-row"><span>Date</span><span><?= e($receipt['date']) ?></span></div>
      <div class="receipt-row"><span>New Balance</span><span>৳<?= money($user['balance']) ?></span></div>
      <p class="form-hint" style="margin-top:14px;">This is a simulated recharge for demo purposes — no real operator was contacted.</p>
      <div style="margin-top:14px;display:flex;gap:10px;">
        <a href="dashboard.php" class="btn btn-outline btn-block">Dashboard</a>
        <a href="mobile_recharge.php" class="btn btn-primary btn-block">Recharge Again</a>
      </div>
    </div>
  <?php else: ?>
    <div class="card">
      <h3>Mobile Recharge</h3>
      <p class="muted">Available balance: ৳<?= money($user['balance']) ?></p>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error"><?= e($errors['general']) ?></div>
      <?php endif; ?>

      <form method="POST" action="mobile_recharge.php" data-validate data-confirm="Confirm recharge of ৳<?= e($old['amount'] ?: '___') ?>?" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="operator">Mobile Operator</label>
          <select id="operator" name="operator" class="form-control <?= isset($errors['operator']) ? 'input-error' : '' ?>" required>
            <option value="">Select operator</option>
            <?php foreach ($operators as $code => $label): ?>
              <option value="<?= e($code) ?>" <?= $old['operator'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['operator'])): ?><div class="field-error"><?= e($errors['operator']) ?></div><?php endif; ?>
        </div>

        <div class="form-group">
          <label for="mobile_number">Mobile Number</label>
          <input type="text" id="mobile_number" name="mobile_number" data-type="mobile" class="form-control <?= isset($errors['mobile_number']) ? 'input-error' : '' ?>" value="<?= e($old['mobile_number']) ?>" placeholder="017XXXXXXXX" required>
          <?php if (isset($errors['mobile_number'])): ?><div class="field-error"><?= e($errors['mobile_number']) ?></div><?php endif; ?>
        </div>

        <div class="form-group">
          <label for="amount">Amount (৳)</label>
          <input type="number" step="0.01" id="amount" name="amount" data-type="amount" class="form-control <?= isset($errors['amount']) ? 'input-error' : '' ?>" value="<?= e($old['amount']) ?>" required>
          <div class="form-hint">Min ৳10, Max ৳1,000 per recharge.</div>
          <?php if (isset($errors['amount'])): ?><div class="field-error"><?= e($errors['amount']) ?></div><?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Recharge Now</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
