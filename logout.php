<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_post()) {
    verify_csrf();
    if ($u = current_user()) {
        audit('logout', $u['email']);
    }
    logout_user();
    session_start();
    flash('success', 'You have been logged out.');
}
redirect('login.php');
