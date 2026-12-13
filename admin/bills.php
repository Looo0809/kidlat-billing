<?php
// Super admin: generate bills from meter readings, create a bill from a manually typed kWh,
// mark a bill paid at the business office, delete a wrong open bill, and list all bills.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

$error = null;
$form = ['account_id' => (int)($_GET['account'] ?? 0), 'month' => date('Y-m', strtotime('first day of last month')), 'kwh' => ''];

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'generate_due') {
        $created = generate_due_bills($skipped);
        flash($created ? 'success' : 'info', $created
            ? count($created) . ' bill(s) created: ' . implode(', ', array_map(fn($c) => $c['account'] . ' (' . date('M Y', strtotime($c['start'])) . ')', $created))
            : 'No bills were due. Every finished billing period is already billed.');
        foreach ($skipped as $sk) {
            flash('warn', $sk['account'] . ' (' . date('M Y', strtotime($sk['start'])) . ') was not billed: ' . $sk['flags'] . ' flagged reading(s) need review in Meter Readings.');
        }
        $emailed = 0;
        foreach ($created as $c) {
            if (mail_new_bill((int)$c['bill_id'])) { $emailed++; }
        }
        if ($emailed) {
            flash('info', $emailed . ' customer(s) were emailed that their new bill is ready.');
        }
        if ($created) {
            audit('bills_generated', count($created) . ' bill(s)', implode(', ', array_map(fn($c) => $c['account'] . ' ' . $c['start'], $created)));
        }
        redirect('bills.php');
    }

    if ($action === 'late_fees') {
        // KIDLAT-110
        $applied = apply_late_fees_all();
        flash($applied ? 'success' : 'info', $applied
            ? 'Late payment penalty added to ' . count($applied) . ' overdue bill(s): ' . implode(', ', array_map(fn($b, $f) => $b . ' (+' . money($f) . ')', array_keys($applied), $applied))
            : 'No overdue bills without a penalty were found.');
        if ($applied) {
            audit('late_fees_applied', count($applied) . ' bill(s)', implode(', ', array_map(fn($b, $f) => $b . ' +' . $f, array_keys($applied), $applied)));
        }
        redirect('bills.php?status=Overdue');
    }

    if ($action === 'create') {
        $form = ['account_id' => (int)post('account_id'), 'month' => post('month'), 'kwh' => post('kwh')];
        $acc = db_one('SELECT * FROM service_accounts WHERE id = ?', [$form['account_id']]);
        $start = preg_match('/^\d{4}-\d{2}$/', $form['month']) ? valid_date($form['month'] . '-01') : null;
        $end = $start ? date('Y-m-t', strtotime($start)) : null;
        $kwh = $form['kwh'] === '' ? null : filter_var($form['kwh'], FILTER_VALIDATE_FLOAT);

        if (!$acc) {
            $error = 'Choose a service account.';
        } elseif (!$start) {
            $error = 'Choose the billing month.';
        } elseif ($end >= date('Y-m-d')) {
            $error = 'That billing period has not ended yet. A bill can be created from ' . fmt_date(date('Y-m-d', strtotime($end . ' +1 day'))) . '.';
        } elseif (db_one('SELECT id FROM bills WHERE service_account_id = ? AND period_start = ?', [$acc['id'], $start])) {
            $error = $acc['account_number'] . ' already has a bill for ' . date('F Y', strtotime($start)) . '.';
        } elseif ($kwh === false || ($kwh !== null && ($kwh < 0 || $kwh > 100000))) {
            $error = 'Total kWh must be a number from 0 to 100,000, or left blank to use the meter readings.';
        } else {
            $billId = generate_bill((int)$acc['id'], $start, $end, $kwh);
            $bill = db_one('SELECT * FROM bills WHERE id = ?', [$billId]);
            mail_new_bill($billId);
            audit('bill_created', $bill['bill_number'], $acc['account_number'] . ', ' . $bill['kwh_consumed'] . ' kWh, ' . $bill['total_amount'] . ($kwh === null ? ' (from readings)' : ' (typed kWh)'));
            flash('success', 'Created bill ' . $bill['bill_number'] . ' for ' . $acc['account_number'] . ': ' . kwh($bill['kwh_consumed'], 2) . ', ' . money($bill['total_amount'])
                . ($kwh === null ? ' (from meter readings).' : ' (from the kWh you entered).'));
            redirect('bills.php?account=' . $acc['id']);
        }
    }

    if ($action === 'mark_paid') {
        // KIDLAT-95 + KIDLAT-112: record the office payment and issue its official receipt
        $res = record_office_payment((int)post('bill_id'), (int)$user['id']);
        if (isset($res['error'])) {
            flash('error', $res['error']);
        } else {
            mail_payment_receipt((int)$res['payment_id']);
            audit('office_payment', $res['bill']['bill_number'], 'Paid at office, ' . $res['bill']['total_amount'] . ', ' . $res['or_number']);
            flash('success', 'Bill ' . $res['bill']['bill_number'] . ' marked as paid at the office. Official receipt ' . $res['or_number'] . ' issued.');
            $_SESSION['last_receipt'] = $res['payment_id'];
        }
        redirect('bills.php?' . http_build_query(['status' => post('return_status'), 'account' => post('return_account')]));
    }

    if ($action === 'delete') {
        $bill = db_one('SELECT * FROM bills WHERE id = ?', [(int)post('bill_id')]);
        $paid = $bill ? db_one('SELECT id FROM payments WHERE bill_id = ? AND status = "Approved"', [$bill['id']]) : null;
        if (!$bill || $bill['status'] !== 'Open' || $paid) {
            flash('error', 'Only open, unpaid bills can be deleted.');
        } else {
            db_exec('DELETE FROM bills WHERE id = ?', [$bill['id']]);
            audit('bill_deleted', $bill['bill_number'], 'Deleted open bill, ' . $bill['total_amount']);
            flash('success', 'Deleted bill ' . $bill['bill_number'] . '. You can create it again with the correct kWh.');
        }
        redirect('bills.php?' . http_build_query(['status' => post('return_status'), 'account' => post('return_account')]));
    }
}

