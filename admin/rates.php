<?php
// Super admin: electricity rates per kWh and promotions.
// New rates apply to bills whose period ENDS on or after the effective date; old bills never change.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

$rateErrors = [];
$feeErrors = [];
$promoErrors = [];
$latest = db_one('SELECT * FROM rates ORDER BY effective_from DESC LIMIT 1');
$r = [
    'effective_from' => date('Y-m-01', strtotime('first day of next month')),
    'generation_rate' => $latest['generation_rate'] ?? '', 'transmission_rate' => $latest['transmission_rate'] ?? '',
    'distribution_rate' => $latest['distribution_rate'] ?? '', 'system_loss_rate' => $latest['system_loss_rate'] ?? '',
    'universal_charge_rate' => $latest['universal_charge_rate'] ?? '', 'vat_percent' => $latest['vat_percent'] ?? '12',
];
$p = ['code' => '', 'title' => '', 'description' => '', 'applies_to' => 'total', 'discount_type' => 'percent', 'discount_value' => '', 'max_kwh' => '', 'valid_from' => date('Y-m-d'), 'valid_to' => ''];

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'fees') {
        $fees = ['late_fee_percent' => post('late_fee_percent'), 'reconnection_fee' => post('reconnection_fee'), 'spike_factor' => post('spike_factor')];
        $lf = filter_var($fees['late_fee_percent'], FILTER_VALIDATE_FLOAT);
        $rf = filter_var($fees['reconnection_fee'], FILTER_VALIDATE_FLOAT);
        $sf = filter_var($fees['spike_factor'], FILTER_VALIDATE_FLOAT);
        if ($lf === false || $lf < 0 || $lf > 25) { $feeErrors[] = 'Late payment penalty must be from 0 to 25%.'; }
        if ($rf === false || $rf < 0 || $rf > 100000) { $feeErrors[] = 'Reconnection fee must be a peso amount of 0 or more.'; }
        if ($sf === false || $sf < 1.5 || $sf > 20) { $feeErrors[] = 'Spike factor must be from 1.5 to 20.'; }
        if (empty($feeErrors)) {
            foreach (['late_fee_percent' => $lf, 'reconnection_fee' => $rf, 'spike_factor' => $sf] as $k => $v) {
                save_setting($k, rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
            }
            audit('fees_updated', 'settings', "late fee {$lf}%, reconnection fee {$rf}, spike factor {$sf}x");
            flash('success', 'Fees and thresholds saved.');
            redirect('rates.php');
        }
    }

    if ($action === 'add_rate') {
        foreach ($r as $k => $_) { $r[$k] = post($k); }
        if (!valid_date($r['effective_from'])) { $rateErrors[] = 'Enter the date the new rates start.'; }
        elseif (db_one('SELECT id FROM rates WHERE effective_from = ?', [$r['effective_from']])) { $rateErrors[] = 'There are already rates starting on that date.'; }
        foreach (['generation_rate', 'transmission_rate', 'distribution_rate', 'system_loss_rate', 'universal_charge_rate'] as $k) {
            $n = filter_var($r[$k], FILTER_VALIDATE_FLOAT);
            if ($n === false || $n < 0 || $n > 100) { $rateErrors[] = ucwords(str_replace('_', ' ', $k)) . ' must be a number from 0 to 100 (₱ per kWh).'; }
        }
        $vat = filter_var($r['vat_percent'], FILTER_VALIDATE_FLOAT);
        if ($vat === false || $vat < 0 || $vat > 50) { $rateErrors[] = 'VAT must be a percentage from 0 to 50.'; }
        if (!$rateErrors) {
            db_exec('INSERT INTO rates (effective_from, generation_rate, transmission_rate, distribution_rate, system_loss_rate, universal_charge_rate, vat_percent) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$r['effective_from'], $r['generation_rate'], $r['transmission_rate'], $r['distribution_rate'], $r['system_loss_rate'], $r['universal_charge_rate'], $r['vat_percent']]);
            audit('rates_added', 'effective ' . $r['effective_from'], 'gen ' . $r['generation_rate'] . ', trans ' . $r['transmission_rate'] . ', dist ' . $r['distribution_rate'] . ', loss ' . $r['system_loss_rate'] . ', UC ' . $r['universal_charge_rate'] . ', VAT ' . $r['vat_percent'] . '%');
            flash('success', 'New rates saved. They apply to billing periods ending on or after ' . fmt_date($r['effective_from']) . '.');
            redirect('rates.php');
        }
    }

    if ($action === 'add_promo') {
        foreach ($p as $k => $_) { $p[$k] = post($k); }
        $p['code'] = strtoupper($p['code']);
        if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $p['code'])) { $promoErrors[] = 'Code: 3–30 letters or numbers, e.g. HOLIDAY10.'; }
        elseif (db_one('SELECT id FROM promotions WHERE code = ?', [$p['code']])) { $promoErrors[] = 'That promo code already exists.'; }
        if (mb_strlen($p['title']) < 3) { $promoErrors[] = 'Enter a title.'; }
        if (mb_strlen($p['description']) < 5) { $promoErrors[] = 'Enter a short description customers will see.'; }
        if (!in_array($p['applies_to'], ['generation', 'transmission', 'distribution', 'system_loss', 'total'], true)) { $promoErrors[] = 'Choose what the promo discounts.'; }
        if (!in_array($p['discount_type'], ['percent', 'fixed'], true)) { $promoErrors[] = 'Choose percent or fixed amount.'; }
        $val = filter_var($p['discount_value'], FILTER_VALIDATE_FLOAT);
        if ($val === false || $val <= 0 || ($p['discount_type'] === 'percent' && $val > 100) || $val > 100000) { $promoErrors[] = 'Enter a discount above 0 (percent: at most 100).'; }
        $max = $p['max_kwh'] === '' ? null : filter_var($p['max_kwh'], FILTER_VALIDATE_FLOAT);
        if ($max === false || ($max !== null && $max <= 0)) { $promoErrors[] = 'kWh limit must be a positive number, or empty for no limit.'; }
        $vf = valid_date($p['valid_from']);
        $vt = $p['valid_to'] === '' ? null : valid_date($p['valid_to']);
        if (!$vf || ($p['valid_to'] !== '' && !$vt) || ($vt && $vt < $vf)) { $promoErrors[] = 'Check the promo dates.'; }
        if (!$promoErrors) {
            db_exec('INSERT INTO promotions (code, title, description, applies_to, discount_type, discount_value, max_kwh, valid_from, valid_to) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$p['code'], $p['title'], $p['description'], $p['applies_to'], $p['discount_type'], $val, $max, $vf, $vt]);
            audit('promo_added', $p['code'], $p['title'] . ': ' . $val . ($p['discount_type'] === 'percent' ? '%' : ' PHP') . ' off ' . $p['applies_to']);
            flash('success', 'Promotion ' . $p['code'] . ' added. It applies to new bills from ' . fmt_date($vf) . '.');
            redirect('rates.php');
        }
    }

    if ($action === 'toggle_promo') {
        db_exec('UPDATE promotions SET is_active = 1 - is_active WHERE id = ?', [(int)post('id')]);
        if ($pr = db_one('SELECT code, is_active FROM promotions WHERE id = ?', [(int)post('id')])) {
            audit('promo_' . ($pr['is_active'] ? 'turned_on' : 'turned_off'), $pr['code']);
        }
        flash('success', 'Promotion updated. Only bills created from now on are affected.');
        redirect('rates.php');
    }
}

