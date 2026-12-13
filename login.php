<?php
// Login (KIDLAT-11)
require_once __DIR__ . '/includes/bootstrap.php';

// Already logged in and just opening the page: go to the dashboard.
// A submitted form is ALWAYS checked, so a wrong password never gets through.
if (current_user() && !is_post()) {
    redirect(home_for(current_user()));
}

$email = '';
$error = null;
if (is_post()) {
    verify_csrf();
    unset($_SESSION['user_id'], $_SESSION['account_id']); // forget any earlier login before checking
    $email = post('email');
    [$user, $error] = attempt_login($email, $_POST['password'] ?? '');
    if ($user) {
        audit('login', $user['email'], is_super_admin($user) ? 'Super admin logged in' : 'Customer logged in', $user);
    } else {
        audit('login_failed', strtolower($email), $error, ['id' => null, 'email' => strtolower($email)]);
    }
    if ($user) {
        login_user($user);
        redirect(home_for($user)); // super admin -> admin/index.php, customer -> dashboard.php
    }
}

auth_header('Log in');
?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <label>Email
        <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" autofocus>
    </label>
    <label>Password
        <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button class="btn btn-primary btn-block" type="submit">Log in</button>
</form>
<div class="auth-links" style="align-items: center;">
    <a class="btn btn-sm" href="index.html">← Back</a>
    <span style="display: flex; flex-direction: column; align-items: flex-end; gap: 2px;">
        <a href="forgot_password.php">Forgot password?</a>
        <span>New customer? <a href="register.php">Register</a></span>
    </span>
</div>
<?php auth_footer();