// List
$status = in_array($_GET['status'] ?? '', ['Open', 'Paid', 'Overdue'], true) ? $_GET['status'] : '';
$filterAcc = (int)($_GET['account'] ?? 0);
$sql = 'SELECT b.*, a.account_number, a.account_name,
               (SELECT COUNT(*) FROM payments p WHERE p.bill_id = b.id AND p.status = "Approved" AND p.payment_method = "card") AS online_paid
          FROM bills b JOIN service_accounts a ON a.id = b.service_account_id WHERE 1=1';
$params = [];
if ($status === 'Overdue') { $sql .= ' AND b.status = "Open" AND b.due_date < CURDATE()'; }
elseif ($status) { $sql .= ' AND b.status = ?'; $params[] = $status; }
if ($filterAcc) { $sql .= ' AND a.id = ?'; $params[] = $filterAcc; }
$sql .= ' ORDER BY b.period_start DESC, a.account_number LIMIT 300';
$bills = db_all($sql, $params);

admin_header('Bills', $user);
if (!empty($_SESSION['last_receipt'])) {
    echo '<div class="alert alert-info">Print the customer\'s receipt: <a href="receipt.php?id=' . (int)$_SESSION['last_receipt'] . '">open official receipt →</a></div>';
    unset($_SESSION['last_receipt']);
}
?>
<div class="grid grid-2">
    <div class="stack">
    <section class="card">
        <h2>Generate due bills</h2>
        <p class="section-note">Creates a bill for every finished billing period that has meter readings but no bill yet, for all service accounts. The kWh is the sum of the daily readings. Periods with flagged readings wait until they are reviewed.</p>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="generate_due">
            <button class="btn btn-primary" type="submit">Generate due bills</button></form>
    </section>
    <section class="card">
        <h2>Late payment penalty</h2>
        <p class="section-note">Adds a <?= e(setting('late_fee_percent', '2')) ?>% penalty once to every Open bill past its due date. Change the percentage in Rates, Fees & Promos.</p>
        <form method="post" onsubmit="return confirm(<?= js_str('Add the late payment penalty to all overdue bills?') ?>)"><?= csrf_field() ?><input type="hidden" name="action" value="late_fees">
            <button class="btn btn-primary" type="submit">Apply late fees</button></form>
    </section>
    </div>

    <section class="card">
        <h2>Create a bill manually</h2>
        <p class="section-note">Pick the account and month. Leave "Total kWh" empty to use the meter readings, or type the month's total from a meter-reading sheet.</p>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="form-grid">
            <?= csrf_field() ?><input type="hidden" name="action" value="create">
            <label>Service account <?= account_select('account_id', $form['account_id'] ?: null) ?></label>
            <label>Billing month <input type="month" name="month" value="<?= e($form['month']) ?>" max="<?= date('Y-m', strtotime('first day of last month')) ?>" required></label>
            <label>Total kWh (optional) <input type="number" name="kwh" value="<?= e($form['kwh']) ?>" min="0" max="100000" step="0.01" placeholder="from readings"></label>
            <button class="btn btn-primary" type="submit">Create bill</button>
        </form>
    </section>
