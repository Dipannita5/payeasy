<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user($pdo);
if (!$user) {
    header('Location: logout.php');
    exit;
}

// Recent 5 transactions (as sender or receiver)
$stmt = $pdo->prepare(
    'SELECT * FROM transactions
     WHERE sender_id = ? OR receiver_id = ?
     ORDER BY created_at DESC
     LIMIT 5'
);
$stmt->execute([$user['id'], $user['id']]);
$recentTx = $stmt->fetchAll();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="dash-top">
    <div>
      <div class="hello">Hello, <?= e($user['full_name']) ?> 👋</div>
      <div class="balance-label">Available Balance</div>
      <div class="balance-amount">৳ <?= money($user['balance']) ?></div>
    </div>
    <div>
      <a href="profile.php" class="btn btn-dark btn-sm">View Profile</a>
    </div>
  </div>

  <div class="quick-actions">
    <a href="send_money.php" class="action-card"><span class="ic">💸</span>Send Money</a>
    <a href="cash_out.php" class="action-card"><span class="ic">🏧</span>Cash Out</a>
    <a href="mobile_recharge.php" class="action-card"><span class="ic">📱</span>Mobile Recharge</a>
    <a href="transactions.php" class="action-card"><span class="ic">🧾</span>Transaction History</a>
  </div>

  <div class="card">
    <h3>Recent Transactions</h3>
    <?php if (empty($recentTx)): ?>
      <p class="muted">No transactions yet. Try sending money or recharging your mobile.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tx-table">
          <thead>
            <tr><th>Transaction ID</th><th>Type</th><th>Amount</th><th>Date</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($recentTx as $tx): ?>
              <?php $isOutgoing = ($tx['sender_id'] == $user['id']); ?>
              <tr>
                <td><?= e($tx['transaction_id']) ?></td>
                <td><?= e(ucwords(str_replace('_', ' ', $tx['type']))) ?></td>
                <td style="color: <?= $isOutgoing ? 'var(--danger)' : 'var(--success)' ?>; font-weight:600;">
                  <?= $isOutgoing ? '-' : '+' ?>৳<?= money($tx['amount']) ?>
                </td>
                <td><?= e(date('d M Y, h:i A', strtotime($tx['created_at']))) ?></td>
                <td><span class="badge badge-<?= e($tx['status']) ?>"><?= e(ucfirst($tx['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p style="margin-top:16px;"><a href="transactions.php" class="btn btn-outline btn-sm">View Full History</a></p>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
