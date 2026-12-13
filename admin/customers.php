<?php
// Super admin: list customers, unlock a locked login, send a password link.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

if (is_post()) {
    verify_csrf();
    $target = db_one('SELECT * FROM users WHERE id = ? AND role = "customer"', [(int)post('id')]);
    if (!$target) {
        flash('error', 'Customer not found.');
        redirect('customers.php');
    }

    if (post('action') === 'unlock') {
        db_exec('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?', [$target['id']]);
        audit('customer_unlocked', $target['email']);
        flash('success', $target['full_name'] . ' can log in again.');
    }

    if (post('action') === 'send_link') {
        $purpose = $target['status'] === 'pending' ? 'set' : 'reset';
        $token = create_password_token((int)$target['id'], $purpose, 24 * 60);
        $sent = mail_set_password($target, $token, $purpose);
        audit('password_link_sent', $target['email'], $purpose === 'set' ? 'Set-password link' : 'Reset link');
        flash($sent ? 'success' : 'error', $sent ? 'Password link emailed to ' . $target['email'] . '.' : 'The email could not be sent. Check the email settings in config/config.php.');
    }
    redirect('customers.php');
}

$q = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT u.*,
               (SELECT GROUP_CONCAT(account_number ORDER BY account_number SEPARATOR ", ") FROM service_accounts a WHERE a.user_id = u.id) AS accounts,
               (SELECT COUNT(*) FROM payments p WHERE p.user_id = u.id AND p.status = "Approved") AS payments,
               (SELECT MAX(created_at) FROM payments p WHERE p.user_id = u.id) AS last_payment
          FROM users u WHERE u.role = "customer"';
$params = [];
if ($q !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR EXISTS (SELECT 1 FROM service_accounts a WHERE a.user_id = u.id AND a.account_number LIKE ?))';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY u.created_at DESC';
$customers = db_all($sql, $params);

admin_header('Customers', $user);
?>
<section class="card">
    <div class="card-head">
        <h2>Customers (<?= count($customers) ?>)</h2>
        <form method="get" class="inline-form">
            <label class="sr-only" for="q">Search</label>
            <input id="q" name="q" value="<?= e($q) ?>" placeholder="Name, email or account no.">
            <button class="btn btn-sm" type="submit">Search</button>
            <?php if ($q !== ''): ?><a href="customers.php">Clear</a><?php endif; ?>
        </form>
    </div>
    <?php if (!$customers): ?><p class="muted">No customers found.</p><?php else: ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Customer</th><th>Service accounts</th><th>Status</th><th class="num">Payments</th><th>Registered</th><th></th></tr></thead>
        <?php foreach ($customers as $c):
            $locked = $c['locked_until'] && strtotime($c['locked_until']) > time(); ?>
            <tr>
                <td><strong><?= e($c['full_name']) ?></strong><div class="hint"><?= e($c['email']) ?></div></td>
                <td><?= $c['accounts'] ? e($c['accounts']) : '<span class="muted">None</span>' ?></td>
                <td>
                    <?php if ($locked): ?><span class="badge badge-declined">Locked</span>
                    <?php elseif ($c['status'] === 'pending'): ?><span class="badge badge-open">No password yet</span>
                    <?php else: ?><span class="badge badge-paid">Active</span><?php endif; ?>
                </td>
                <td class="num"><?= (int)$c['payments'] ?><?php if ($c['last_payment']): ?><div class="hint">last <?= fmt_date($c['last_payment'], 'M j') ?></div><?php endif; ?></td>
                <td><?= fmt_date($c['created_at']) ?></td>
                <td>
                    <div class="table-actions">
                        <?php if ($locked): ?>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unlock"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button class="btn btn-sm btn-ok" type="submit">Unlock</button></form>
                        <?php endif; ?>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="send_link"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button class="btn btn-sm" type="submit"><?= $c['status'] === 'pending' ? 'Send set-password link' : 'Send reset link' ?></button></form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php admin_footer();
