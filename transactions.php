<?php

// transactions.php - Transaction history with type/date filters and pagination.
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user($pdo);

$type = $_GET['type'] ?? '';
$date = $_GET['date'] ?? '';
$validTypes = ['', 'send_money', 'cash_out', 'mobile_recharge', 'payment', 'deposit'];
if (!in_array($type, $validTypes, true)) {
    $type = '';
}

$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$where = '(sender_id = :uid1 OR receiver_id = :uid2)';
$params = ['uid1' => $user['id'], 'uid2' => $user['id']];

if ($type !== '') {
    $where .= ' AND type = :type';
    $params['type'] = $type;
}
if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $where .= ' AND DATE(created_at) = :date';
    $params['date'] = $date;
}

// Count total for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE $where");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$stmt = $pdo->prepare(
    "SELECT * FROM transactions WHERE $where ORDER BY created_at DESC LIMIT :limit OFFSET :offset"
);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$pageTitle = 'Transaction History';
require_once __DIR__ . '/includes/header.php';

function qs(array $override = []): string
{
    $params = array_merge($_GET, $override);
    return http_build_query($params);
}
?>

<div class="container" style="padding-top:30px;padding-bottom:50px;">
  <div class="card">
    <h3>Transaction History</h3>

    <form id="filterForm" method="GET" action="transactions.php" class="filter-bar">
      <select name="type">
        <option value="">All Types</option>
        <option value="send_money" <?= $type === 'send_money' ? 'selected' : '' ?>>Send Money</option>
        <option value="cash_out" <?= $type === 'cash_out' ? 'selected' : '' ?>>Cash Out</option>
        <option value="mobile_recharge" <?= $type === 'mobile_recharge' ? 'selected' : '' ?>>Mobile Recharge</option>
        <option value="payment" <?= $type === 'payment' ? 'selected' : '' ?>>Payment</option>
        <option value="deposit" <?= $type === 'deposit' ? 'selected' : '' ?>>Deposit</option>
      </select>
      <input type="date" name="date" value="<?= e($date) ?>">
      <a href="transactions.php" class="btn btn-outline btn-sm">Reset</a>
    </form>

    <?php if (empty($rows)): ?>
      <p class="muted">No transactions found for the selected filters.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tx-table">
          <thead>
            <tr><th>Transaction ID</th><th>Type</th><th>Amount</th><th>Charge</th><th>Date</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $tx): ?>
              <?php $isOutgoing = ($tx['sender_id'] == $user['id']); ?>
              <tr>
                <td><?= e($tx['transaction_id']) ?></td>
                <td><?= e(ucwords(str_replace('_', ' ', $tx['type']))) ?></td>
                <td style="color: <?= $isOutgoing ? 'var(--danger)' : 'var(--success)' ?>; font-weight:600;">
                  <?= $isOutgoing ? '-' : '+' ?>৳<?= money($tx['amount']) ?>
                </td>
                <td>৳<?= money($tx['charge']) ?></td>
                <td><?= e(date('d M Y, h:i A', strtotime($tx['created_at']))) ?></td>
                <td><span class="badge badge-<?= e($tx['status']) ?>"><?= e(ucfirst($tx['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($totalPages > 1): ?>
        <div class="pagination">
          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a href="?<?= qs(['page' => $p]) ?>" class="<?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
