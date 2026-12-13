<?php
// KIDLAT-115: financial and usage reports, each exportable as CSV (opens in Excel).
//  - Daily collections: amount collected per day, online and at the office
//  - Aging receivables: unpaid bills grouped by how long they are overdue
//  - Consumption: total kWh and billed amount per month
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

$type = in_array($_GET['type'] ?? '', ['collections', 'aging', 'consumption'], true) ? $_GET['type'] : 'collections';
$from = valid_date((string)($_GET['from'] ?? '')) ?? date('Y-m-01', strtotime('-2 months'));
$to = valid_date((string)($_GET['to'] ?? '')) ?? date('Y-m-d');
$asOf = valid_date((string)($_GET['as_of'] ?? '')) ?? date('Y-m-d');
if ($to < $from) { [$from, $to] = [$to, $from]; }

$headers = [];
$rows = [];
$totals = [];

if ($type === 'collections') {
    $data = db_all(
        'SELECT DATE(created_at) AS day,
                SUM(CASE WHEN payment_method = "card" THEN amount ELSE 0 END) AS online,
                SUM(CASE WHEN payment_method = "office" THEN amount ELSE 0 END) AS office,
                SUM(amount) AS total, COUNT(*) AS payments
           FROM payments WHERE status = "Approved" AND DATE(created_at) BETWEEN ? AND ?
          GROUP BY DATE(created_at) ORDER BY day',
        [$from, $to]
    );
    $headers = ['Date', 'Online (card)', 'At office', 'Total collected', 'Payments'];
    foreach ($data as $d) {
        $rows[] = [$d['day'], (float)$d['online'], (float)$d['office'], (float)$d['total'], (int)$d['payments']];
    }
    $totals = ['Total', array_sum(array_column($rows, 1)), array_sum(array_column($rows, 2)), array_sum(array_column($rows, 3)), array_sum(array_column($rows, 4))];
    $title = 'Daily collection summary';
    $money = [1, 2, 3];
} elseif ($type === 'aging') {
    // Bills that existed and were unpaid on the "as of" date
    $data = db_all(
        'SELECT a.account_number, a.account_name, b.bill_number, b.due_date, b.total_amount
           FROM bills b JOIN service_accounts a ON a.id = b.service_account_id
          WHERE DATE(b.created_at) <= ? AND b.period_end < ? AND (b.status = "Open" OR b.paid_at > ?)
          ORDER BY a.account_number, b.due_date',
        [$asOf, $asOf, $asOf . ' 23:59:59']
    );
    $buckets = ['Current' => 0, '1–30 days' => 0, '31–60 days' => 0, '61–90 days' => 0, 'Over 90 days' => 0];
    $byAccount = [];
    foreach ($data as $d) {
        $late = (int)((strtotime($asOf) - strtotime($d['due_date'])) / 86400);
        $bucket = $late <= 0 ? 'Current' : ($late <= 30 ? '1–30 days' : ($late <= 60 ? '31–60 days' : ($late <= 90 ? '61–90 days' : 'Over 90 days')));
        $key = $d['account_number'];
        $byAccount[$key] = $byAccount[$key] ?? ['name' => $d['account_name'], 'b' => array_fill_keys(array_keys($buckets), 0.0)];
        $byAccount[$key]['b'][$bucket] += (float)$d['total_amount'];
    }
    $headers = array_merge(['Account', 'Account name'], array_keys($buckets), ['Total unpaid']);
    foreach ($byAccount as $acc => $info) {
        $rows[] = array_merge([$acc, $info['name']], array_values($info['b']), [array_sum($info['b'])]);
    }
    $totals = ['Total', ''];
    for ($i = 2; $i < count($headers); $i++) { $totals[] = array_sum(array_column($rows, $i)); }
    $title = 'Aging receivables as of ' . fmt_date($asOf, 'F j, Y');
    $money = range(2, count($headers) - 1);
} else {
    $data = db_all(
        'SELECT DATE_FORMAT(period_start, "%Y-%m") AS month, COUNT(*) AS bills, SUM(kwh_consumed) AS kwh, SUM(total_amount) AS billed
           FROM bills WHERE period_start BETWEEN ? AND ?
          GROUP BY DATE_FORMAT(period_start, "%Y-%m") ORDER BY month',
        [date('Y-m-01', strtotime($from)), $to]
    );
    $headers = ['Month', 'Bills', 'Total kWh', 'Average kWh per bill', 'Total billed'];
    foreach ($data as $d) {
        $rows[] = [date('F Y', strtotime($d['month'] . '-01')), (int)$d['bills'], round((float)$d['kwh'], 2), round((float)$d['kwh'] / max(1, (int)$d['bills']), 2), (float)$d['billed']];
    }
    $sumBills = array_sum(array_column($rows, 1));
    $sumKwh = array_sum(array_column($rows, 2));
    $totals = ['Total', $sumBills, round($sumKwh, 2), $sumBills ? round($sumKwh / $sumBills, 2) : 0, array_sum(array_column($rows, 4))];
    $title = 'Consumption report';
    $money = [4];
}

