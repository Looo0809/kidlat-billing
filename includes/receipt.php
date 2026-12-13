<?php
// KIDLAT-112: Official Receipt, shared by the customer page (receipt.php) and the admin page (admin/receipt.php).

function receipt_payment(int $paymentId): ?array
{
    return db_one(
        'SELECT p.*, b.bill_number, b.period_start, b.period_end, b.kwh_consumed, b.due_date,
                a.account_number, a.account_name, a.meter_number, a.service_address,
                u.full_name AS customer_name, u.email AS customer_email, r.full_name AS recorded_by_name
           FROM payments p
           JOIN bills b ON b.id = p.bill_id
           JOIN service_accounts a ON a.id = b.service_account_id
           LEFT JOIN users u ON u.id = p.user_id
           LEFT JOIN users r ON r.id = p.recorded_by
          WHERE p.id = ? AND p.status = "Approved" AND p.or_number IS NOT NULL',
        [$paymentId]
    );
}

function render_receipt(array $p): void
{
    ?>
    <div class="no-print" style="display:flex;gap:10px;margin-bottom:16px">
        <button class="btn btn-primary" type="button" onclick="window.print()">Print receipt</button>
    </div>
    <article class="card receipt" data-test="receipt">
        <header class="receipt-head">
            <div class="receipt-logo"><?= logo_img('dark', 'receipt-logo-img') ?></div>
            <div class="receipt-title">
                <div class="stat-label">Official Receipt</div>
                <div class="auth-code" data-test="or-number"><?= e($p['or_number']) ?></div>
            </div>
        </header>
        <dl class="kv">
            <dt>Date paid</dt><dd><?= fmt_date($p['created_at'], 'F j, Y g:i A') ?></dd>
            <dt>Received from</dt><dd><?= e($p['customer_name'] ?: $p['account_name']) ?></dd>
            <dt>Service account</dt><dd><?= e($p['account_number'] . ' · ' . $p['account_name']) ?></dd>
            <dt>Meter number</dt><dd><?= e($p['meter_number']) ?></dd>
            <dt>Service address</dt><dd><?= e($p['service_address']) ?></dd>
            <dt>Bill</dt><dd><?= e($p['bill_number']) ?> · <?= e(date('M j', strtotime($p['period_start'])) . ' – ' . date('M j, Y', strtotime($p['period_end']))) ?> · <?= kwh($p['kwh_consumed'], 2) ?></dd>
            <dt>Payment method</dt><dd><?= e(payment_method_label($p)) ?><?= $p['payment_method'] === 'office' && $p['recorded_by_name'] ? ' <span class="hint">(recorded by ' . e($p['recorded_by_name']) . ')</span>' : '' ?></dd>
            <?php if ($p['payment_method'] === 'card'): ?>
                <dt>Authorization code</dt><dd><code><?= e($p['authorization_code']) ?></code></dd>
                <dt>Gateway reference</dt><dd><code><?= e($p['gateway_reference']) ?></code></dd>
            <?php endif; ?>
        </dl>
        <div class="receipt-amount">
            <span>Amount paid</span>
            <strong data-test="receipt-amount"><?= money($p['amount']) ?></strong>
        </div>
        <p class="hint" style="margin-top:14px">This receipt was issued electronically. Keep it as proof of payment.</p>
    </article>
    <?php
}
