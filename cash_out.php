<?php
// cash_out.php - Cash out via an agent with a 1.85% service charge.	Add description comment to cash_out.php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user($pdo);
const CASH_OUT_CHARGE_RATE = 0.0185; // 1.85% simulated service charge

$errors = [];
$receipt = null;
$old = ['agent_number' => '', 'amount' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $old['agent_number'] = trim($_POST['agent_number'] ?? '');
    $old['amount']       = trim($_POST['amount'] ?? '');
    $amount              = (float) $old['amount'];
    $charge              = round($amount * CASH_OUT_CHARGE_RATE, 2);
    $total               = $amount + $charge;

    if (empty($old['agent_number'])) {
        $errors['agent_number'] = 'Enter the agent account number.';
    }
    if (!is_numeric($old['amount']) || $amount <= 0) {
        $errors['amount'] = 'Enter a valid amount greater than 0.';
    } elseif ($amount < 50) {
        $errors['amount'] = 'Minimum cash out amount is ৳50.';
    } elseif ($total > (float) $user['balance']) {
        $errors['amount'] = 'Insufficient balance to cover amount + service charge (৳' . money($charge) . ').';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT * FROM agents WHERE agent_number = ? AND status = "active" LIMIT 1');
        $stmt->execute([$old['agent_number']]);
        $agent = $stmt->fetch();

        if (!$agent) {
            $errors['agent_number'] = 'No active agent found with this account number.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
                $stmt->execute([$user['id']]);
                $freshBalance = (float) $stmt->fetchColumn();

                if ($freshBalance < $total) {
                    throw new RuntimeException('Insufficient balance to cover amount + service charge.');
                }

                $txnId = generate_transaction_id('CO');

                $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?')
                    ->execute([$total, $user['id']]);

                $pdo->prepare('UPDATE agents SET balance = balance + ? WHERE id = ?')
                    ->execute([$amount, $agent['id']]);

                $pdo->prepare(
                    'INSERT INTO transactions (transaction_id, sender_id, agent_id, type, amount, charge, status)
                     VALUES (?, ?, ?, "cash_out", ?, ?, "completed")'
                )->execute([$txnId, $user['id'], $agent['id'], $amount, $charge]);

                $pdo->commit();

                $receipt = [
                    'txn_id' => $txnId,
                    'agent'  => $agent['agent_name'] . ' (' . $agent['agent_number'] . ')',
                    'amount' => $amount,
                    'charge' => $charge,
                    'total'  => $total,
                    'date'   => date('d M Y, h:i A'),
                ];
                $user = current_user($pdo);
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors['general'] = $e instanceof RuntimeException ? $e->getMessage() : 'Transaction failed. Please try again.';
                if (!($e instanceof RuntimeException)) {
                    error_log('cash_out error: ' . $e->getMessage());
                }
            }
        }
    }
}

$pageTitle = 'Cash Out';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width:560px;padding-top:30px;padding-bottom:50px;" data-charge-rate="<?= CASH_OUT_CHARGE_RATE ?>">

  <?php if ($receipt): ?>
    <div class="receipt">
      <div class="check">✓</div>
      <h3>Cash Out Successful</h3>
      <div class="receipt-row"><span>Transaction ID</span><span><?= e($receipt['txn_id']) ?></span></div>
      <div class="receipt-row"><span>Agent</span><span><?= e($receipt['agent']) ?></span></div>
      <div class="receipt-row"><span>Amount</span><span>৳<?= money($receipt['amount']) ?></span></div>
      <div class="receipt-row"><span>Service Charge</span><span>৳<?= money($receipt['charge']) ?></span></div>
      <div class="receipt-row"><span>Total Deducted</span><span>৳<?= money($receipt['total']) ?></span></div>
      <div class="receipt-row"><span>New Balance</span><span>৳<?= money($user['balance']) ?></span></div>
      <div style="margin-top:20px;display:flex;gap:10px;">
        <a href="dashboard.php" class="btn btn-outline btn-block">Dashboard</a>
        <a href="cash_out.php" class="btn btn-primary btn-block">New Cash Out</a>
      </div>
    </div>
  <?php else: ?>
    <div class="card">
      <h3>Cash Out</h3>
      <p class="muted">Available balance: ৳<?= money($user['balance']) ?> &middot; Service charge: <?= CASH_OUT_CHARGE_RATE * 100 ?>%</p>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error"><?= e($errors['general']) ?></div>
      <?php endif; ?>

      <form method="POST" action="cash_out.php" data-validate data-confirm="Confirm cash out?" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="agent_number">Agent Account Number</label>
          <input type="text" id="agent_number" name="agent_number" class="form-control <?= isset($errors['agent_number']) ? 'input-error' : '' ?>" value="<?= e($old['agent_number']) ?>" placeholder="e.g. 01911000001" required>
          <div class="form-hint">Demo agent number: 01911000001</div>
          <?php if (isset($errors['agent_number'])): ?><div class="field-error"><?= e($errors['agent_number']) ?></div><?php endif; ?>
        </div>

        <div class="form-group">
          <label for="amount">Amount (৳)</label>
          <input type="number" step="0.01" id="amount" name="amount" data-type="amount" class="form-control <?= isset($errors['amount']) ? 'input-error' : '' ?>" value="<?= e($old['amount']) ?>" required>
          <?php if (isset($errors['amount'])): ?><div class="field-error"><?= e($errors['amount']) ?></div><?php endif; ?>
        </div>

        <div class="form-hint" style="margin-bottom:18px;">
          Service charge: ৳<span id="chargePreview">0.00</span> &nbsp;|&nbsp; Total deduction: ৳<span id="totalPreview">0.00</span>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Cash Out</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
