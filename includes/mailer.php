<?php
// Real email sending through Gmail SMTP (or any SMTP server) using PHPMailer.
// Settings are in config/config.php (MAIL_MODE, SMTP_*).
//
//   MAIL_MODE 'smtp'   -> really sends the email (use this online)
//   MAIL_MODE 'screen' -> shows the email on the next page instead (handy on XAMPP without internet)
//
// InfinityFree only allows outgoing SMTP on port 587 with STARTTLS, which is what Gmail uses.

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

/**
 * Send one email. Returns true if it was sent (or shown, in screen mode).
 *
 * @param string      $to       recipient address
 * @param string      $toName   recipient name ('' if unknown)
 * @param string      $subject  subject line
 * @param string[]    $lines    paragraphs of plain text (escaped automatically)
 * @param string|null $link     optional button link
 * @param string|null $linkText button text
 * @param array       $details  optional [label => value] rows shown in a small table (e.g. amount, due date)
 */
function send_mail(string $to, string $toName, string $subject, array $lines, ?string $link = null, ?string $linkText = null, array $details = []): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    if (MAIL_MODE !== 'smtp') {
        $_SESSION['demo_mail'] = ['to' => $to, 'subject' => $subject, 'body' => implode(' ', $lines), 'link' => $link ?? ''];
        return true;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_PORT === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout    = 15;
        $mail->CharSet    = PHPMailer::CHARSET_UTF8;

        $mail->setFrom(SMTP_USER, MAIL_FROM_NAME); // Gmail only allows sending from your own address
        $mail->addAddress($to, $toName);
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body    = email_html($subject, $toName, $lines, $link, $linkText, $details);
        $mail->AltBody = email_text($toName, $lines, $link, $details);

        $mail->send();
        return true;
    } catch (MailException $e) {
        error_log('Email to ' . $to . ' failed: ' . $mail->ErrorInfo);
        return false;
    }
}

function email_text(string $name, array $lines, ?string $link, array $details): string
{
    $t = ($name !== '' ? "Hi $name,\n\n" : '') . implode("\n\n", $lines) . "\n";
    foreach ($details as $label => $value) {
        $t .= "\n$label: $value";
    }
    if ($link) {
        $t .= "\n\n$link\n";
    }
    return $t . "\n— " . MAIL_FROM_NAME . "\nThis is an automated message. Please do not reply.";
}

function email_html(string $subject, string $name, array $lines, ?string $link, ?string $linkText, array $details): string
{
    $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $paras = '';
    foreach ($lines as $l) {
        $paras .= '<p style="margin:0 0 14px;line-height:1.55">' . $h($l) . '</p>';
    }
    $rows = '';
    foreach ($details as $label => $value) {
        $rows .= '<tr><td style="padding:6px 0;color:#667085">' . $h($label) . '</td><td style="padding:6px 0;text-align:right;font-weight:600">' . $h($value) . '</td></tr>';
    }
    $table = $rows ? '<table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #e4e8ef;border-bottom:1px solid #e4e8ef;margin:6px 0 18px;font-size:14px">' . $rows . '</table>' : '';
    $button = $link ? '<p style="margin:22px 0"><a href="' . $h($link) . '" style="background:#1f5eff;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:600;display:inline-block">' . $h($linkText ?: 'Open') . '</a></p>'
        . '<p style="font-size:12px;color:#667085;margin:0 0 14px">If the button doesn\'t work, copy this link into your browser:<br><span style="word-break:break-all">' . $h($link) . '</span></p>' : '';

    return '<!doctype html><html><body style="margin:0;background:#f4f6fa;font-family:Arial,Helvetica,sans-serif;color:#1b2433">'
        . '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fa;padding:24px 12px"><tr><td align="center">'
        . '<table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden">'
        . '<tr><td style="background:#0f1b3d;padding:18px 24px;color:#ffffff;font-size:20px;font-weight:800;letter-spacing:.06em"><span style="color:#ffc21a">&#9889;</span> KIDLAT'
        . '<div style="font-size:10px;font-weight:600;letter-spacing:.2em;color:#c9d3ea;margin-top:2px">ELECTRICITY BILLING</div></td></tr>'
        . '<tr><td style="padding:26px 24px 8px;font-size:15px">'
        . '<h1 style="font-size:19px;margin:0 0 16px">' . $h($subject) . '</h1>'
        . ($name !== '' ? '<p style="margin:0 0 14px">Hi ' . $h($name) . ',</p>' : '')
        . $paras . $table . $button
        . '</td></tr><tr><td style="padding:14px 24px 22px;font-size:12px;color:#98a2b3;border-top:1px solid #f0f2f5">'
        . $h(MAIL_FROM_NAME) . ' · This is an automated message. Please do not reply.</td></tr>'
        . '</table></td></tr></table></body></html>';
}

// ---------- the emails the system sends ----------

function mail_set_password(array $user, string $token, string $purpose): bool
{
    $url = app_url('set_password.php?token=' . $token);
    return $purpose === 'set'
        ? send_mail($user['email'], $user['full_name'], 'Set your Kidlat Billing password',
            ['Your Kidlat Billing account is ready. Click the button below to choose your password. The link works once and expires in 24 hours.',
             'If you did not register, you can ignore this email.'], $url, 'Set my password')
        : send_mail($user['email'], $user['full_name'], 'Reset your Kidlat Billing password',
            ['We received a request to reset your password. Click the button below to choose a new one. The link works once and expires soon.',
             'If you did not ask for this, ignore this email; your password stays the same.'], $url, 'Reset my password');
}

/** Email the owner of an account (if registered) that a new bill is ready. */
function mail_new_bill(int $billId): bool
{
    $b = db_one('SELECT b.*, a.account_number, u.full_name, u.email FROM bills b JOIN service_accounts a ON a.id = b.service_account_id
                  JOIN users u ON u.id = a.user_id WHERE b.id = ? AND u.status = "active"', [$billId]);
    if (!$b) {
        return false;
    }
    return send_mail($b['email'], $b['full_name'], 'Your electricity bill for ' . date('F Y', strtotime($b['period_start'])) . ' is ready',
        ['Your new bill for account ' . $b['account_number'] . ' is now available.'],
        app_url('bill_breakdown.php?bill=' . $b['id']), 'View my bill',
        ['Billing period' => period_label($b), 'Consumption' => number_format((float)$b['kwh_consumed'], 2) . ' kWh',
         'Amount due' => money($b['total_amount']), 'Due date' => fmt_date($b['due_date'], 'F j, Y')]);
}

/** Email a payment confirmation with its official receipt number. */
function mail_payment_receipt(int $paymentId): bool
{
    $p = db_one('SELECT p.*, b.bill_number, a.account_number, u.full_name, u.email FROM payments p JOIN bills b ON b.id = p.bill_id
                  JOIN service_accounts a ON a.id = b.service_account_id JOIN users u ON u.id = p.user_id
                 WHERE p.id = ? AND p.status = "Approved" AND p.or_number IS NOT NULL', [$paymentId]);
    if (!$p) {
        return false;
    }
    return send_mail($p['email'], $p['full_name'], 'Payment received – Official Receipt ' . $p['or_number'],
        ['Thank you! We received your payment for bill ' . $p['bill_number'] . '.'],
        app_url('receipt.php?id=' . $p['id']), 'View my receipt',
        ['Official Receipt' => $p['or_number'], 'Account' => $p['account_number'], 'Amount paid' => money($p['amount']),
         'Paid with' => payment_method_label($p), 'Date' => fmt_date($p['created_at'], 'F j, Y g:i A')]);
}
