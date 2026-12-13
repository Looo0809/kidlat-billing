<?php
// KIDLAT-113: flag overdue accounts for disconnection, record disconnections, reconnect after payment.
// Flow: Active -> (overdue) send notice -> Disconnected -> (overdue bills paid) Reconnect -> Active.
// The reconnection fee is added to the account's next bill.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

if (is_post()) {
    verify_csrf();
    $acc = db_one('SELECT a.*, u.full_name AS owner_name, u.email AS owner_email FROM service_accounts a LEFT JOIN users u ON u.id = a.user_id WHERE a.id = ?', [(int)post('id')]);
    $action = post('action');
    if (!$acc) {
        flash('error', 'Service account not found.');
        redirect('disconnections.php');
    }
    $overdue = overdue_bills((int)$acc['id']);
    $overdueTotal = array_sum(array_map(fn($b) => (float)$b['total_amount'], $overdue));

    if ($action === 'notice') {
        if (!$overdue) {
            flash('error', $acc['account_number'] . ' has no overdue bills.');
        } elseif ($acc['service_status'] !== 'active') {
            flash('error', $acc['account_number'] . ' already has a notice or is disconnected.');
        } else {
            db_exec('UPDATE service_accounts SET service_status = "notice", status_changed_at = NOW() WHERE id = ?', [$acc['id']]);
            if ($acc['owner_email']) {
                send_mail($acc['owner_email'], (string)$acc['owner_name'], 'Disconnection notice for account ' . $acc['account_number'],
                    ['Your electricity account has overdue bills. To avoid disconnection of your service at ' . $acc['service_address'] . ', please pay as soon as possible.'],
                    app_url('dashboard.php'), 'Pay now',
                    ['Account' => $acc['account_number'], 'Overdue amount' => money($overdueTotal), 'Overdue bills' => (string)count($overdue)]);
            }
            audit('disconnection_notice', $acc['account_number'], 'Overdue ' . $overdueTotal . ' (' . count($overdue) . ' bill(s))');
            flash('success', 'Disconnection notice sent for ' . $acc['account_number'] . '. The customer sees it on their dashboard.');
        }
    }

    if ($action === 'disconnect') {
        if ($acc['service_status'] !== 'notice') {
            flash('error', 'Send a disconnection notice first.');
        } elseif (!$overdue) {
            flash('error', $acc['account_number'] . ' has paid its overdue bills. Cancel the notice instead.');
        } else {
            db_exec('UPDATE service_accounts SET service_status = "disconnected", status_changed_at = NOW() WHERE id = ?', [$acc['id']]);
            audit('account_disconnected', $acc['account_number'], 'Overdue ' . $overdueTotal);
            flash('success', $acc['account_number'] . ' is now marked Disconnected.');
        }
    }

    if ($action === 'cancel_notice') {
        if ($acc['service_status'] === 'notice') {
            db_exec('UPDATE service_accounts SET service_status = "active", status_changed_at = NOW() WHERE id = ?', [$acc['id']]);
            audit('notice_cancelled', $acc['account_number']);
            flash('success', 'Notice cancelled. ' . $acc['account_number'] . ' is Active.');
        }
    }

    if ($action === 'reconnect') {
        if ($acc['service_status'] !== 'disconnected') {
            flash('error', $acc['account_number'] . ' is not disconnected.');
        } elseif ($overdue) {
            flash('error', $acc['account_number'] . ' still has ' . count($overdue) . ' overdue bill(s) (' . money($overdueTotal) . '). They must be paid before reconnection.');
        } else {
            $fee = (float)setting('reconnection_fee', '300');
            $pdo = db();
            $pdo->beginTransaction();
            db_exec('UPDATE service_accounts SET service_status = "active", status_changed_at = NOW() WHERE id = ?', [$acc['id']]);
            if ($fee > 0) {
                db_exec('INSERT INTO account_charges (service_account_id, charge_type, label, amount) VALUES (?, "reconnection_fee", ?, ?)',
                    [$acc['id'], 'Reconnection fee (' . date('M j, Y') . ')', $fee]);
            }
            $pdo->commit();
            audit('account_reconnected', $acc['account_number'], 'Reconnection fee ' . $fee . ' added to next bill');
            flash('success', $acc['account_number'] . ' reconnected. A reconnection fee of ' . money($fee) . ' will be added to its next bill.');
        }
    }
    redirect('disconnections.php');
}

