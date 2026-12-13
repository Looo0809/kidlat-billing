<?php
// Super admin overview: totals, what needs attention, recent payments.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

$stats = db_one(
    'SELECT
        (SELECT COUNT(*) FROM users WHERE role = "customer") AS customers,
        (SELECT COUNT(*) FROM users WHERE role = "customer" AND status = "pending") AS pending,
        (SELECT COUNT(*) FROM service_accounts) AS accounts,
        (SELECT COUNT(*) FROM service_accounts WHERE user_id IS NULL) AS unregistered,
        (SELECT COUNT(*) FROM bills WHERE status = "Open") AS open_bills,
        (SELECT COALESCE(SUM(total_amount),0) FROM bills WHERE status = "Open") AS open_amount,
        (SELECT COUNT(*) FROM bills WHERE status = "Open" AND due_date < CURDATE()) AS overdue,
        (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = "Approved" AND created_at >= DATE_FORMAT(CURDATE(), "%Y-%m-01")) AS collected_month,
        (SELECT COUNT(*) FROM daily_usage WHERE flagged = 1) AS flagged,
        (SELECT COUNT(*) FROM service_accounts WHERE service_status = "notice") AS notices,
        (SELECT COUNT(*) FROM service_accounts WHERE service_status = "disconnected") AS disconnected'
);

// Accounts whose meter has not been read for 2+ days
$stale = db_all(
    'SELECT a.id, a.account_number, a.account_name, MAX(d.usage_date) AS last_reading
       FROM service_accounts a LEFT JOIN daily_usage d ON d.service_account_id = a.id
      GROUP BY a.id, a.account_number, a.account_name
     HAVING last_reading IS NULL OR last_reading < DATE_SUB(CURDATE(), INTERVAL 2 DAY)
      ORDER BY last_reading'
);

// Finished periods that have readings but no bill yet
$due = 0;
foreach (db_all('SELECT id FROM service_accounts') as $a) {
    $last = latest_bill((int)$a['id']);
    if ($last && date('Y-m-t', strtotime($last['period_end'] . ' +1 day')) < date('Y-m-d')) {
        $due++;
    }
}

$recent = db_all(
    'SELECT p.*, COALESCE(u.full_name, a.account_name) AS full_name, a.account_number, b.bill_number
       FROM payments p LEFT JOIN users u ON u.id = p.user_id JOIN bills b ON b.id = p.bill_id
       JOIN service_accounts a ON a.id = b.service_account_id
      ORDER BY p.created_at DESC, p.id DESC LIMIT 8'
);

admin_header('Overview', $user);
?>
<div class="grid grid-4">
    <section class="card stat"><span class="stat-label">Customers</span><span class="stat-value"><?= (int)$stats['customers'] ?></span><span class="stat-sub"><?= (int)$stats['pending'] ?> waiting to set a password</span></section>
    <section class="card stat"><span class="stat-label">Service accounts</span><span class="stat-value"><?= (int)$stats['accounts'] ?></span><span class="stat-sub"><?= (int)$stats['unregistered'] ?> not registered online</span></section>
    <section class="card stat"><span class="stat-label">Unpaid bills</span><span class="stat-value"><?= money($stats['open_amount']) ?></span><span class="stat-sub"><?= (int)$stats['open_bills'] ?> open · <span class="<?= $stats['overdue'] ? 'trend-up' : '' ?>"><?= (int)$stats['overdue'] ?> overdue</span></span></section>
    <section class="card stat"><span class="stat-label">Collected this month</span><span class="stat-value"><?= money($stats['collected_month']) ?></span><span class="stat-sub">Online and office payments</span></section>
</div>

<div class="grid grid-2" style="margin-top:20px">
    <section class="card">
        <h2>Needs attention</h2>
        <?php if (!$stale && !$due && !$stats['overdue'] && !$stats['flagged'] && !$stats['notices'] && !$stats['disconnected']): ?><p class="muted">Everything is up to date.</p><?php endif; ?>
        <?php if ($stats['flagged']): ?>
            <div class="alert alert-warn"><?= (int)$stats['flagged'] ?> abnormal meter reading(s) need review before billing. <a href="readings.php">Review →</a></div>
        <?php endif; ?>
        <?php if ($stats['notices'] || $stats['disconnected']): ?>
            <div class="alert alert-info"><?= (int)$stats['notices'] ?> account(s) with a disconnection notice, <?= (int)$stats['disconnected'] ?> disconnected. <a href="disconnections.php">View →</a></div>
        <?php endif; ?>
        <?php if ($due): ?>
            <div class="alert alert-warn"><?= $due ?> account(s) have a finished billing period with no bill yet.
                <a href="bills.php">Generate due bills →</a></div>
        <?php endif; ?>
        <?php if ($stats['overdue']): ?>
            <div class="alert alert-error"><?= (int)$stats['overdue'] ?> bill(s) are past their due date. <a href="bills.php?status=Overdue">View →</a></div>
        <?php endif; ?>
        <?php if ($stale): ?>
            <p><strong>Meters not read in the last 2 days</strong></p>
            <table>
                <?php foreach ($stale as $s): ?>
                    <tr><td><?= e($s['account_number']) ?> · <?= e($s['account_name']) ?></td>
                        <td class="muted"><?= $s['last_reading'] ? 'Last: ' . fmt_date($s['last_reading']) : 'No readings yet' ?></td>
                        <td class="num"><a class="btn btn-sm" href="readings.php?account=<?= (int)$s['id'] ?>">Enter reading</a></td></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head"><h2>Recent payments</h2><a href="payments.php">All payments →</a></div>
        <?php if (!$recent): ?><p class="muted">No payments yet.</p><?php else: ?>
        <table>
            <?php foreach ($recent as $p): ?>
                <tr>
                    <td><?= e($p['full_name']) ?><div class="hint"><?= e($p['account_number']) ?> · <?= fmt_date($p['created_at'], 'M j, g:i A') ?></div></td>
                    <td class="num"><?= money($p['amount']) ?></td>
                    <td><span class="badge badge-<?= strtolower(e($p['status'])) ?>"><?= e($p['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </section>
</div>
<?php admin_footer();
