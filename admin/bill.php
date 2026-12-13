<?php
// Super admin: one bill's charges, with adjustments.
//  - KIDLAT-111: credit memo (lowers the bill), debit memo (raises it), waive a late penalty
//  - KIDLAT-110: apply the late penalty to this bill
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

$billId = (int)($_GET['id'] ?? $_POST['bill_id'] ?? 0);
$bill = db_one('SELECT b.*, a.account_number, a.account_name, a.service_address, u.full_name AS owner_name
                  FROM bills b JOIN service_accounts a ON a.id = b.service_account_id LEFT JOIN users u ON u.id = a.user_id
                 WHERE b.id = ?', [$billId]);
if (!$bill) {
    flash('error', 'Bill not found.');
    redirect('bills.php');
}

$error = null;
$form = ['memo_type' => 'credit', 'amount' => '', 'reason' => ''];

if (is_post()) {
    verify_csrf();
    $action = post('action');
    if ($bill['status'] !== 'Open') {
        $error = 'This bill is already paid, so it can no longer be adjusted.';
    } elseif ($action === 'memo') {
        $form = ['memo_type' => post('memo_type'), 'amount' => post('amount'), 'reason' => post('reason')];
        $amount = filter_var($form['amount'], FILTER_VALIDATE_FLOAT);
        if (!in_array($form['memo_type'], ['credit', 'debit'], true)) {
            $error = 'Choose credit memo or debit memo.';
        } elseif ($amount === false || $amount <= 0 || $amount > 1000000) {
            $error = 'Enter an amount greater than zero.';
        } elseif (mb_strlen($form['reason']) < 5) {
            $error = 'Enter the reason for this adjustment (at least 5 characters).';
        } elseif ($form['memo_type'] === 'credit' && round($amount, 2) > (float)$bill['total_amount']) {
            $error = 'A credit memo cannot be more than the bill total (' . money($bill['total_amount']) . '). The total can never go below zero.';
        } else {
            $signed = $form['memo_type'] === 'credit' ? -round($amount, 2) : round($amount, 2);
            $label = ($form['memo_type'] === 'credit' ? 'Credit memo' : 'Debit memo') . ': ' . $form['reason'];
            add_bill_line($billId, 'adjustment', $label, $signed, 80);
            $total = recalc_bill_total($billId);
            audit($form['memo_type'] . '_memo', $bill['bill_number'], money($signed) . ' — ' . $form['reason'] . ' (new total ' . $total . ')');
            flash('success', ucfirst($form['memo_type']) . ' memo of ' . money(abs($signed)) . ' added. New total: ' . money($total) . '.');
            redirect('bill.php?id=' . $billId);
        }
    } elseif ($action === 'late_fee') {
        $fee = apply_late_fee($billId);
        if ($fee === null) {
            $error = 'The penalty only applies once, to an Open bill that is past its due date.';
        } else {
            audit('late_fee_applied', $bill['bill_number'], '+' . $fee);
            flash('success', 'Late payment penalty of ' . money($fee) . ' added.');
            redirect('bill.php?id=' . $billId);
        }
    } elseif ($action === 'waive') {
        $line = db_one('SELECT * FROM bill_charges WHERE id = ? AND bill_id = ? AND charge_type = "late_fee"', [(int)post('line_id'), $billId]);
        $reason = post('reason');
        if (!$line) {
            $error = 'That penalty was not found.';
        } elseif (mb_strlen($reason) < 5) {
            $error = 'Enter the reason for waiving the penalty (at least 5 characters).';
        } else {
            db_exec('DELETE FROM bill_charges WHERE id = ?', [$line['id']]);
            $total = recalc_bill_total($billId);
            audit('late_fee_waived', $bill['bill_number'], money($line['amount']) . ' — ' . $reason . ' (new total ' . $total . ')');
            flash('success', 'Penalty of ' . money($line['amount']) . ' waived. New total: ' . money($total) . '.');
            redirect('bill.php?id=' . $billId);
        }
    }
    $bill = db_one('SELECT b.*, a.account_number, a.account_name, a.service_address, u.full_name AS owner_name
                      FROM bills b JOIN service_accounts a ON a.id = b.service_account_id LEFT JOIN users u ON u.id = a.user_id WHERE b.id = ?', [$billId]);
}

$lines = bill_charges($billId);
$hasLateFee = (bool)array_filter($lines, fn($l) => $l['charge_type'] === 'late_fee');
$payments = db_all('SELECT * FROM payments WHERE bill_id = ? ORDER BY created_at DESC', [$billId]);

admin_header('Bill ' . $bill['bill_number'], $user);
?>
<p><a href="bills.php">← All bills</a></p>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<div class="grid grid-2">
    <section class="card">
        <div class="card-head"><h2><?= e($bill['bill_number']) ?> <?= status_badge($bill) ?></h2></div>
        <dl class="kv">
            <dt>Account</dt><dd><?= e($bill['account_number'] . ' · ' . $bill['account_name']) ?></dd>
            <dt>Registered to</dt><dd><?= $bill['owner_name'] ? e($bill['owner_name']) : '<span class="muted">Not registered</span>' ?></dd>
            <dt>Period</dt><dd><?= e(period_label($bill)) ?></dd>
            <dt>Consumption</dt><dd><?= kwh($bill['kwh_consumed'], 2) ?></dd>
            <dt>Due date</dt><dd><?= fmt_date($bill['due_date'], 'F j, Y') ?></dd>
        </dl>
        <table style="margin-top:16px" data-test="bill-lines">
            <thead><tr><th>Charge</th><th class="num">Amount</th><th></th></tr></thead>
            <?php foreach ($lines as $l): ?>
                <tr class="<?= $l['amount'] < 0 ? 'discount' : '' ?>">
                    <td><?= e($l['label']) ?><?= in_array($l['charge_type'], EXTRA_CHARGE_TYPES, true) ? '<div class="hint">Added ' . fmt_date($l['created_at'], 'M j, Y g:i A') . '</div>' : '' ?></td>
                    <td class="num"><?= money($l['amount']) ?></td>
                    <td class="num">
                        <?php if ($l['charge_type'] === 'late_fee' && $bill['status'] === 'Open'): ?>
                        <form method="post" class="inline-form" style="justify-content:flex-end">
                            <?= csrf_field() ?><input type="hidden" name="action" value="waive"><input type="hidden" name="bill_id" value="<?= (int)$billId ?>"><input type="hidden" name="line_id" value="<?= (int)$l['id'] ?>">
                            <input name="reason" placeholder="Reason for waiving" required minlength="5" style="width:170px">
                            <button class="btn btn-sm" type="submit">Waive</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr class="total"><td>Total amount due</td><td class="num" data-test="bill-total"><?= money($bill['total_amount']) ?></td><td></td></tr>
        </table>
    </section>

    <div class="stack">
    <?php if ($bill['status'] === 'Open'): ?>
        <section class="card">
            <h2>Add an adjustment</h2>
            <p class="section-note">Use a <strong>credit memo</strong> to lower the bill (for example a meter-reading error) or a <strong>debit memo</strong> to raise it. The customer sees the reason on their bill.</p>
            <form method="post" class="form">
                <?= csrf_field() ?><input type="hidden" name="action" value="memo"><input type="hidden" name="bill_id" value="<?= (int)$billId ?>">
                <div class="radio-group">
                    <label class="radio-card"><input type="radio" name="memo_type" value="credit" <?= $form['memo_type'] === 'credit' ? 'checked' : '' ?>> Credit memo (−)</label>
                    <label class="radio-card"><input type="radio" name="memo_type" value="debit" <?= $form['memo_type'] === 'debit' ? 'checked' : '' ?>> Debit memo (+)</label>
                </div>
                <label>Amount (₱) <input type="number" name="amount" value="<?= e($form['amount']) ?>" min="0.01" step="0.01" required></label>
                <label>Reason <input name="reason" value="<?= e($form['reason']) ?>" maxlength="140" placeholder="e.g. Meter misread on Nov 12, corrected" required></label>
                <button class="btn btn-primary" type="submit">Add adjustment</button>
            </form>
        </section>
        <?php if (is_overdue($bill) && !$hasLateFee): ?>
        <section class="card">
            <h2>Late payment penalty</h2>
            <p class="section-note">This bill is past its due date. Add the <?= e(setting('late_fee_percent', '2')) ?>% penalty?</p>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="late_fee"><input type="hidden" name="bill_id" value="<?= (int)$billId ?>">
                <button class="btn btn-primary" type="submit">Apply late fee</button></form>
        </section>
        <?php endif; ?>
    <?php else: ?>
        <section class="card"><h2>Paid</h2><p class="muted">Paid bills can't be adjusted.</p></section>
    <?php endif; ?>

        <section class="card">
            <h2>Payments</h2>
            <?php if (!$payments): ?><p class="muted">No payments yet.</p><?php else: ?>
            <table>
                <?php foreach ($payments as $p): ?>
                    <tr><td><?= fmt_date($p['created_at'], 'M j, Y g:i A') ?><div class="hint"><?= e(payment_method_label($p)) ?></div></td>
                        <td class="num"><?= money($p['amount']) ?></td>
                        <td><span class="badge badge-<?= strtolower(e($p['status'])) ?>"><?= e($p['status']) ?></span></td>
                        <td class="num"><?= $p['or_number'] ? '<a href="receipt.php?id=' . (int)$p['id'] . '">' . e($p['or_number']) . '</a>' : '' ?></td></tr>
                <?php endforeach; ?>
            </table>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php admin_footer();
