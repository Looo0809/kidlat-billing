<?php
// Super admin: meter readings.
//  - KIDLAT-92: manually input kWh per day for any service account
//  - KIDLAT-109: import readings from a CSV file, reject invalid rows, flag abnormal spikes for review
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

/** The bill that already covers a date, if any (billed days can't be changed). */
function billed_on(int $accountId, string $date): ?array
{
    return db_one('SELECT * FROM bills WHERE service_account_id = ? AND ? BETWEEN period_start AND period_end', [$accountId, $date]);
}

/** Save one reading (insert or replace), flagging it if it is an abnormal spike. Returns the flag reason or null. */
function save_reading(int $accountId, string $date, float $kwh): ?string
{
    $reason = spike_reason($accountId, $date, $kwh);
    db_exec('INSERT INTO daily_usage (service_account_id, usage_date, kwh, flagged, flag_reason) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE kwh = VALUES(kwh), flagged = VALUES(flagged), flag_reason = VALUES(flag_reason)',
        [$accountId, $date, round($kwh, 2), $reason ? 1 : 0, $reason]);
    return $reason;
}

// Sample CSV for the import
if (($_GET['download'] ?? '') === 'sample') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="meter-readings-sample.csv"');
    $acc = db_all('SELECT account_number FROM service_accounts ORDER BY account_number LIMIT 2');
    echo "account_number,date,kwh\r\n";
    foreach ($acc as $a) {
        echo $a['account_number'] . ',' . date('Y-m-d') . ",8.50\r\n";
    }
    exit;
}

