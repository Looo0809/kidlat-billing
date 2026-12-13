<?php
// Super admin: change own name and password.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_super_admin();

$errors = [];
if (is_post()) {
    verify_csrf();
    if (post('action') === 'profile') {
        $name = post('full_name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors['profile'] = 'Enter a name.';
        } else {
            db_exec('UPDATE users SET full_name = ? WHERE id = ?', [$name, $user['id']]);
            audit('admin_profile_updated', $user['email'], 'Name changed to ' . $name);
            flash('success', 'Name updated.');
            redirect('settings.php');
        }
    }
    if (post('action') === 'password') {
        $row = db_one('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify((string)($_POST['current_password'] ?? ''), (string)$row['password_hash'])) {
            $errors['password'] = 'Your current password is incorrect.';
        } elseif ($problem = password_problem($new, (string)($_POST['confirm'] ?? ''))) {
            $errors['password'] = $problem;
        } else {
            db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            audit('admin_password_changed', $user['email']);
            session_regenerate_id(true);
            flash('success', 'Your password was changed.');
            redirect('settings.php');
        }
    }
}

admin_header('Settings', $user);
?>
<div class="grid grid-2">
    <section class="card">
        <h2>Profile</h2>
        <?php if (isset($errors['profile'])): ?><div class="alert alert-error"><?= e($errors['profile']) ?></div><?php endif; ?>
        <form method="post" class="form">
            <?= csrf_field() ?><input type="hidden" name="action" value="profile">
            <label>Name <input name="full_name" value="<?= e($user['full_name']) ?>" required maxlength="120"></label>
            <label>Email <input value="<?= e($user['email']) ?>" disabled></label>
            <button class="btn btn-primary" type="submit">Save</button>
        </form>
    </section>
    <section class="card">
        <h2>Change password</h2>
        <p class="hint" style="margin-bottom:12px">The super admin can't use "Forgot password", so keep this password safe. If it's lost, reset it in phpMyAdmin.</p>
        <?php if (isset($errors['password'])): ?><div class="alert alert-error"><?= e($errors['password']) ?></div><?php endif; ?>
        <form method="post" class="form">
            <?= csrf_field() ?><input type="hidden" name="action" value="password">
            <label>Current password <input type="password" name="current_password" required autocomplete="current-password"></label>
            <label>New password <input type="password" name="new_password" required minlength="8" autocomplete="new-password"></label>
            <label>Confirm new password <input type="password" name="confirm" required minlength="8" autocomplete="new-password"></label>
            <button class="btn btn-primary" type="submit">Change password</button>
        </form>
    </section>
</div>
<?php admin_footer();
