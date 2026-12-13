<?php
// Super admin: every payment attempt from every customer, with filters and totals.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

$status = in_array($_GET['status'] ?? '', ['Approved', 'Declined'], true) ? $_GET['status'] : '';
$from = valid_date((string)($_GET['from'] ?? '')) ?? date('Y-m-01', strtotime('-2 months'));
$to = valid_date((string)($_GET['to'] ?? '')) ?? date('Y-m-d');
$accFilter = (int)($_GET['account'] ?? 0);
$method = in_array($_GET['method'] ?? '', ['card', 'office'], true) ? $_GET['method'] : '';

$sql = 'SELECT p.*, COALESCE(u.full_name, a.account_name) AS full_name, u.email, a.account_number, b.bill_number, b.period_start
          FROM payments p LEFT JOIN users u ON u.id = p.user_id JOIN bills b ON b.id = p.bill_id
          JOIN service_accounts a ON a.id = b.service_account_id
         WHERE DATE(p.created_at) BETWEEN ? AND ?';
$params = [$from, $to];
if ($status) { $sql .= ' AND p.status = ?'; $params[] = $status; }
if ($accFilter) { $sql .= ' AND a.id = ?'; $params[] = $accFilter; }
if ($method) { $sql .= ' AND p.payment_method = ?'; $params[] = $method; }
$sql .= ' ORDER BY p.created_at DESC, p.id DESC LIMIT 500';
$rows = db_all($sql, $params);

$approved = array_filter($rows, fn($r) => $r['status'] === 'Approved');
$total = array_sum(array_map(fn($r) => (float)$r['amount'], $approved));
$declined = count($rows) - count($approved);
$online = array_sum(array_map(fn($r) => $r['payment_method'] === 'card' ? (float)$r['amount'] : 0, $approved));

admin_header('Payments', $user);
?>
<section class="card">
    <form method="get" class="form-grid">
        <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
        <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
        <label>Account <?= str_replace(' required', '', account_select('account', $accFilter ?: null, false, 'All accounts')) ?></label>
        <label>Method
            <select name="method"><option value="">All</option>
                <option value="card" <?= $method === 'card' ? 'selected' : '' ?>>Online (card)</option>
                <option value="office" <?= $method === 'office' ? 'selected' : '' ?>>At office</option>
            </select>
        </label>
        <label>Status
            <select name="status"><option value="">All</option>
                <option <?= $status === 'Approved' ? 'selected' : '' ?>>Approved</option>
                <option <?= $status === 'Declined' ? 'selected' : '' ?>>Declined</option>
            </select>
        </label>
        <button class="btn btn-primary" type="submit">Filter</button>
    </form>
</section>

<div class="grid grid-3">
    <section class="card stat"><span class="stat-label">Collected</span><span class="stat-value"><?= money($total) ?></span><span class="stat-sub"><?= count($approved) ?> approved · online <?= money($online) ?> · office <?= money($total - $online) ?></span></section>
    <section class="card stat"><span class="stat-label">Declined attempts</span><span class="stat-value"><?= $declined ?></span><span class="stat-sub">Customers can retry</span></section>
    <section class="card stat"><span class="stat-label">Period</span><span class="stat-value" style="font-size:1.1rem"><?= fmt_date($from) ?> – <?= fmt_date($to) ?></span></section>
</div>

<section class="card" style="margin-top:20px">
    <h2>Payments</h2>
    <?php if (!$rows): ?><p class="muted">No payments in this range.</p><?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Date</th><th>Customer</th><th>Account / bill</th><th>Paid with</th><th class="num">Amount</th><th>Status</th><th>Auth code / reason</th><th>Official receipt</th></tr></thead>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= fmt_date($r['created_at'], 'M j, Y g:i A') ?></td>
                <td><?= e($r['full_name']) ?><div class="hint"><?= $r['email'] ? e($r['email']) : 'Not registered online' ?></div></td>
                <td><?= e($r['account_number']) ?><div class="hint"><?= e($r['bill_number']) ?> · <?= fmt_date($r['period_start'], 'M Y') ?></div></td>
                <td><?= e(payment_method_label($r)) ?></td>
                <td class="num"><?= money($r['amount']) ?></td>
                <td><span class="badge badge-<?= strtolower(e($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                <td><?= $r['status'] === 'Approved' ? ($r['authorization_code'] ? '<code>' . e($r['authorization_code']) . '</code>' : '<span class="muted">—</span>') : '<span class="muted">' . e($r['decline_reason']) . '</span>' ?></td>
                <td><?= $r['or_number'] ? '<a href="receipt.php?id=' . (int)$r['id'] . '">' . e($r['or_number']) . '</a>' : '<span class="muted">—</span>' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php admin_footer();
