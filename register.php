<?php
// User registration (KIDLAT-11 / KIDLAT-37)
// The customer proves they own an electricity account with its account number
// and chooses a password right away. The account is active immediately.
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    redirect('dashboard.php');
}

$v = ['full_name' => '', 'email' => '', 'account_number' => ''];
$errors = [];

if (is_post()) {
    verify_csrf();
    foreach ($v as $k => $_) {
        $v[$k] = post($k);
    }
    $v['email'] = strtolower($v['email']);
    $v['account_number'] = strtoupper($v['account_number']);

    if (mb_strlen($v['full_name']) < 2 || mb_strlen($v['full_name']) > 120) {
        $errors['full_name'] = 'Enter your full name.';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (db_one('SELECT id FROM users WHERE email = ?', [$v['email']])) {
        $errors['email'] = 'This email is already registered. Log in or reset your password.';
    }
    if ($v['account_number'] === '') {
        $errors['account_number'] = 'Enter the account number printed on your bill.';
    }
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
    if ($problem = password_problem($password, $confirm)) {
        $errors['password'] = $problem;
    }

    $account = null;
    if (!$errors) {
        $account = db_one('SELECT * FROM service_accounts WHERE account_number = ?', [$v['account_number']]);
        if (!$account) {
            $errors['account_number'] = 'We could not find an account with that account number.';
        } elseif ($account['user_id'] !== null) {
            $errors['account_number'] = 'This service account is already registered to another user.';
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            db_exec('INSERT INTO users (full_name, email, password_hash, status) VALUES (?, ?, ?, "active")',
                [$v['full_name'], $v['email'], password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int)$pdo->lastInsertId();
            // guard against two people linking the same account at once
            $linked = db_exec('UPDATE service_accounts SET user_id = ? WHERE id = ? AND user_id IS NULL', [$userId, $account['id']]);
            if ($linked !== 1) {
                throw new RuntimeException('already linked');
            }
            $pdo->commit();
        } catch (Throwable $t) {
            $pdo->rollBack();
            $errors['account_number'] = 'This service account was just registered by someone else.';
        }
        if (!$errors) {
            audit('registered', $account['account_number'], $v['full_name'] . ' (' . $v['email'] . ')', ['id' => $userId, 'email' => $v['email']]);
            flash('success', 'Your account is ready! Log in with ' . $v['email'] . ' and the password you chose.');
            redirect('login.php');
        }
    }
}

function field_error(array $errors, string $k): string
{
    return isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
}

auth_header('Create your account');
?>
<p class="muted">You'll need your account number from a printed bill.</p>
<form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <label>Full name
        <input name="full_name" value="<?= e($v['full_name']) ?>" required maxlength="120" autocomplete="name">
        <?= field_error($errors, 'full_name') ?>
    </label>
    <label>Email
        <input type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="email">
        <?= field_error($errors, 'email') ?>
    </label>
    <label>Account number
        <input name="account_number" value="<?= e($v['account_number']) ?>" placeholder="ACC-1000-0003" required maxlength="20">
        <?= field_error($errors, 'account_number') ?>
    </label>
    <label>Password
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
        <span class="hint">At least 8 characters with a letter and a number.</span>
        <?= field_error($errors, 'password') ?>
    </label>
    <label>Confirm password
        <input type="password" name="confirm" required minlength="8" autocomplete="new-password">
    </label>
    <button class="btn btn-primary btn-block" type="submit">Register</button>
</form>
<div class="auth-links" style="align-items: center;">
    <a class="btn btn-sm" href="index.html">← Back</a>
    <span>Already registered? <a href="login.php">Log in</a></span>
</div>
<?php auth_footer();