<?php
// Billing logic shared by the dashboard, usage pages, bill breakdown, seeder and tests.

const CHARGE_LABELS = [
    'generation'       => 'Generation charge',
    'transmission'     => 'Transmission charge',
    'distribution'     => 'Distribution charge',
    'system_loss'      => 'System loss charge',
    'government_tax'   => 'Government taxes (VAT)',
    'universal_charge' => 'Universal charge',
    'promotion'        => 'Promotion',
    'late_fee'         => 'Late payment penalty',
    'adjustment'       => 'Adjustment',
    'reconnection_fee' => 'Reconnection fee',
];

/** Lines added after a bill was computed (shown after the regular charges). */
const EXTRA_CHARGE_TYPES = ['late_fee', 'reconnection_fee', 'adjustment'];

// ---------- settings (late fee %, reconnection fee, spike factor) ----------

function setting(string $name, string $default = ''): string
{
    static $cache = [];
    if (!array_key_exists($name, $cache)) {
        $row = db_one('SELECT value FROM settings WHERE name = ?', [$name]);
        $cache[$name] = $row ? $row['value'] : $default;
    }
    return $cache[$name];
}

function save_setting(string $name, string $value): void
{
    db_exec('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $value]);
}

/** Rates in effect on a date. */
function rates_on(string $date): array
{
    $r = db_one('SELECT * FROM rates WHERE effective_from <= ? ORDER BY effective_from DESC LIMIT 1', [$date]);
    if (!$r) {
        $r = db_one('SELECT * FROM rates ORDER BY effective_from ASC LIMIT 1');
    }
    if (!$r) {
        throw new RuntimeException('No electricity rates are configured.');
    }
    return $r;
}

/** Promotions valid on a date (kWh limit checked in compute_charges). */
function promotions_on(string $date): array
{
    return db_all(
        'SELECT * FROM promotions WHERE is_active = 1 AND valid_from <= ? AND (valid_to IS NULL OR valid_to >= ?) ORDER BY id',
        [$date, $date]
    );
}

/**
 * Pure calculation of every charge for a kWh amount.
 * Returns ['lines' => [...], 'total' => float, 'promotions' => [eligible promos]].
 *
 * Order: generation, transmission, distribution, system loss -> promotions on those
 * -> VAT on the discounted subtotal -> universal charge (not subject to VAT).
 */
function compute_charges(float $kwh, array $rate, array $promotions = []): array
{
    $kwh = max(0, round($kwh, 2));
    $base = [
        'generation'   => (float)$rate['generation_rate'],
        'transmission' => (float)$rate['transmission_rate'],
        'distribution' => (float)$rate['distribution_rate'],
        'system_loss'  => (float)$rate['system_loss_rate'],
    ];
    $lines = [];
    $amounts = [];
    $order = 1;
    foreach ($base as $type => $perKwh) {
        $amounts[$type] = round($kwh * $perKwh, 2);
        $lines[] = ['type' => $type, 'label' => CHARGE_LABELS[$type], 'rate' => $perKwh, 'amount' => $amounts[$type], 'sort' => $order++];
    }
    $subtotal = array_sum($amounts);

    $eligible = [];
    $discountTotal = 0.0;
    foreach ($promotions as $p) {
        if ($p['max_kwh'] !== null && $kwh > (float)$p['max_kwh']) {
            continue;
        }
        $target = $p['applies_to'] === 'total' ? $subtotal : ($amounts[$p['applies_to']] ?? 0);
        $discount = $p['discount_type'] === 'percent'
            ? round($target * (float)$p['discount_value'] / 100, 2)
            : round(min((float)$p['discount_value'], $target), 2);
        if ($discount <= 0) {
            continue;
        }
        // never discount below zero overall
        $discount = min($discount, round($subtotal - $discountTotal, 2));
        $discountTotal += $discount;
        $eligible[] = $p + ['discount' => $discount];
        $lines[] = ['type' => 'promotion', 'label' => 'Promo: ' . $p['title'], 'rate' => null, 'amount' => -$discount, 'sort' => $order++];
    }

    $taxable = max(0, $subtotal - $discountTotal);
    $vat = round($taxable * (float)$rate['vat_percent'] / 100, 2);
    $lines[] = ['type' => 'government_tax', 'label' => CHARGE_LABELS['government_tax'] . ' ' . rtrim(rtrim(number_format((float)$rate['vat_percent'], 2), '0'), '.') . '%', 'rate' => null, 'amount' => $vat, 'sort' => $order++];

    $uc = round($kwh * (float)$rate['universal_charge_rate'], 2);
    $lines[] = ['type' => 'universal_charge', 'label' => CHARGE_LABELS['universal_charge'], 'rate' => (float)$rate['universal_charge_rate'], 'amount' => $uc, 'sort' => $order++];

    $total = round($taxable + $vat + $uc, 2);
    return ['lines' => $lines, 'total' => $total, 'promotions' => $eligible, 'kwh' => $kwh];
}

/** All-in cost of one kWh before promotions (energy charges + VAT + universal charge). */
function cost_per_kwh(array $rate): float
{
    $energy = (float)$rate['generation_rate'] + (float)$rate['transmission_rate']
            + (float)$rate['distribution_rate'] + (float)$rate['system_loss_rate'];
    return round($energy * (1 + (float)$rate['vat_percent'] / 100) + (float)$rate['universal_charge_rate'], 4);
}

/** Estimate a bill for any kWh using today's rates and promotions. */
function estimate_bill(float $kwh, ?string $date = null): array
{
    $date = $date ?? date('Y-m-d');
    return compute_charges($kwh, rates_on($date), promotions_on($date));
}

/**
 * Create the bill for a finished period from the meter's daily usage.
 * Returns the new bill id (or the existing one if already billed).
 */
function generate_bill(int $accountId, string $periodStart, string $periodEnd, ?float $kwhOverride = null): int
{
    $existing = db_one('SELECT id FROM bills WHERE service_account_id = ? AND period_start = ?', [$accountId, $periodStart]);
    if ($existing) {
        return (int)$existing['id'];
    }
    // Normally the kWh is the sum of the meter's daily readings. The super admin can instead
    // type the period's total kWh (for example from a paper meter-reading sheet).
    $kwh = $kwhOverride ?? (float)(db_one(
        'SELECT COALESCE(SUM(kwh),0) AS k FROM daily_usage WHERE service_account_id = ? AND usage_date BETWEEN ? AND ?',
        [$accountId, $periodStart, $periodEnd]
    )['k']);
    $calc = compute_charges($kwh, rates_on($periodEnd), promotions_on($periodEnd));
    $due = date('Y-m-d', strtotime($periodEnd . ' +' . BILL_DUE_DAYS . ' days'));
    $number = 'B' . date('Ym', strtotime($periodStart)) . '-' . str_pad((string)$accountId, 5, '0', STR_PAD_LEFT);

    $pdo = db();
    $own = !$pdo->inTransaction();
    if ($own) { $pdo->beginTransaction(); }
    try {
        db_exec(
            'INSERT INTO bills (service_account_id, bill_number, period_start, period_end, due_date, kwh_consumed, total_amount, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, "Open")',
            [$accountId, $number, $periodStart, $periodEnd, $due, $kwh, $calc['total']]
        );
        $billId = (int)$pdo->lastInsertId();
        $st = $pdo->prepare('INSERT INTO bill_charges (bill_id, charge_type, label, rate, amount, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($calc['lines'] as $l) {
            $st->execute([$billId, $l['type'], $l['label'], $l['rate'], $l['amount'], $l['sort']]);
        }
        // One-time charges waiting for this account (e.g. reconnection fee, KIDLAT-113)
        foreach (db_all('SELECT * FROM account_charges WHERE service_account_id = ? AND applied_bill_id IS NULL', [$accountId]) as $ch) {
            $st->execute([$billId, $ch['charge_type'], $ch['label'], null, $ch['amount'], 60]);
            db_exec('UPDATE account_charges SET applied_bill_id = ? WHERE id = ?', [$billId, $ch['id']]);
        }
        recalc_bill_total($billId);
        if ($own) { $pdo->commit(); }
    } catch (Throwable $t) {
        if ($own) { $pdo->rollBack(); }
        throw $t;
    }
    return $billId;
}

/**
 * Bill every finished billing period that has not been billed yet, for all service accounts.
 * Used by the super admin's "Generate due bills" button and by tools/generate_bills.php.
 * Returns a list of ['account' => account number, 'start' => date, 'end' => date, 'bill_id' => id].
 */
function generate_due_bills(?array &$skipped = null): array
{
    $created = [];
    $skipped = [];
    foreach (db_all('SELECT id, account_number FROM service_accounts ORDER BY id') as $acc) {
        $last = latest_bill((int)$acc['id']);
        $first = db_one('SELECT MIN(usage_date) AS d FROM daily_usage WHERE service_account_id = ?', [$acc['id']])['d'];
        if (!$last && !$first) {
            continue; // no readings yet, nothing to bill
        }
        $start = $last ? date('Y-m-d', strtotime($last['period_end'] . ' +1 day')) : date('Y-m-01', strtotime($first));
        while (date('Y-m-t', strtotime($start)) < date('Y-m-d')) {
            $end = date('Y-m-t', strtotime($start));
            // KIDLAT-109: abnormal readings must be reviewed before the period is billed
            $flags = (int)db_one('SELECT COUNT(*) AS c FROM daily_usage WHERE service_account_id = ? AND flagged = 1 AND usage_date BETWEEN ? AND ?',
                [$acc['id'], $start, $end])['c'];
            if ($flags) {
                $skipped[] = ['account' => $acc['account_number'], 'start' => $start, 'end' => $end, 'flags' => $flags];
                break; // later periods wait too, so bills stay in order
            }
            $created[] = ['account' => $acc['account_number'], 'start' => $start, 'end' => $end,
                          'bill_id' => generate_bill((int)$acc['id'], $start, $end)];
            $start = date('Y-m-d', strtotime($end . ' +1 day'));
        }
    }
    return $created;
}

// ---------- KIDLAT-110 / 111: late fees and bill adjustments ----------

/** Total = sum of all charge lines (never below zero). */
function recalc_bill_total(int $billId): float
{
    $sum = (float)db_one('SELECT COALESCE(SUM(amount), 0) AS s FROM bill_charges WHERE bill_id = ?', [$billId])['s'];
    $total = max(0, round($sum, 2));
    db_exec('UPDATE bills SET total_amount = ? WHERE id = ?', [$total, $billId]);
    return $total;
}

function add_bill_line(int $billId, string $type, string $label, float $amount, int $sort = 70): void
{
    db_exec('INSERT INTO bill_charges (bill_id, charge_type, label, amount, sort_order) VALUES (?, ?, ?, ?, ?)',
        [$billId, $type, mb_substr($label, 0, 160), round($amount, 2), $sort]);
}

/** Add the late-payment penalty to one overdue Open bill (once). Returns the penalty, or null if not applicable. */
function apply_late_fee(int $billId): ?float
{
    $bill = db_one('SELECT * FROM bills WHERE id = ?', [$billId]);
    if (!$bill || $bill['status'] !== 'Open' || !is_overdue($bill)) {
        return null;
    }
    if (db_one('SELECT id FROM bill_charges WHERE bill_id = ? AND charge_type = "late_fee"', [$billId])) {
        return null; // already charged
    }
    $pct = (float)setting('late_fee_percent', '2');
    $fee = round((float)$bill['total_amount'] * $pct / 100, 2);
    if ($fee <= 0) {
        return null;
    }
    add_bill_line($billId, 'late_fee', 'Late payment penalty (' . rtrim(rtrim(number_format($pct, 2), '0'), '.') . '%)', $fee, 65);
    recalc_bill_total($billId);
    return $fee;
}

/** Apply the penalty to every overdue Open bill. Returns [bill_number => fee]. */
function apply_late_fees_all(): array
{
    $applied = [];
    foreach (db_all('SELECT id, bill_number FROM bills WHERE status = "Open" AND due_date < CURDATE()') as $b) {
        if (($fee = apply_late_fee((int)$b['id'])) !== null) {
            $applied[$b['bill_number']] = $fee;
        }
    }
    return $applied;
}

// ---------- KIDLAT-109: spike check for meter readings ----------

/** Returns a reason if $kwh is abnormally high for this account, else null. */
function spike_reason(int $accountId, string $date, float $kwh): ?string
{
    $avg = (float)db_one(
        'SELECT AVG(kwh) AS a FROM daily_usage
          WHERE service_account_id = ? AND usage_date < ? AND usage_date >= DATE_SUB(?, INTERVAL 30 DAY) AND flagged = 0',
        [$accountId, $date, $date]
    )['a'];
    $factor = (float)setting('spike_factor', '3');
    if ($avg > 0 && $kwh > $avg * $factor) {
        return 'About ' . number_format($kwh / $avg, 1) . 'x the normal daily usage (' . number_format($avg, 2) . ' kWh)';
    }
    return null;
}

// ---------- KIDLAT-112: official receipts ----------

function assign_or_number(int $paymentId, ?string $when = null): string
{
    $or = 'OR-' . date('Y', strtotime($when ?? 'now')) . '-' . str_pad((string)$paymentId, 6, '0', STR_PAD_LEFT);
    db_exec('UPDATE payments SET or_number = ? WHERE id = ?', [$or, $paymentId]);
    return $or;
}

/** Record an over-the-counter payment for an Open bill and issue its receipt. Returns the payment id or an error. */
function record_office_payment(int $billId, int $adminId): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $bill = db_one('SELECT b.*, a.user_id AS owner_id, a.account_name FROM bills b JOIN service_accounts a ON a.id = b.service_account_id WHERE b.id = ? FOR UPDATE', [$billId]);
        if (!$bill || $bill['status'] !== 'Open') {
            $pdo->rollBack();
            return ['error' => 'That bill is already paid.'];
        }
        db_exec('INSERT INTO payments (bill_id, user_id, amount, payment_method, cardholder_name, status, recorded_by)
                 VALUES (?, ?, ?, "office", ?, "Approved", ?)',
            [$bill['id'], $bill['owner_id'], $bill['total_amount'], $bill['account_name'], $adminId]);
        $paymentId = (int)$pdo->lastInsertId();
        $or = assign_or_number($paymentId);
        db_exec('UPDATE bills SET status = "Paid", paid_at = NOW() WHERE id = ?', [$bill['id']]);
        $pdo->commit();
        return ['payment_id' => $paymentId, 'or_number' => $or, 'bill' => $bill];
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $t;
    }
}

