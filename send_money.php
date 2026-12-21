<?php
// send_money.php  -  Transfers money from one user to another using a database transaction.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user($pdo);
$errors = [];
$receipt = null;
$old = ['recipient' => '', 'amount' => '', 'note' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $old['recipient'] = trim($_POST['recipient'] ?? '');
    $old['amount']    = trim($_POST['amount'] ?? '');
    $old['note']      = trim($_POST['note'] ?? '');
    $amount           = (float) $old['amount'];

    if (!is_valid_bd_mobile($old['recipient'])) {
        $errors['recipient'] = 'Enter a valid recipient mobile number.';
    } elseif ($old['recipient'] === $user['mobile_number']) {
        $errors['recipient'] = 'You cannot send money to your own number.';
    }

    if (!is_numeric($old['amount']) || $amount <= 0) {
        $errors['amount'] = 'Enter a valid amount greater than 0.';
    } elseif ($amount < 10) {
        $errors['amount'] = 'Minimum transfer amount is ৳10.';
    } elseif ($amount > (float) $user['balance']) {
        $errors['amount'] = 'Insufficient balance for this transfer.';
    }

    if (empty($errors)) {
        // Re-fetch recipient fresh, inside no-tx check first
        $stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE mobile_number = ? LIMIT 1');
        $stmt->execute([$old['recipient']]);
        $recipient = $stmt->fetch();

        if (!$recipient) {
            $errors['recipient'] = 'No PayEasy account found with this mobile number.';
        } else {
            try {
                $pdo->beginTransaction();

                // Lock sender row and re-check balance server-side (never trust client state)
                $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
                $stmt->execute([$user['id']]);
                $freshBalance = (float) $stmt->fetchColumn();

                if ($freshBalance < $amount) {
                    throw new RuntimeException('Insufficient balance for this transfer.');
                }

                $txnId = generate_transaction_id('SM');

                $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?')
                    ->execute([$amount, $user['id']]);

                $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')
                    ->execute([$amount, $recipient['id']]);

                $pdo->prepare(
                    'INSERT INTO transactions (transaction_id, sender_id, receiver_id, type, amount, charge, status, note)
                     VALUES (?, ?, ?, "send_money", ?, 0.00, "completed", ?)'
                )->execute([$txnId, $user['id'], $recipient['id'], $amount, $old['note']]);

                $pdo->commit();

                $receipt = [
                    'txn_id'    => $txnId,
                    'recipient' => $recipient['full_name'] . ' (' . $old['recipient'] . ')',
                    'amount'    => $amount,
                    'date'      => date('d M Y, h:i A'),
                ];
                $user = current_user($pdo); // refresh balance for display
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors['general'] = $e->getMessage() === 'Insufficient balance for this transfer.'
                    ? $e->getMessage()
                    : 'Transaction failed. Please try again.';
                if (!($e instanceof RuntimeException)) {
                    error_log('send_money error: ' . $e->getMessage());
                }
            }
        }
    }
}

$pageTitle = 'Send Money';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width:560px;padding-top:30px;padding-bottom:50px;">

  <?php if ($receipt): ?>
    <div class="receipt">
      <div class="check">✓</div>
      <h3>Money Sent Successfully</h3>
      <div class="receipt-row"><span>Transaction ID</span><span><?= e($receipt['txn_id']) ?></span></div>
      <div class="receipt-row"><span>To</span><span><?= e($receipt['recipient']) ?></span></div>
      <div class="receipt-row"><span>Amount</span><span>৳<?= money($receipt['amount']) ?></span></div>
      <div class="receipt-row"><span>Date</span><span><?= e($receipt['date']) ?></span></div>
      <div class="receipt-row"><span>New Balance</span><span>৳<?= money($user['balance']) ?></span></div>
      <div style="margin-top:20px;display:flex;gap:10px;">
        <a href="dashboard.php" class="btn btn-outline btn-block">Dashboard</a>
        <a href="send_money.php" class="btn btn-primary btn-block">Send Again</a>
      </div>
    </div>
  <?php else: ?>
    <div class="card">
      <h3>Send Money</h3>
      <p class="muted">Available balance: ৳<?= money($user['balance']) ?></p>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error"><?= e($errors['general']) ?></div>
      <?php endif; ?>

      <form method="POST" action="send_money.php" data-validate data-confirm="Confirm sending ৳<?= e($old['amount'] ?: '___') ?> to <?= e($old['recipient'] ?: 'this number') ?>?" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="recipient">Recipient Mobile Number</label>
          <input type="text" id="recipient" name="recipient" data-type="mobile" class="form-control <?= isset($errors['recipient']) ? 'input-error' : '' ?>" value="<?= e($old['recipient']) ?>" placeholder="017XXXXXXXX" required>
          <?php if (isset($errors['recipient'])): ?><div class="field-error"><?= e($errors['recipient']) ?></div><?php endif; ?>
        </div>

        <div class="form-group">
          <label for="amount">Amount (৳)</label>
          <input type="number" step="0.01" id="amount" name="amount" data-type="amount" class="form-control <?= isset($errors['amount']) ? 'input-error' : '' ?>" value="<?= e($old['amount']) ?>" required>
          <?php if (isset($errors['amount'])): ?><div class="field-error"><?= e($errors['amount']) ?></div><?php endif; ?>
        </div>

        <div class="form-group">
          <label for="note">Reference / Note (optional)</label>
          <input type="text" id="note" name="note" class="form-control" value="<?= e($old['note']) ?>" maxlength="255">
        </div>

        <button type="submit" class="btn btn-primary btn-block">Send Money</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