$accountId = (int)($_POST['account_id'] ?? $_GET['account'] ?? 0);
$account = $accountId ? db_one('SELECT * FROM service_accounts WHERE id = ?', [$accountId]) : null;
$form = ['usage_date' => date('Y-m-d', strtotime('-1 day')), 'kwh' => '', 'date_to' => ''];
$error = null;
$import = null;

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'import') {
        // KIDLAT-109: CSV import with validation
        $file = $_FILES['csv'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            $error = 'Choose a CSV file to upload.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $error = 'The file is too large (2 MB max).';
        } else {
            $import = ['saved' => 0, 'flagged' => [], 'rejected' => []];
            $accounts = [];
            foreach (db_all('SELECT id, account_number FROM service_accounts') as $a) {
                $accounts[strtoupper($a['account_number'])] = (int)$a['id'];
            }
            $fh = fopen($file['tmp_name'], 'r');
            $line = 0;
            while (($row = fgetcsv($fh)) !== false && $line < 5000) {
                $line++;
                $row = array_map(fn($v) => trim((string)$v, " \t\n\r\0\x0B\xEF\xBB\xBF"), $row);
                if ($line === 1 && isset($row[0]) && stripos($row[0], 'account') !== false) {
                    continue; // header row
                }
                if (count($row) < 3 || implode('', $row) === '') {
                    if (implode('', $row) !== '') { $import['rejected'][] = [$line, implode(',', $row), 'Needs 3 columns: account_number, date, kwh']; }
                    continue;
                }
                [$accNo, $date, $kwhRaw] = $row;
                $accId = $accounts[strtoupper($accNo)] ?? null;
                $d = valid_date($date);
                $kwh = filter_var($kwhRaw, FILTER_VALIDATE_FLOAT);
                $why = null;
                if (!$accId) { $why = 'Unknown account number'; }
                elseif (!$d) { $why = 'Invalid date (use YYYY-MM-DD)'; }
                elseif ($d > date('Y-m-d')) { $why = 'Future date'; }
                elseif ($kwh === false) { $why = 'kWh is not a number'; }
                elseif ($kwh < 0) { $why = 'Negative reading'; }
                elseif ($kwh > 1000) { $why = 'Over 1,000 kWh in one day'; }
                elseif ($b = billed_on($accId, $d)) { $why = 'Already on bill ' . $b['bill_number']; }
                if ($why) {
                    $import['rejected'][] = [$line, $accNo . ', ' . $date . ', ' . $kwhRaw, $why];
                    continue;
                }
                $reason = save_reading($accId, $d, (float)$kwh);
                $import['saved']++;
                if ($reason) { $import['flagged'][] = [$line, $accNo . ', ' . $d . ', ' . number_format((float)$kwh, 2) . ' kWh', $reason]; }
            }
            fclose($fh);
            audit('readings_imported', $file['name'], $import['saved'] . ' saved, ' . count($import['flagged']) . ' flagged, ' . count($import['rejected']) . ' rejected');
        }
    } elseif (in_array($action, ['approve_flag', 'delete_flag'], true)) {
        $r = db_one('SELECT d.*, a.account_number FROM daily_usage d JOIN service_accounts a ON a.id = d.service_account_id WHERE d.id = ? AND d.flagged = 1', [(int)post('reading_id')]);
        if ($r && $action === 'approve_flag') {
            db_exec('UPDATE daily_usage SET flagged = 0, flag_reason = CONCAT("Reviewed: ", COALESCE(flag_reason, "")) WHERE id = ?', [$r['id']]);
            audit('reading_approved', $r['account_number'], 'Approved ' . $r['kwh'] . ' kWh on ' . $r['usage_date']);
            flash('success', 'Reading approved. It will be included in the bill.');
        } elseif ($r) {
            db_exec('DELETE FROM daily_usage WHERE id = ?', [$r['id']]);
            audit('reading_deleted', $r['account_number'], 'Deleted flagged ' . $r['kwh'] . ' kWh on ' . $r['usage_date']);
            flash('success', 'Flagged reading deleted. Enter the correct reading for that day.');
        }
        redirect('readings.php' . ($accountId ? '?account=' . $accountId : ''));
    } elseif (!$account) {
        $error = 'Choose a service account.';
    } elseif ($action === 'save') {
        $form = ['usage_date' => post('usage_date'), 'kwh' => post('kwh'), 'date_to' => post('date_to')];
        $from = valid_date($form['usage_date']);
        $to = $form['date_to'] === '' ? $from : valid_date($form['date_to']);
        $kwh = filter_var($form['kwh'], FILTER_VALIDATE_FLOAT);

        if (!$from || !$to) {
            $error = 'Enter a valid date.';
        } elseif ($to < $from) {
            $error = 'The "to" date must be on or after the first date.';
        } elseif ($to > date('Y-m-d')) {
            $error = 'You cannot enter readings for future dates.';
        } elseif ((strtotime($to) - strtotime($from)) / 86400 > 62) {
            $error = 'Enter at most 62 days at a time.';
        } elseif ($kwh === false || $kwh < 0 || $kwh > 1000) {
            $error = 'kWh per day must be a number from 0 to 1,000 (negative readings are not allowed).';
        } else {
            $billed = null;
            for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                if ($b = billed_on($accountId, $d)) { $billed = [$d, $b]; break; }
            }
            if ($billed) {
                $error = 'The reading for ' . fmt_date($billed[0]) . ' is already on bill ' . $billed[1]['bill_number'] . ' and can no longer be changed.';
            } else {
                $n = 0; $flags = 0;
                for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
                    if (save_reading($accountId, $d, (float)$kwh)) { $flags++; }
                    $n++;
                }
                audit('reading_saved', $account['account_number'], $n . ' day(s) at ' . number_format($kwh, 2) . ' kWh from ' . $from . ($to !== $from ? ' to ' . $to : ''));
                flash($flags ? 'warn' : 'success', "Saved $n reading(s) of " . number_format($kwh, 2) . ' kWh for ' . $account['account_number'] . '.'
                    . ($flags ? " $flags reading(s) look abnormally high and were flagged for review." : ''));
                redirect('readings.php?account=' . $accountId);
            }
        }
    } elseif ($action === 'delete') {
        $date = valid_date(post('usage_date'));
        if ($date && billed_on($accountId, $date)) {
            $error = 'That reading is already billed and cannot be deleted.';
        } elseif ($date) {
            db_exec('DELETE FROM daily_usage WHERE service_account_id = ? AND usage_date = ?', [$accountId, $date]);
            audit('reading_deleted', $account['account_number'], 'Deleted reading for ' . $date);
            flash('success', 'Deleted the reading for ' . fmt_date($date) . '.');
            redirect('readings.php?account=' . $accountId);
        }
    }
}

