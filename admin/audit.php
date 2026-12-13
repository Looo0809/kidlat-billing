<?php
// KIDLAT-116: audit log viewer. Read-only: there is no way to edit or delete entries from the system.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

$from = valid_date((string)($_GET['from'] ?? '')) ?? date('Y-m-d', strtotime('-30 days'));
$to = valid_date((string)($_GET['to'] ?? '')) ?? date('Y-m-d');
$action = (string)($_GET['action'] ?? '');
$actions = array_column(db_all('SELECT DISTINCT action FROM audit_log ORDER BY action'), 'action');
if ($action !== '' && !in_array($action, $actions, true)) { $action = ''; }

$sql = 'SELECT * FROM audit_log WHERE DATE(created_at) BETWEEN ? AND ?';
$params = [$from, $to];
if ($action !== '') { $sql .= ' AND action = ?'; $params[] = $action; }
$sql .= ' ORDER BY created_at DESC, id DESC LIMIT 500';
$logs = db_all($sql, $params);

admin_header('Audit Log', $user);
?>
<section class="card">
    <p class="section-note">Every change made by the super admin, plus all logins and failed login attempts, is recorded here. Entries cannot be edited or deleted.</p>
    <form method="get" class="form-grid">
        <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
        <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
        <label>Action
            <select name="action"><option value="">All actions</option>
                <?php foreach ($actions as $a): ?><option value="<?= e($a) ?>" <?= $a === $action ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $a)) ?></option><?php endforeach; ?>
            </select>
        </label>
        <button class="btn btn-primary" type="submit">Filter</button>
    </form>
</section>

<section class="card">
    <h2>Activity (<?= count($logs) ?><?= count($logs) === 500 ? '+' : '' ?>)</h2>
    <?php if (!$logs): ?><p class="muted">No activity in this period.</p><?php else: ?>
    <div class="table-wrap">
    <table data-test="audit">
        <thead><tr><th>Date and time</th><th>Who</th><th>Action</th><th>Record</th><th>Details</th><th>IP address</th></tr></thead>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td style="white-space:nowrap"><?= fmt_date($l['created_at'], 'M j, Y g:i:s A') ?></td>
                <td><?= $l['user_email'] ? e($l['user_email']) : '<span class="muted">—</span>' ?></td>
                <td><span class="badge <?= $l['action'] === 'login_failed' ? 'badge-declined' : 'badge-current' ?>"><?= e(str_replace('_', ' ', $l['action'])) ?></span></td>
                <td><?= e((string)$l['target']) ?></td>
                <td style="max-width:360px"><?= e((string)$l['details']) ?></td>
                <td class="muted"><?= e((string)$l['ip_address']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php admin_footer();