/** Human description of how a payment was made. */
function payment_method_label(array $p): string
{
    if (($p['payment_method'] ?? 'card') === 'office') {
        return 'Paid at office';
    }
    return trim(($p['card_brand'] ?? '') . ' ' . ucfirst((string)($p['card_type'] ?? ''))) . ' •••• ' . ($p['card_last4'] ?? '');
}

// ---------- KIDLAT-113: service status ----------

const SERVICE_STATUS_LABELS = [
    'active'       => 'Active',
    'notice'       => 'Disconnection notice',
    'disconnected' => 'Disconnected',
];

function service_status_badge(string $status): string
{
    $cls = ['active' => 'badge-paid', 'notice' => 'badge-open', 'disconnected' => 'badge-declined'][$status] ?? 'badge-open';
    return '<span class="badge ' . $cls . '">' . e(SERVICE_STATUS_LABELS[$status] ?? $status) . '</span>';
}

/** Open bills past their due date for an account. */
function overdue_bills(int $accountId): array
{
    return db_all('SELECT * FROM bills WHERE service_account_id = ? AND status = "Open" AND due_date < CURDATE() ORDER BY due_date', [$accountId]);
}

// ---------- read helpers used by the pages ----------

function account_bills(int $accountId, int $limit = 24): array
{
    $limit = max(1, min(120, $limit));
    return db_all("SELECT * FROM bills WHERE service_account_id = ? ORDER BY period_start DESC LIMIT $limit", [$accountId]);
}

