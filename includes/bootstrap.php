<?php
// Loaded at the top of every page.
require_once __DIR__ . '/../config/config.php';

// ---------- Production safety ----------
// Online: never show PHP errors to visitors (they can reveal file paths and settings); log them instead.
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/billing.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/admin_layout.php';
require_once __DIR__ . '/mailer.php';

if (PHP_SAPI !== 'cli') {
    // Send everyone to the secure https:// address
    if (FORCE_HTTPS && !is_https()) {
        header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
        exit;
    }
    // Basic security headers
    header('X-Frame-Options: SAMEORIGIN');                 // no embedding in other sites (clickjacking)
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => is_https(),
    ]);
    session_name('kidlat_session');
    session_start();
}

// ---------- Session timeout: log out after 5 minutes of inactivity ----------
if (!defined('SESSION_TIMEOUT')) {
    define('SESSION_TIMEOUT', 5 * 60); // seconds
}

if (PHP_SAPI !== 'cli' && !empty($_SESSION['user_id'])) {
    $idle = time() - (int)($_SESSION['last_activity'] ?? time());
    if ($idle > SESSION_TIMEOUT) {
        $expiredEmail = db_one('SELECT email FROM users WHERE id = ?', [$_SESSION['user_id']])['email'] ?? null;
        logout_user();
        session_start();
        session_regenerate_id(true);
        if ($expiredEmail) {
            audit('session_expired', $expiredEmail, 'Logged out after ' . (SESSION_TIMEOUT / 60) . ' minutes of inactivity', ['id' => null, 'email' => $expiredEmail]);
        }
        flash('info', 'Your session expired after ' . (SESSION_TIMEOUT / 60) . ' minutes of inactivity. Please log in again.');
        // pages in admin/ are one folder down from login.php
        $inAdmin = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'admin';
        redirect(($inAdmin ? '../' : '') . 'login.php');
    }
    $_SESSION['last_activity'] = time();
}