$flagged = db_all('SELECT d.*, a.account_number, a.account_name FROM daily_usage d JOIN service_accounts a ON a.id = d.service_account_id
                    WHERE d.flagged = 1 ORDER BY d.usage_date DESC');

admin_header('Meter Readings', $user);
?>
<?php if ($import): ?>
<section class="card" data-test="import-result">
    <h2>Import result</h2>
    <div class="grid grid-3">
        <div class="stat"><span class="stat-label">Saved</span><span class="stat-value trend-down"><?= (int)$import['saved'] ?></span></div>
        <div class="stat"><span class="stat-label">Flagged for review</span><span class="stat-value" style="color:var(--warn)"><?= count($import['flagged']) ?></span></div>
        <div class="stat"><span class="stat-label">Rejected</span><span class="stat-value trend-up"><?= count($import['rejected']) ?></span></div>
    </div>
    <?php foreach (['flagged' => 'Flagged (saved, but must be reviewed before billing)', 'rejected' => 'Rejected (not saved)'] as $k => $title): if ($import[$k]): ?>
        <h3 style="margin-top:16px"><?= e($title) ?></h3>
        <table><thead><tr><th>Line</th><th>Row</th><th>Reason</th></tr></thead>
        <?php foreach ($import[$k] as [$ln, $rowText, $why]): ?><tr><td><?= (int)$ln ?></td><td><code><?= e($rowText) ?></code></td><td><?= e($why) ?></td></tr><?php endforeach; ?>
        </table>
    <?php endif; endforeach; ?>
</section>
<?php endif; ?>

<?php if ($flagged): ?>
<section class="card" style="border-color:#f6dca5">
    <h2>⚠ Readings waiting for review (<?= count($flagged) ?>)</h2>
    <p class="section-note">These readings are much higher than the account's normal daily usage. Bills for their billing period won't be generated until each one is approved or deleted.</p>
    <div class="table-wrap">
    <table data-test="flagged">
        <thead><tr><th>Account</th><th>Date</th><th class="num">kWh</th><th>Why it was flagged</th><th></th></tr></thead>
        <?php foreach ($flagged as $f): ?>
            <tr>
                <td><?= e($f['account_number']) ?><div class="hint"><?= e($f['account_name']) ?></div></td>
                <td><?= fmt_date($f['usage_date']) ?></td>
                <td class="num"><strong><?= number_format((float)$f['kwh'], 2) ?></strong></td>
                <td><?= e($f['flag_reason']) ?></td>
                <td><div class="table-actions">
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="approve_flag"><input type="hidden" name="reading_id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="account_id" value="<?= (int)$accountId ?>">
                        <button class="btn btn-sm btn-ok" type="submit">Approve</button></form>
                    <form method="post" onsubmit="return confirm(<?= js_str('Delete the ' . $f['kwh'] . ' kWh reading for ' . $f['account_number'] . ' on ' . fmt_date($f['usage_date']) . '?') ?>)"><?= csrf_field() ?><input type="hidden" name="action" value="delete_flag"><input type="hidden" name="reading_id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="account_id" value="<?= (int)$accountId ?>">
                        <button class="btn btn-sm" type="submit">Delete</button></form>
                </div></td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
</section>
<?php endif; ?>

<div class="grid grid-2">
<section class="card">
    <h2>Enter a meter reading</h2>
    <p class="section-note">Type how many kWh the meter recorded for a day. To enter the same amount for several days, also fill in "To date". Days already on a bill are locked.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="get" class="inline-form" style="margin-bottom:14px">
        <label>Service account <?= account_select('account', $accountId ?: null, true) ?></label>
        <noscript><button class="btn btn-sm">Open</button></noscript>
    </form>
    <?php if ($account): ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="account_id" value="<?= (int)$accountId ?>">
        <label>Date <input type="date" name="usage_date" value="<?= e($form['usage_date']) ?>" max="<?= date('Y-m-d') ?>" required></label>
        <label>To date (optional) <input type="date" name="date_to" value="<?= e($form['date_to']) ?>" max="<?= date('Y-m-d') ?>"></label>
        <label>kWh used per day <input type="number" name="kwh" value="<?= e($form['kwh']) ?>" min="0" max="1000" step="0.01" placeholder="e.g. 8.50" required></label>
        <button class="btn btn-primary" type="submit">Save reading</button>
    </form>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Import readings (CSV)</h2>
    <p class="section-note">Upload a file with the columns <code>account_number, date, kwh</code> (date as YYYY-MM-DD). Each row is checked: unknown accounts, invalid or future dates, negative readings and already-billed days are rejected, and readings over <?= e(setting('spike_factor', '3')) ?>× the account's normal daily usage are flagged for review.</p>
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="action" value="import"><input type="hidden" name="account_id" value="<?= (int)$accountId ?>">
        <label style="grid-column: span 2">CSV file <input type="file" name="csv" accept=".csv,text/csv" required></label>
        <button class="btn btn-primary" type="submit">Import</button>
    </form>
    <p class="hint" style="margin-top:10px"><a href="readings.php?download=sample">Download a sample CSV</a></p>
</section>
</div>

<?php if ($account):
    $period = current_period($accountId);
    $readings = db_all('SELECT d.usage_date, d.kwh, d.flagged,
                               (SELECT bill_number FROM bills b WHERE b.service_account_id = d.service_account_id AND d.usage_date BETWEEN b.period_start AND b.period_end) AS bill_number
                          FROM daily_usage d WHERE d.service_account_id = ? ORDER BY d.usage_date DESC LIMIT 45', [$accountId]); ?>
<div class="grid grid-3" style="margin-top:20px">
    <section class="card stat"><span class="stat-label">Account</span><span class="stat-value" style="font-size:1.15rem"><?= e($account['account_number']) ?></span><span class="stat-sub"><?= e($account['account_name']) ?></span></section>
    <section class="card stat"><span class="stat-label">Current period</span><span class="stat-value"><?= kwh($period['kwh'], 1) ?></span><span class="stat-sub"><?= fmt_date($period['start'], 'M j') ?> – <?= fmt_date($period['end'], 'M j') ?> · <?= (int)$period['days_with_data'] ?> of <?= (int)$period['days_in_period'] ?> days read</span></section>
    <section class="card stat"><span class="stat-label">Last reading</span><span class="stat-value" style="font-size:1.15rem"><?= $period['last_reading'] ? fmt_date($period['last_reading']) : '—' ?></span><span class="stat-sub"><?= $readings ? kwh($readings[0]['kwh'], 2) : 'No readings yet' ?></span></section>
</div>

<section class="card" style="margin-top:20px">
    <h2>Latest readings</h2>
    <?php if (!$readings): ?><p class="muted">No readings yet for this account.</p><?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Date</th><th class="num">kWh</th><th>Status</th><th></th></tr></thead>
        <?php foreach ($readings as $r): ?>
            <tr>
                <td><?= fmt_date($r['usage_date'], 'D, M j, Y') ?></td>
                <td class="num"><?= number_format((float)$r['kwh'], 2) ?></td>
                <td><?= $r['bill_number'] ? '<span class="badge badge-paid">On bill ' . e($r['bill_number']) . '</span>'
                       : ($r['flagged'] ? '<span class="badge badge-open">Flagged</span>' : '<span class="badge badge-current">Current period</span>') ?></td>
                <td class="num">
                    <?php if (!$r['bill_number']): ?>
                    <form method="post" onsubmit="return confirm(<?= js_str('Delete the reading for ' . fmt_date($r['usage_date']) . '?') ?>)">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
                        <input type="hidden" name="account_id" value="<?= (int)$accountId ?>"><input type="hidden" name="usage_date" value="<?= e($r['usage_date']) ?>">
                        <button class="btn btn-sm" type="submit">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php endif;
admin_footer();