function bill_for_account(int $billId, int $accountId): ?array
{
    return db_one('SELECT * FROM bills WHERE id = ? AND service_account_id = ?', [$billId, $accountId]);
}

function bill_charges(int $billId): array
{
    return db_all('SELECT * FROM bill_charges WHERE bill_id = ? ORDER BY sort_order, id', [$billId]);
}

function latest_bill(int $accountId): ?array
{
    return db_one('SELECT * FROM bills WHERE service_account_id = ? ORDER BY period_start DESC LIMIT 1', [$accountId]);
}

function open_bills(int $accountId): array
{
    return db_all('SELECT * FROM bills WHERE service_account_id = ? AND status = "Open" ORDER BY due_date ASC', [$accountId]);
}

/**
 * The billing period in progress (after the last bill) with usage so far.
 */
function current_period(int $accountId): array
{
    $last = latest_bill($accountId);
    $start = $last ? date('Y-m-d', strtotime($last['period_end'] . ' +1 day')) : date('Y-m-01');
    $end = date('Y-m-t', strtotime($start));
    $today = date('Y-m-d');
    $row = db_one(
        'SELECT COALESCE(SUM(kwh),0) AS kwh, COUNT(*) AS days, MAX(usage_date) AS last_day
           FROM daily_usage WHERE service_account_id = ? AND usage_date BETWEEN ? AND ?',
        [$accountId, $start, $end]
    );
    $daysInPeriod = (int)((strtotime($end) - strtotime($start)) / 86400) + 1;
    $daysWithData = (int)$row['days'];
    $avg = $daysWithData > 0 ? (float)$row['kwh'] / $daysWithData : 0.0;
    return [
        'start'          => $start,
        'end'            => $end,
        'kwh'            => (float)$row['kwh'],
        'days_with_data' => $daysWithData,
        'days_in_period' => $daysInPeriod,
        'last_reading'   => $row['last_day'],
        'daily_average'  => $avg,
        'projected_kwh'  => round($avg * $daysInPeriod, 1),
        'days_left'      => max(0, (int)((strtotime($end) - strtotime($today)) / 86400)),
    ];
}

function daily_usage_between(int $accountId, string $from, string $to): array
{
    return db_all(
        'SELECT usage_date, kwh FROM daily_usage WHERE service_account_id = ? AND usage_date BETWEEN ? AND ? ORDER BY usage_date',
        [$accountId, $from, $to]
    );
}

function bill_days(array $bill): int
{
    return (int)((strtotime($bill['period_end']) - strtotime($bill['period_start'])) / 86400) + 1;
}

function is_overdue(array $bill): bool
{
    return $bill['status'] === 'Open' && strtotime($bill['due_date']) < strtotime(date('Y-m-d'));
}

function status_badge(array $bill): string
{
    if ($bill['status'] === 'Paid') {
        return '<span class="badge badge-paid">Paid</span>';
    }
    return is_overdue($bill)
        ? '<span class="badge badge-overdue">Open · Overdue</span>'
        : '<span class="badge badge-open">Open</span>';
}
