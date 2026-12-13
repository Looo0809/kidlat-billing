<?php
// Layout for the super admin pages in admin/.

const ADMIN_NAV = [
    'index.php'          => ['Overview', '▦'],
    'readings.php'       => ['Meter Readings', '⏱'],
    'bills.php'          => ['Bills', '≡'],
    'accounts.php'       => ['Service Accounts', '⌂'],
    'disconnections.php' => ['Disconnections', '⏻'],
    'customers.php'      => ['Customers', '☺'],
    'payments.php'       => ['Payments & Receipts', '₱'],
    'reports.php'        => ['Reports', '▤'],
    'rates.php'          => ['Rates, Fees & Promos', '%'],
    'audit.php'          => ['Audit Log', '✎'],
    'settings.php'       => ['Settings', '⚙'],
];

/** Pages that belong under a nav item (so the item stays highlighted). */
const ADMIN_NAV_PARENT = ['bill.php' => 'bills.php', 'receipt.php' => 'payments.php'];

function admin_header(string $title, array $user): void
{
    $self = basename($_SERVER['SCRIPT_NAME']);
    $self = ADMIN_NAV_PARENT[$self] ?? $self;
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="refresh" content="<?= SESSION_TIMEOUT + 2 ?>"><!-- after 5 idle minutes, reload so the expired session goes to the login page -->
<title><?= e($title) ?> · Admin · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
</head>
<body>
<div class="shell">
<aside class="sidebar sidebar-admin" id="sidebar">
    <a class="brand brand-logo" href="index.php"><?= logo_img('white') ?></a>
    <div class="admin-tag">Super admin</div>
    <nav>
        <?php foreach (ADMIN_NAV as $file => [$label, $icon]): ?>
            <a href="<?= e($file) ?>" class="<?= $self === $file ? 'active' : '' ?>"><span class="ico"><?= e($icon) ?></span><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="post" action="../logout.php" class="logout"><?= csrf_field() ?><button type="submit" class="link-btn">Log out</button></form>
</aside>
<div class="main">
    <header class="topbar">
        <button class="menu-btn" type="button" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Menu">☰</button>
        <h1><?= e($title) ?></h1>
        <div class="topbar-right">
            <span class="acct-pill admin-pill">Super admin</span>
            <span class="user-name"><?= e($user['full_name']) ?></span>
        </div>
    </header>
    <main class="content">
    <?php render_flashes(); ?>
    <?php
}

function admin_footer(): void
{
    page_footer();
}

/** All service accounts with their owner's name, for dropdowns. */
function admin_account_options(): array
{
    return db_all(
        'SELECT a.*, u.full_name AS owner_name, u.email AS owner_email
           FROM service_accounts a LEFT JOIN users u ON u.id = a.user_id
          ORDER BY a.account_number'
    );
}

function account_select(string $name, ?int $selected, bool $submitOnChange = false, string $placeholder = 'Choose a service account'): string
{
    $html = '<select name="' . e($name) . '" required' . ($submitOnChange ? ' onchange="this.form.submit()"' : '') . '>';
    $html .= '<option value="">' . e($placeholder) . '</option>';
    foreach (admin_account_options() as $a) {
        $html .= '<option value="' . (int)$a['id'] . '"' . ((int)$a['id'] === (int)$selected ? ' selected' : '') . '>'
               . e($a['account_number'] . ' · ' . $a['account_name']) . '</option>';
    }
    return $html . '</select>';
}

/** Read a date (Y-m-d) from input; returns null if invalid. */
function valid_date(string $value): ?string
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : null;
}
