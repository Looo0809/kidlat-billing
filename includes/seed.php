<?php
// Creates the database tables and fills them with realistic sample data.
// Dates are generated relative to today so the demo always looks current.

function run_schema(): void
{
    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
    $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);        // drop comment lines
    $sql = preg_replace('/--[^\n]*/', '', $sql);          // drop trailing comments

    // Web hosts (InfinityFree, Hostinger, ...) create the database for you in their control panel
    // and don't allow CREATE DATABASE. So first try the existing database directly.
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
        $sql = preg_replace('/^\s*(CREATE DATABASE|USE)\b[^;]*;/mi', '', $sql);
    } catch (PDOException $e) {
        // Local XAMPP: the database doesn't exist yet, so create it.
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
        $sql = str_replace('kidlat_billing', DB_NAME, $sql);
    }
    foreach (preg_split('/;\s*(\n|$)/', $sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}

function seed_database(): array
{
    mt_srand(20261210); // same sample data every install
    $pdo = db();
    $today = date('Y-m-d');
    // 2 finished months of bills (e.g. October and November) plus the current month in progress
    $firstMonth = date('Y-m-01', strtotime('first day of -2 months'));

    // Rates: an older rate and a newer one, so bills show a rate change
    db_exec('INSERT INTO rates (effective_from, generation_rate, transmission_rate, distribution_rate, system_loss_rate, universal_charge_rate, vat_percent)
             VALUES (?, 6.2050, 0.9180, 1.7820, 0.6120, 0.2100, 12.00), (?, 6.5530, 0.9510, 1.8540, 0.6440, 0.2100, 12.00)',
        [date('Y-m-d', strtotime($firstMonth . ' -1 year')), date('Y-m-01', strtotime('first day of -1 months'))]); // new rate starts with the latest bill

    $promoStart = date('Y-m-d', strtotime($firstMonth . ' -1 year'));
    db_exec('INSERT INTO promotions (code, title, description, applies_to, discount_type, discount_value, max_kwh, valid_from, valid_to) VALUES
        ("LIFELINE",  "Lifeline discount", "20% off the distribution charge for households using 100 kWh or less.", "distribution", "percent", 20, 100, ?, NULL),
        ("ECOSAVER",  "Eco Saver reward",  "5% off the generation charge when you use 200 kWh or less.", "generation", "percent", 5, 200, ?, NULL),
        ("PAPERLESS", "Paperless billing", "₱25 off every bill for going paperless.", "total", "fixed", 25, NULL, ?, NULL),
        ("SUMMER24",  "Old summer promo",  "Expired promotion kept to show that expired promos are not applied.", "total", "percent", 10, NULL, ?, ?)',
        [$promoStart, $promoStart, $promoStart, $promoStart, date('Y-m-d', strtotime($promoStart . ' +3 months'))]);

    // Demo user
    db_exec('INSERT INTO users (full_name, email, password_hash, status) VALUES (?, ?, ?, "active")',
        ['Jhon Lorence Custodio', 'jhon@example.com', password_hash('Password123', PASSWORD_DEFAULT)]);
    $demoUser = (int)$pdo->lastInsertId();

    // Super admin (manages meter readings, bills, accounts, customers, payments, rates)
    db_exec('INSERT INTO users (full_name, email, password_hash, status, role) VALUES (?, ?, ?, "active", "super_admin")',
        ['Super Admin', 'admin@example.com', password_hash('Admin12345', PASSWORD_DEFAULT)]);

    $accounts = [
        // [user, name, account no, meter no, address, average kWh per day]
        // Only Jhon's account is registered online; the other three are free for groupmates to register.
        [$demoUser, 'Jhon Lorence Custodio', 'ACC-1000-0001', 'MTR-50001', '123 Rizal Street, Brgy. San Antonio, Makati City, Metro Manila', 8.6],
        [null,      'Peter Parker',          'ACC-1000-0002', 'MTR-50002', '45 Ridge Road, Brgy. Silang Junction, Tagaytay City, Cavite', 2.9],
        [null,      'Kerwin Noja',           'ACC-1000-0003', 'MTR-50003', '78 Kalayaan Avenue, Brgy. Pinyahan, Quezon City, Metro Manila', 6.1],
        [null,      'Jepoy Dizon',           'ACC-1000-0004', 'MTR-50004', '9 Mabini Street, Brgy. Poblacion, Pasig City, Metro Manila', 5.0],
    ];
    // Philippine climate: hot months (Mar–Jun) use more electricity for cooling
    $season = [1 => 0.88, 2 => 0.92, 3 => 1.08, 4 => 1.25, 5 => 1.30, 6 => 1.15, 7 => 1.00, 8 => 0.97, 9 => 0.95, 10 => 0.96, 11 => 0.93, 12 => 0.98];

    $usage = $pdo->prepare('INSERT INTO daily_usage (service_account_id, usage_date, kwh) VALUES (?, ?, ?)');
    $accountIds = [];
    foreach ($accounts as [$userId, $name, $accNo, $meterNo, $address, $perDay]) {
        db_exec('INSERT INTO service_accounts (user_id, account_name, account_number, meter_number, service_address) VALUES (?, ?, ?, ?, ?)',
            [$userId, $name, $accNo, $meterNo, $address]);
        $id = (int)$pdo->lastInsertId();
        $accountIds[$accNo] = $id;

        $pdo->beginTransaction();
        for ($d = strtotime($firstMonth); $d < strtotime($today); $d += 86400) {
            $m = (int)date('n', $d);
            $weekend = in_array((int)date('N', $d), [6, 7], true) ? 1.18 : 1.0;
            $kwh = $perDay * $season[$m] * $weekend * (mt_rand(80, 120) / 100);
            $usage->execute([$id, date('Y-m-d', $d), round($kwh, 2)]);
        }
        $pdo->commit();

        // Bills for every finished month
        for ($p = strtotime($firstMonth); date('Y-m', $p) < date('Y-m', strtotime($today)); $p = strtotime('+1 month', $p)) {
            generate_bill($id, date('Y-m-01', $p), date('Y-m-t', $p));
        }
    }

    // Payment history: every bill except the latest is paid, with a few declined attempts.
    $cards = [
        ['credit', 'Visa', '1111'], ['debit', 'Mastercard', '4444'], ['credit', 'Mastercard', '4444'], ['debit', 'Visa', '5556'],
    ];
    $pay = $pdo->prepare('INSERT INTO payments (bill_id, user_id, amount, card_type, card_brand, card_last4, cardholder_name, status, authorization_code, decline_reason, gateway_reference, created_at)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ([$accountIds['ACC-1000-0001']] as $accId) {
        $bills = db_all('SELECT * FROM bills WHERE service_account_id = ? ORDER BY period_start', [$accId]);
        array_pop($bills); // latest bill stays Open
        foreach ($bills as $i => $bill) {
            $paidAt = date('Y-m-d H:i:s', strtotime($bill['period_end'] . ' +' . mt_rand(3, 13) . ' days ' . mt_rand(8, 21) . ':' . str_pad((string)mt_rand(0, 59), 2, '0', STR_PAD_LEFT)));
            [$type, $brand, $last4] = $cards[$i % count($cards)];
            if ($i === 0) { // a declined attempt shortly before the successful one
                $pay->execute([$bill['id'], $demoUser, $bill['total_amount'], 'debit', 'Visa', '9995', 'Jhon Lorence Custodio', 'Declined', null,
                    'Insufficient funds', 'GW' . strtoupper(bin2hex(random_bytes(6))), date('Y-m-d H:i:s', strtotime($paidAt . ' -7 minutes'))]);
            }
            $pay->execute([$bill['id'], $demoUser, $bill['total_amount'], $type, $brand, $last4, 'Jhon Lorence Custodio', 'Approved',
                strtoupper(substr(bin2hex(random_bytes(4)), 0, 6)), null, 'GW' . strtoupper(bin2hex(random_bytes(6))), $paidAt]);
            assign_or_number((int)$pdo->lastInsertId(), $paidAt);
            db_exec('UPDATE bills SET status = "Paid", paid_at = ? WHERE id = ?', [$paidAt, $bill['id']]);
        }
    }

    // Accounts not yet registered online paid at the business office (office payment + official receipt).
    // Jepoy Dizon's last two bills stay unpaid, so the older one is overdue (demo for late fees and disconnection).
    $office = $pdo->prepare('INSERT INTO payments (bill_id, user_id, amount, payment_method, cardholder_name, status, created_at)
                             VALUES (?, NULL, ?, "office", ?, "Approved", ?)');
    foreach (['ACC-1000-0002' => 1, 'ACC-1000-0003' => 1, 'ACC-1000-0004' => 2] as $accNo => $keepOpen) {
        $accId = $accountIds[$accNo];
        $bills = db_all('SELECT b.*, a.account_name FROM bills b JOIN service_accounts a ON a.id = b.service_account_id
                          WHERE b.service_account_id = ? ORDER BY b.period_start', [$accId]);
        foreach (array_slice($bills, 0, count($bills) - $keepOpen) as $bill) {
            $paidAt = date('Y-m-d 10:00:00', strtotime($bill['period_end'] . ' +10 days'));
            $office->execute([$bill['id'], $bill['total_amount'], $bill['account_name'], $paidAt]);
            assign_or_number((int)$pdo->lastInsertId(), $paidAt);
            db_exec('UPDATE bills SET status = "Paid", paid_at = ? WHERE id = ?', [$paidAt, $bill['id']]);
        }
    }

    // One sample abnormal reading waiting for review (KIDLAT-109)
    db_exec('UPDATE daily_usage SET kwh = kwh * 6, flagged = 1, flag_reason = "About 6x the normal daily usage"
              WHERE service_account_id = ? AND usage_date = DATE_SUB(CURDATE(), INTERVAL 2 DAY)', [$accountIds['ACC-1000-0003']]);

    return [
        'login'    => 'jhon@example.com / Password123',
        'admin'    => 'admin@example.com / Admin12345 (super admin)',
        'register' => 'Free to register: ACC-1000-0002 (Peter Parker), ACC-1000-0003 (Kerwin Noja), ACC-1000-0004 (Jepoy Dizon).',
    ];
}