<?php
// ---------------------------------------------------------------
// Kidlat Electricity Billing - configuration
// One file for both places: it picks the XAMPP settings on your computer
// and the online settings on InfinityFree automatically.
// KEEP THIS FILE PRIVATE: don't upload it to a public GitHub repository.
// ---------------------------------------------------------------

$isLocal = PHP_SAPI === 'cli'
    || in_array(strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? 'localhost')[0]), ['localhost', '127.0.0.1'], true);

if ($isLocal) {
    // ---------- XAMPP on your computer ----------
    define('APP_ENV', 'local');
    define('DB_HOST', '127.0.0.1');
    define('DB_PORT', 3306);
    define('DB_NAME', 'kidlat_billing');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('APP_URL', '');                 // empty = work it out from the address bar
    define('MAIL_MODE', 'screen');         // show emails on screen; change to 'smtp' to really send from XAMPP
    define('FORCE_HTTPS', false);
    define('ALLOW_SETUP', true);
} else {
    // ---------- InfinityFree (kidlatbilling.kesug.com) ----------
    define('APP_ENV', 'production');
    define('DB_HOST', 'sql205.infinityfree.com');
    define('DB_PORT', 3306);
    define('DB_NAME', 'if0_43666995_kidlat_billing');
    define('DB_USER', 'if0_43666995');
    define('DB_PASS', 'YOUR_INFINITYFREE_PASSWORD');      // MySQL page -> eye icon
    define('APP_URL', 'https://kidlatbilling.kesug.com'); // used in email links
    define('MAIL_MODE', 'smtp');           // really send emails
    define('FORCE_HTTPS', true);           // turn on only after the free SSL certificate is installed
    define('ALLOW_SETUP', false);          // set to true only while running setup.php, then back to false
}

// ---------- Email (Gmail SMTP) ----------
// 1. Turn on 2-Step Verification on the Gmail account.
// 2. Create an App Password: Google Account -> Security -> App passwords (16 letters).
// 3. Put the Gmail address and the App Password below (NOT your normal Gmail password).
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);                  // InfinityFree only allows 587 (STARTTLS)
define('SMTP_USER', 'YOUR_GMAIL@gmail.com');
define('SMTP_PASS', 'YOUR_16_LETTER_APP_PASSWORD');
define('MAIL_FROM_NAME', 'Kidlat Electricity Billing');

// ---------- App ----------
define('APP_NAME', 'Kidlat Electricity Billing');
define('CURRENCY', '₱');

// The payment gateway is simulated (no real money). Show the list of test cards on the Pay page?
define('SHOW_TEST_CARDS', false);

// Days after the end of a billing period before the bill is due.
define('BILL_DUE_DAYS', 15);

date_default_timezone_set('Asia/Manila');