// Accounts with overdue bills or a non-active status
$rows = db_all(
    'SELECT a.*, u.full_name AS owner_name,
            (SELECT COUNT(*) FROM bills b WHERE b.service_account_id = a.id AND b.status = "Open" AND b.due_date < CURDATE()) AS overdue_count,
            (SELECT COALESCE(SUM(total_amount),0) FROM bills b WHERE b.service_account_id = a.id AND b.status = "Open" AND b.due_date < CURDATE()) AS overdue_total,
            (SELECT MIN(due_date) FROM bills b WHERE b.service_account_id = a.id AND b.status = "Open" AND b.due_date < CURDATE()) AS oldest_due,
            (SELECT COALESCE(SUM(amount),0) FROM account_charges c WHERE c.service_account_id = a.id AND c.applied_bill_id IS NULL) AS pending_fees
       FROM service_accounts a LEFT JOIN users u ON u.id = a.user_id
     HAVING overdue_count > 0 OR a.service_status <> "active" OR pending_fees > 0
      ORDER BY FIELD(a.service_status, "disconnected", "notice", "active"), oldest_due'
);

admin_header('Disconnections', $user);
?>
<section class="card">
    <h2>Overdue and disconnected accounts</h2>
    <p class="section-note">Send a disconnection notice to an account with overdue bills, then mark it Disconnected once service is cut. Reconnect after the overdue bills are paid; the reconnection fee (<?= money(setting('reconnection_fee', '300')) ?>) is added to the account's next bill.</p>
    <?php if (!$rows): ?><p class="muted">No overdue or disconnected accounts.</p><?php else: ?>
    <div class="table-wrap">
    <table data-test="disconnections">
        <thead><tr><th>Account</th><th>Customer</th><th class="num">Overdue</th><th>Oldest due date</th><th>Service status</th><th></th></tr></thead>
        <?php foreach ($rows as $r):
            $days = $r['oldest_due'] ? (int)((strtotime(date('Y-m-d')) - strtotime($r['oldest_due'])) / 86400) : 0; ?>
            <tr>
                <td><strong><?= e($r['account_number']) ?></strong><div class="hint"><?= e($r['service_address']) ?></div></td>
                <td><?= $r['owner_name'] ? e($r['owner_name']) : '<span class="muted">Not registered</span>' ?></td>
                <td class="num"><?= money($r['overdue_total']) ?><div class="hint"><?= (int)$r['overdue_count'] ?> bill(s)</div></td>
                <td><?= $r['oldest_due'] ? fmt_date($r['oldest_due']) . '<div class="hint">' . $days . ' day(s) late</div>' : '—' ?></td>
                <td><?= service_status_badge($r['service_status']) ?>
                    <?php if ($r['status_changed_at'] && $r['service_status'] !== 'active'): ?><div class="hint">since <?= fmt_date($r['status_changed_at']) ?></div><?php endif; ?>
                    <?php if ($r['pending_fees'] > 0): ?><div class="hint"><?= money($r['pending_fees']) ?> fee on next bill</div><?php endif; ?></td>
                <td><div class="table-actions">
                    <?php $btn = function (string $action, string $label, string $cls, string $confirm) use ($r) { ?>
                        <form method="post" onsubmit="return confirm(<?= js_str($confirm) ?>)"><?= csrf_field() ?>
                            <input type="hidden" name="action" value="<?= e($action) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm <?= e($cls) ?>" type="submit"><?= e($label) ?></button></form>
                    <?php };
                    if ($r['service_status'] === 'active' && $r['overdue_count'] > 0) { $btn('notice', 'Send notice', '', 'Send a disconnection notice to ' . $r['account_number'] . '?'); }
                    if ($r['service_status'] === 'notice') { $btn('disconnect', 'Disconnect', 'btn-danger', 'Mark ' . $r['account_number'] . ' as Disconnected?'); $btn('cancel_notice', 'Cancel notice', '', 'Cancel the notice for ' . $r['account_number'] . '?'); }
                    if ($r['service_status'] === 'disconnected') { $btn('reconnect', 'Reconnect', 'btn-ok', 'Reconnect ' . $r['account_number'] . ' and add the reconnection fee to its next bill?'); }
                    ?>
                    <a class="btn btn-sm" href="bills.php?account=<?= (int)$r['id'] ?>&amp;status=Open">Bills</a>
                </div></td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php admin_footer();