</div>

<section class="card" style="margin-top:20px">
    <div class="card-head">
        <h2>All bills</h2>
        <form method="get" class="inline-form">
            <?= account_select('account', $filterAcc ?: null, true, 'All accounts') ?>
            <select name="status" onchange="this.form.submit()" aria-label="Status">
                <option value="">All statuses</option>
                <?php foreach (['Open', 'Overdue', 'Paid'] as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-sm">Filter</button></noscript>
        </form>
    </div>
    <?php if (!$bills): ?><p class="muted">No bills match.</p><?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Bill</th><th>Account</th><th>Period</th><th class="num">kWh</th><th class="num">Amount</th><th>Due</th><th>Status</th><th></th></tr></thead>
        <?php foreach ($bills as $b): ?>
            <tr>
                <td><?= e($b['bill_number']) ?></td>
                <td><?= e($b['account_number']) ?><div class="hint"><?= e($b['account_name']) ?></div></td>
                <td><?= e(date('M Y', strtotime($b['period_start']))) ?></td>
                <td class="num"><?= number_format((float)$b['kwh_consumed'], 2) ?></td>
                <td class="num"><?= money($b['total_amount']) ?></td>
                <td><?= fmt_date($b['due_date']) ?></td>
                <td><?= status_badge($b) ?><?php if ($b['status'] === 'Paid'): ?><div class="hint"><?= $b['online_paid'] ? 'Online' : 'At office' ?> · <?= fmt_date($b['paid_at']) ?></div><?php endif; ?></td>
                <td>
                    <div class="table-actions">
                        <a class="btn btn-sm" href="bill.php?id=<?= (int)$b['id'] ?>"><?= $b['status'] === 'Open' ? 'Adjust' : 'View' ?></a>
                    <?php if ($b['status'] === 'Open'): ?>
                        <form method="post" onsubmit="return confirm(<?= js_str('Mark ' . $b['bill_number'] . ' as paid at the office?') ?>)">
                            <?= csrf_field() ?><input type="hidden" name="action" value="mark_paid"><input type="hidden" name="bill_id" value="<?= (int)$b['id'] ?>">
                            <input type="hidden" name="return_status" value="<?= e($status) ?>"><input type="hidden" name="return_account" value="<?= $filterAcc ?: '' ?>">
                            <button class="btn btn-sm btn-ok" type="submit">Mark paid</button>
                        </form>
                        <form method="post" onsubmit="return confirm(<?= js_str('Delete bill ' . $b['bill_number'] . '? Use this only to fix a wrong bill.') ?>)">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="bill_id" value="<?= (int)$b['id'] ?>">
                            <input type="hidden" name="return_status" value="<?= e($status) ?>"><input type="hidden" name="return_account" value="<?= $filterAcc ?: '' ?>">
                            <button class="btn btn-sm" type="submit">Delete</button>
                        </form>
                    <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php admin_footer();