// CSV export
if (($_GET['export'] ?? '') === 'csv') {
    audit('report_exported', $type, $type === 'aging' ? 'as of ' . $asOf : $from . ' to ' . $to);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="kidlat-' . $type . '-' . ($type === 'aging' ? $asOf : $from . '-to-' . $to) . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // so Excel reads ₱ and accents correctly
    fputcsv($out, [$title]);
    fputcsv($out, $headers);
    foreach ($rows as $r) {
        fputcsv($out, array_map(fn($v) => is_float($v) ? number_format($v, 2, '.', '') : $v, $r));
    }
    fputcsv($out, array_map(fn($v) => is_float($v) ? number_format($v, 2, '.', '') : $v, $totals));
    fclose($out);
    exit;
}

$fmt = function ($v, int $i) use ($money): string {
    if (in_array($i, $money, true)) { return money($v); }
    return is_float($v) ? number_format($v, 2) : e((string)$v);
};
$query = fn(array $extra = []) => 'reports.php?' . http_build_query(array_merge(['type' => $type, 'from' => $from, 'to' => $to, 'as_of' => $asOf], $extra));

admin_header('Reports', $user);
?>
<section class="card">
    <div class="inline-form" style="margin-bottom:14px">
        <?php foreach (['collections' => 'Daily collections', 'aging' => 'Aging receivables', 'consumption' => 'Consumption'] as $k => $label): ?>
            <a class="btn <?= $type === $k ? 'btn-primary' : '' ?>" href="reports.php?type=<?= e($k) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <form method="get" class="form-grid">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <?php if ($type === 'aging'): ?>
            <label>As of <input type="date" name="as_of" value="<?= e($asOf) ?>" max="<?= date('Y-m-d') ?>"></label>
        <?php else: ?>
            <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
            <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit">Show</button>
        <a class="btn" href="<?= e($query(['export' => 'csv'])) ?>">⬇ Export CSV</a>
    </form>
</section>

<section class="card">
    <h2><?= e($title) ?></h2>
    <?php if ($type !== 'aging'): ?><p class="section-note"><?= fmt_date($from) ?> – <?= fmt_date($to) ?></p><?php endif; ?>
    <?php if (!$rows): ?><p class="muted">No data for this period.</p><?php else: ?>
    <div class="table-wrap">
    <table data-test="report">
        <thead><tr><?php foreach ($headers as $i => $h): ?><th class="<?= $i >= ($type === 'aging' ? 2 : 1) ? 'num' : '' ?>"><?= e($h) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><?php foreach ($r as $i => $v): ?><td class="<?= $i >= ($type === 'aging' ? 2 : 1) ? 'num' : '' ?>"><?= $fmt($v, $i) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        <tr class="total"><?php foreach ($totals as $i => $v): ?><td class="<?= $i >= ($type === 'aging' ? 2 : 1) ? 'num' : '' ?>" <?= $i === 0 ? 'data-test="report-total-label"' : '' ?>><?= $i === 0 || $v === '' ? e((string)$v) : $fmt($v, $i) ?></td><?php endforeach; ?></tr>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php admin_footer();
