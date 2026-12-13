<?php
// Forgot password (KIDLAT-39)
require_once __DIR__ . '/includes/bootstrap.php';

$email = '';
$error = null;
if (is_post()) {
    verify_csrf();
    $email = strtolower(post('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } else {
        $user = db_one('SELECT id, full_name, email, status, role FROM users WHERE email = ?', [$email]);
        // The super admin cannot be reset from this public form (in demo mode the link is shown on screen,
        // so anyone could take over the admin). Reset it in phpMyAdmin or from the admin's Settings page.
        if ($user && $user['role'] !== 'super_admin') {
            $purpose = $user['status'] === 'pending' ? 'set' : 'reset';
            $token = create_password_token((int)$user['id'], $purpose, 60);
            mail_set_password($user, $token, $purpose);
        }
        // Same message either way, so the form does not reveal who is registered.
        flash('success', 'If an account exists for ' . $email . ', we sent an email with a password reset link. Check your inbox (and Spam folder).');
        redirect('forgot_password.php');
    }
}

auth_header('Forgot password');
?>
<p class="muted">Enter your email and we'll send you a link to choose a new password.</p>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <label>Email
        <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Send reset link</button>
</form>
<div class="auth-links"><a href="login.php">Back to login</a></div>
<?php auth_footer();