$rates = db_all('SELECT * FROM rates ORDER BY effective_from DESC');
$current = rates_on(date('Y-m-d'));
$promos = db_all('SELECT * FROM promotions ORDER BY is_active DESC, valid_from DESC');
$rateFields = ['generation_rate' => 'Generation', 'transmission_rate' => 'Transmission', 'distribution_rate' => 'Distribution', 'system_loss_rate' => 'System loss', 'universal_charge_rate' => 'Universal charge'];

admin_header('Rates, Fees & Promos', $user);
?>
<section class="card">
    <h2>Fees and thresholds</h2>
    <p class="section-note">Used for the late payment penalty (KIDLAT-110), the reconnection fee (KIDLAT-113) and the abnormal-reading check (KIDLAT-109).</p>
    <?php foreach ($feeErrors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="action" value="fees">
        <label>Late payment penalty (% of bill) <input type="number" name="late_fee_percent" value="<?= e(setting('late_fee_percent', '2')) ?>" min="0" max="25" step="0.01" required></label>
        <label>Reconnection fee (₱) <input type="number" name="reconnection_fee" value="<?= e(setting('reconnection_fee', '300')) ?>" min="0" step="0.01" required></label>
        <label>Flag readings over (× normal daily usage) <input type="number" name="spike_factor" value="<?= e(setting('spike_factor', '3')) ?>" min="1.5" max="20" step="0.1" required></label>
        <button class="btn btn-primary" type="submit">Save fees</button>
    </form>
</section>

<section class="card">
    <h2>Rates per kWh</h2>
    <p class="section-note">To change prices, add new rates with a start date. Bills already created keep their charges. Today's all-in cost is <?= CURRENCY . number_format(cost_per_kwh($current), 4) ?> per kWh.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Effective from</th><?php foreach ($rateFields as $label): ?><th class="num"><?= e($label) ?></th><?php endforeach; ?><th class="num">VAT</th><th class="num">All-in / kWh</th></tr></thead>
        <?php foreach ($rates as $row): ?>
            <tr class="<?= (int)$row['id'] === (int)$current['id'] ? 'highlight' : '' ?>">
                <td><?= fmt_date($row['effective_from']) ?> <?= (int)$row['id'] === (int)$current['id'] ? '<span class="badge badge-current">In effect</span>' : ($row['effective_from'] > date('Y-m-d') ? '<span class="badge badge-open">Upcoming</span>' : '') ?></td>
                <?php foreach ($rateFields as $k => $_): ?><td class="num"><?= CURRENCY . number_format((float)$row[$k], 4) ?></td><?php endforeach; ?>
                <td class="num"><?= rtrim(rtrim($row['vat_percent'], '0'), '.') ?>%</td>
                <td class="num"><?= CURRENCY . number_format(cost_per_kwh($row), 4) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <h3 style="margin-top:20px">Add new rates</h3>
    <?php foreach ($rateErrors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_rate">
        <label>Effective from <input type="date" name="effective_from" value="<?= e($r['effective_from']) ?>" required></label>
        <?php foreach ($rateFields as $k => $label): ?>
            <label><?= e($label) ?> (₱/kWh) <input type="number" name="<?= e($k) ?>" value="<?= e($r[$k]) ?>" min="0" max="100" step="0.0001" required></label>
        <?php endforeach; ?>
        <label>VAT (%) <input type="number" name="vat_percent" value="<?= e($r['vat_percent']) ?>" min="0" max="50" step="0.01" required></label>
        <button class="btn btn-primary" type="submit">Save rates</button>
    </form>
</section>

<section class="card">
    <h2>Promotions</h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Promotion</th><th>Discount</th><th>Applies when</th><th>Valid</th><th>Status</th><th></th></tr></thead>
        <?php foreach ($promos as $pr):
            $expired = $pr['valid_to'] && $pr['valid_to'] < date('Y-m-d'); ?>
            <tr>
                <td><strong><?= e($pr['title']) ?></strong> <code><?= e($pr['code']) ?></code><div class="hint"><?= e($pr['description']) ?></div></td>
                <td><?= $pr['discount_type'] === 'percent' ? rtrim(rtrim($pr['discount_value'], '0'), '.') . '%' : money($pr['discount_value']) ?> off <?= e($pr['applies_to'] === 'total' ? 'the bill' : str_replace('_', ' ', $pr['applies_to'])) ?></td>
                <td><?= $pr['max_kwh'] !== null ? kwh($pr['max_kwh']) . ' or less' : 'Any usage' ?></td>
                <td><?= fmt_date($pr['valid_from']) ?> – <?= $pr['valid_to'] ? fmt_date($pr['valid_to']) : 'no end' ?></td>
                <td><?= $expired ? '<span class="badge badge-declined">Expired</span>' : ($pr['is_active'] ? '<span class="badge badge-paid">Active</span>' : '<span class="badge badge-open">Off</span>') ?></td>
                <td class="num">
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_promo"><input type="hidden" name="id" value="<?= (int)$pr['id'] ?>">
                        <button class="btn btn-sm" type="submit"><?= $pr['is_active'] ? 'Turn off' : 'Turn on' ?></button></form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <h3 style="margin-top:20px">Add a promotion</h3>
    <?php foreach ($promoErrors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_promo">
        <label>Code <input name="code" value="<?= e($p['code']) ?>" placeholder="HOLIDAY10" required maxlength="30"></label>
        <label>Title <input name="title" value="<?= e($p['title']) ?>" placeholder="Holiday discount" required maxlength="120"></label>
        <label style="grid-column: span 2">Description <input name="description" value="<?= e($p['description']) ?>" placeholder="10% off the whole bill in December." required maxlength="255"></label>
        <label>Discounts
            <select name="applies_to">
                <?php foreach (['total' => 'Whole bill', 'generation' => 'Generation charge', 'transmission' => 'Transmission charge', 'distribution' => 'Distribution charge', 'system_loss' => 'System loss charge'] as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= $p['applies_to'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Type
            <select name="discount_type">
                <option value="percent" <?= $p['discount_type'] === 'percent' ? 'selected' : '' ?>>Percent (%)</option>
                <option value="fixed" <?= $p['discount_type'] === 'fixed' ? 'selected' : '' ?>>Fixed amount (₱)</option>
            </select>
        </label>
        <label>Amount <input type="number" name="discount_value" value="<?= e($p['discount_value']) ?>" min="0.01" step="0.01" required></label>
        <label>Only up to kWh (optional) <input type="number" name="max_kwh" value="<?= e($p['max_kwh']) ?>" min="1" step="0.01" placeholder="no limit"></label>
        <label>Valid from <input type="date" name="valid_from" value="<?= e($p['valid_from']) ?>" required></label>
        <label>Valid to (optional) <input type="date" name="valid_to" value="<?= e($p['valid_to']) ?>"></label>
        <button class="btn btn-primary" type="submit">Add promotion</button>
    </form>
</section>
<?php admin_footer();
