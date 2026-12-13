<?php
// Creates bills for every finished billing period that has not been billed yet.
// Run it daily (Windows Task Scheduler / cron):   php tools/generate_bills.php
// The super admin can do the same from Admin -> Bills -> "Generate due bills".
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run from the command line.'); }
require_once __DIR__ . '/../includes/bootstrap.php';

$created = generate_due_bills();
foreach ($created as $c) {
    echo "Billed {$c['account']} for {$c['start']} to {$c['end']}" . (mail_new_bill((int)$c['bill_id']) ? ' (customer emailed)' : '') . "\n";
}
echo count($created) . " bill(s) created.\n";
