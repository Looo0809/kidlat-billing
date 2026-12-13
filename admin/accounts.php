<?php
// Super admin: add service accounts, edit them, and unlink an owner.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

$errors = [];
$editId = (int)($_GET['edit'] ?? $_POST['id'] ?? 0);
$editing = $editId ? db_one('SELECT * FROM service_accounts WHERE id = ?', [$editId]) : null;
$v = $editing ?: ['account_name' => '', 'account_number' => '', 'service_address' => ''];

// The database still keeps a meter number for each account. It is filled in automatically
// from the account number (ACC-1000-0005 -> MTR-10000005) so nobody has to type it.
function auto_meter_number(string $accountNumber): string
{
    $base = substr('MTR-' . preg_replace('/[^0-9]/', '', $accountNumber), 0, 16);
    $meter = $base;
    for ($i = 2; db_one('SELECT id FROM service_accounts WHERE meter_number = ?', [$meter]); $i++) {
        $meter = $base . '-' . $i;
    }
    return $meter;
}

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'save') {
        $v = [
            'account_name'    => post('account_name'),
            'account_number'  => strtoupper(post('account_number')),
            'service_address' => post('service_address'),
        ];
        if (mb_strlen($v['account_name']) < 2 || mb_strlen($v['account_name']) > 120) { $errors[] = 'Enter the account name.'; }
        if (!preg_match('/^[A-Z0-9-]{4,20}$/', $v['account_number'])) { $errors[] = 'Account number: 4–20 letters, numbers or dashes (e.g. ACC-1000-0005).'; }
        if (mb_strlen($v['service_address']) < 5 || mb_strlen($v['service_address']) > 255) { $errors[] = 'Enter the service address.'; }
        if (db_one('SELECT id FROM service_accounts WHERE account_number = ? AND id <> ?', [$v['account_number'], $editId])) { $errors[] = 'That account number is already used.'; }

        if (!$errors) {
            if ($editing) {
                db_exec('UPDATE service_accounts SET account_name = ?, account_number = ?, service_address = ? WHERE id = ?',
                    [$v['account_name'], $v['account_number'], $v['service_address'], $editId]);
                audit('account_updated', $v['account_number'], $v['account_name'] . ', ' . $v['service_address']);
                flash('success', 'Saved changes to ' . $v['account_number'] . '.');
            } else {
                db_exec('INSERT INTO service_accounts (account_name, account_number, meter_number, service_address) VALUES (?, ?, ?, ?)',
                    [$v['account_name'], $v['account_number'], auto_meter_number($v['account_number']), $v['service_address']]);
                audit('account_added', $v['account_number'], $v['account_name']);
                flash('success', 'Added ' . $v['account_number'] . '. A customer can now register it with this account number.');
            }
            redirect('accounts.php');
        }
    }

    if ($action === 'unlink') {
        $acc = db_one('SELECT * FROM service_accounts WHERE id = ?', [(int)post('id')]);
        if ($acc && $acc['user_id']) {
            db_exec('UPDATE service_accounts SET user_id = NULL WHERE id = ?', [$acc['id']]);
            audit('account_unlinked', $acc['account_number'], 'Owner removed (user #' . $acc['user_id'] . ')');
            flash('success', 'Unlinked ' . $acc['account_number'] . '. It can now be registered or linked again.');
        }
        redirect('accounts.php');
    }
}

$accounts = db_all(
    'SELECT a.*, u.full_name AS owner_name, u.email AS owner_email,
            (SELECT MAX(usage_date) FROM daily_usage d WHERE d.service_account_id = a.id) AS last_reading,
            (SELECT COUNT(*) FROM bills b WHERE b.service_account_id = a.id AND b.status = "Open") AS open_bills
       FROM service_accounts a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.account_number'
);

admin_header('Service Accounts', $user);
?>
<section class="card">
    <div class="card-head">
        <h2><?= $editing ? 'Edit ' . e($editing['account_number']) : 'Add a service account' ?></h2>
        <?php if ($editing): ?><a href="accounts.php">Cancel editing</a><?php endif; ?>
    </div>
    <p class="section-note">A service account is one electricity connection at one address. Customers register it with its account number.</p>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$editId ?>">
        <label>Account name <input name="account_name" value="<?= e($v['account_name']) ?>" required maxlength="120"></label>
        <label>Account number <input name="account_number" value="<?= e($v['account_number']) ?>" placeholder="ACC-1000-0005" required maxlength="20"></label>
        <label style="grid-column: span 2">Service address <input name="service_address" value="<?= e($v['service_address']) ?>" required maxlength="255"></label>
        <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Add account' ?></button>
    </form>
</section>

<section class="card">
    <h2>All service accounts (<?= count($accounts) ?>)</h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Account</th><th>Address</th><th>Registered to</th><th>Service</th><th>Last reading</th><th class="num">Open bills</th><th></th></tr></thead>
        <?php foreach ($accounts as $a): ?>
            <tr>
                <td><strong><?= e($a['account_number']) ?></strong><div class="hint"><?= e($a['account_name']) ?></div></td>
                <td style="max-width:260px"><?= e($a['service_address']) ?></td>
                <td><?= $a['owner_name'] ? e($a['owner_name']) . '<div class="hint">' . e($a['owner_email']) . '</div>' : '<span class="muted">Not registered</span>' ?></td>
                <td><?= service_status_badge($a['service_status']) ?></td>
                <td><?= $a['last_reading'] ? fmt_date($a['last_reading']) : '<span class="muted">None</span>' ?></td>
                <td class="num"><?= (int)$a['open_bills'] ?></td>
                <td>
                    <div class="table-actions">
                        <a class="btn btn-sm" href="accounts.php?edit=<?= (int)$a['id'] ?>">Edit</a>
                        <a class="btn btn-sm" href="readings.php?account=<?= (int)$a['id'] ?>">Readings</a>
                        <?php if ($a['owner_name']): ?>
                        <form method="post" onsubmit="return confirm(<?= js_str('Unlink ' . $a['account_number'] . ' from ' . $a['owner_name'] . '?') ?>)">
                            <?= csrf_field() ?><input type="hidden" name="action" value="unlink"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <button class="btn btn-sm" type="submit">Unlink</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
</section>
<?php admin_footer();