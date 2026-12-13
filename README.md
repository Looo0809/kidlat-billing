# Kidlat Electricity Billing App

A PHP + MySQL web app for the **Miralku (KIDLAT)** Jira project. Customers can log in, see their bill and usage, check the charges on each bill, pay by credit or debit card, and look back at past payments.

Plain PHP 8 and MySQL: no framework, no Composer, no internet needed. It runs on XAMPP, WAMP, Laragon or any PHP host.

---

## 1. Install (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org/) with **PHP 8.0 or newer**.
2. Copy the `kidlat-billing` folder into `C:\xampp\htdocs\`.
3. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
4. Go to **http://localhost/kidlat-billing/setup.php** and click **Install / reset database**.
5. Log in at **http://localhost/kidlat-billing/** with:
   - Email: `jhon@example.com`
   - Password: `Password123`

If your MySQL root user has a password, set it in `config/config.php` (`DB_PASS`) before step 4.

**Already installed an older version and want to keep your data?** Skip `setup.php`. In phpMyAdmin, open **kidlat_billing → SQL**, then paste and run the upgrade files in `database/upgrades/` that you haven't run yet, in order:
1. `001_super_admin.sql`: adds the super admin
2. `002_admin_features.sql`: adds reading flags, late fees, adjustments, official receipts, disconnection status, reports and the audit log

They keep all your data.

To install without the browser: `php setup.php`. To import manually, load `database/schema.sql` in phpMyAdmin and then run `php setup.php` for the sample data.

> `config/config.php` picks the XAMPP settings on your computer and the online settings on InfinityFree automatically. On XAMPP, `setup.php` is allowed; online it is locked (`ALLOW_SETUP` is `false`).

## 2. Demo data

| What | Value |
|---|---|
| Super admin | `admin@example.com` / `Admin12345`. Opens the admin area (`admin/`). Change the password in **Admin → Settings**. |
| Demo login | `jhon@example.com` / `Password123`: Jhon Lorence Custodio, service account `ACC-1000-0001` (Makati, ~250 kWh/month) with a full payment history |
| Free accounts to register or link | `ACC-1000-0002` / `MTR-50002`: Peter Parker (Tagaytay, ~90 kWh/month, qualifies for promos)<br>`ACC-1000-0003` / `MTR-50003`: Kerwin Noja (Quezon City)<br>`ACC-1000-0004` / `MTR-50004`: Jepoy Dizon (Pasig City) |
| Usage | Daily meter readings from the start of the first billed month until yesterday |
| Bills | 2 bills per account (the last 2 finished months); the latest one is **Open**, the rest are **Paid**. The free accounts' older bills were paid at the office, with official receipts. **Jepoy Dizon (ACC-1000-0004)** has an **overdue** bill to demo late fees and disconnection, and **Kerwin Noja (ACC-1000-0003)** has one **flagged** abnormal reading to review. |

All sample dates are worked out from today's date, so the demo always looks current.

### Test cards (simulated payment gateway)

Use any name and any future expiry date.

| Card number | Result |
|---|---|
| `4111 1111 1111 1111` | Approved (Visa) |
| `5555 5555 5555 4444` | Approved (Mastercard) |
| `4000 0566 5566 5556` | Approved (Visa debit) |
| `4000 0000 0000 9995` | Declined: Insufficient funds |
| `4000 0000 0000 0002` | Declined: Card declined by issuing bank |
| `4000 0000 0000 0119` | Declined: Bank system unavailable, please retry |
| Any card with CVV `000` | Declined: Incorrect CVV |

### Emails
The system sends real emails through **Gmail SMTP** (PHPMailer, in `lib/PHPMailer`): set-password and reset links, new bills, payment receipts and disconnection notices.

1. On the Gmail account, turn on **2-Step Verification**.
2. Go to **Google Account → Security → App passwords**, create one (16 letters).
3. In `config/config.php`, set `SMTP_USER` to the Gmail address and `SMTP_PASS` to the App Password.

Online, `MAIL_MODE` is `'smtp'`. On XAMPP it is `'screen'`: emails show on the page in a **Demo inbox** box instead (change it to `'smtp'` to send real emails from XAMPP too). InfinityFree only allows SMTP on **port 587**, which is what Gmail uses.

## 2b. Going live (InfinityFree)

1. Upload all files to `htdocs`, including the hidden `.htaccess` files.
2. In `config/config.php`, fill in `DB_PASS` (InfinityFree MySQL password) and the Gmail `SMTP_USER` / `SMTP_PASS`.
3. Install the free SSL certificate in the InfinityFree panel (**SSL Certificates**) and wait until `https://` works. `FORCE_HTTPS` then sends everyone to the secure address. If the site stops opening before SSL is ready, set `FORCE_HTTPS` to `false` temporarily.
4. To load the sample data online: set `ALLOW_SETUP` to `true` in the online section, open `/setup.php`, click Install, then set it back to `false` and **delete `setup.php` and the `tests` folder** from the server.
5. Never upload `config/config.php` to a public GitHub repository; it contains your passwords.

What's protected online: PHP errors are hidden from visitors (logged instead); database problems show "We'll be right back"; `config/`, `includes/`, `lib/`, `database/`, `tools/`, `tests/`, `.md` and `.sql` files can't be opened in a browser; folder listings are off; security headers are sent; session cookies are Secure and HttpOnly; sessions end after 5 idle minutes.

## 3. Features by Jira epic

| Epic | Page | What it does |
|---|---|---|
| KIDLAT-11 Login/Manage User | `login.php`, `register.php`, `set_password.php`, `forgot_password.php`, `profile.php` | Register with account number and meter number, set a password through a one-time link, log in, forgot password, change password. The account locks for 15 minutes after 5 failed logins. |
| KIDLAT-8 Creating Dashboard | `dashboard.php` | Amount due and due date, charges breakdown, bill status (Open/Paid/Overdue), current period kWh, trend vs. last month (%), daily average usage |
| KIDLAT-9 Usage History | `usage_history.php` | kWh per billing period bar chart (6/12/24 periods), month-over-month table with kWh and % change, the most recent period highlighted |
| KIDLAT-12 Usage Management | `usage_management.php` | Current period, consumption so far plus a daily chart, cost per kWh broken down, bill for the kWh used so far, projected bill, and a calculator for any kWh |
| KIDLAT-10 Bill Breakdown and Charges | `bill_breakdown.php` | Generation, transmission, distribution and system loss charges, VAT, universal charge, promotions (applied or not, and why), total amount due |
| KIDLAT-14 Service Account Management | `service_accounts.php` | Account name, account number, meter number, service address; link more accounts; switch between them |
| KIDLAT-13 Create Customer Payment | `pay.php`, `payment_result.php`, `includes/payment_gateway.php` | Card details, credit/debit choice, card check (Luhn, expiry, CVV), request sent to the gateway, real-time bank authorization, approval code, decline reason with **Try again**, bill set to Paid |
| KIDLAT-15 View Payment History | `payment_history.php` | Past payments with date, card used, amount, status and auth code or decline reason; filter by account or status; saved in MySQL so they persist across sessions |
| KIDLAT-90 Super Admin | `admin/index.php` Overview | Totals, unpaid and overdue bills, money collected this month, meters not read recently, latest payments |
| | `admin/readings.php` | Manually enter kWh per day for any account (one day or a date range); billed days are locked |
| | `admin/bills.php` | Generate due bills from readings, create a bill from a typed monthly kWh, mark a bill paid at the office, delete a wrong open bill |
| | `admin/accounts.php` | Add and edit service accounts (account and meter numbers), unlink an owner |
| | `admin/customers.php` | List and search customers, unlock a locked login, send a set-password or reset link |
| | `admin/payments.php` | Every payment from every customer, with filters and totals |
| | `admin/rates.php` | Add new rates with a start date, add promotions, turn promotions on or off |
| | `admin/bill.php` | One bill: credit/debit memos with a reason, apply or waive the late penalty (KIDLAT-110, 111) |
| | `admin/readings.php` (import) | Import readings from CSV; negative, unknown-account, future and billed rows are rejected; spikes are flagged for review before billing (KIDLAT-109) |
| | `admin/disconnections.php` | Disconnection notice → Disconnected → Reconnect after payment; reconnection fee added to the next bill (KIDLAT-113) |
| | `admin/receipt.php`, `receipt.php` | Printable Official Receipt with a unique OR number for every online or office payment (KIDLAT-112) |
| | `admin/reports.php` | Daily collections, aging receivables and consumption, with CSV export (KIDLAT-115) |
| | `admin/audit.php` | Every admin action, login and failed login (read-only) (KIDLAT-116) |
| | `admin/settings.php` | Super admin's name and password |

### How a bill is calculated (`includes/billing.php`)
1. Generation, transmission, distribution and system loss: kWh × each rate in the `rates` table.
2. Promotions are subtracted. Some have a kWh limit; for example Lifeline needs 100 kWh or less.
3. VAT (12%) is added on the discounted subtotal.
4. The universal charge (kWh × rate) is added; it is not subject to VAT.

To change prices, add a row to `rates` with a new `effective_from` date. To add a promotion, add a row to `promotions`.

## 4. Project structure

```
kidlat-billing/
├── index.html                 public landing page (Log in / Register)
├── index.php                  sends logged-in users to the dashboard, others to login
├── config/config.php          database login, demo switches
├── database/schema.sql        all tables (users, service_accounts, daily_usage, rates,
│                              promotions, bills, bill_charges, payments, password_tokens)
├── includes/
│   ├── bootstrap.php          loaded by every page (session, helpers)
│   ├── db.php                 PDO connection + query helpers
│   ├── auth.php               login, lockout, password tokens
│   ├── billing.php            charge calculation, bill generation, usage stats
│   ├── payment_gateway.php    CardValidator, BankingSystem, PaymentGateway, process_bill_payment()
│   ├── layout.php             sidebar layout
│   ├── helpers.php            escaping, CSRF, flash messages, SVG chart
│   └── seed.php               sample data
├── assets/css/style.css
├── admin/                     super admin pages (only the super admin can open them)
├── database/upgrades/         001 and 002: SQL to upgrade an existing database without losing data
├── tools/generate_bills.php   creates bills for finished months (run daily, or Admin → Bills)
├── tests/run_tests.php        automated checks for the Test stories
├── *.php                      the pages
└── TESTING.md                 manual test steps for every Test story
```

## 5. Security
- Passwords are hashed with `password_hash()` (bcrypt). Reset links are random 64-character tokens; only their SHA-256 hash is stored, they work once, and they expire after 1 hour.
- Every query uses PDO prepared statements, so no SQL injection.
- Every output is escaped with `e()`, so no XSS.
- Every form has a CSRF token.
- Sessions use HttpOnly and SameSite cookies, and the session ID is regenerated at login.
- Users can only see and pay bills on their own service accounts. Only the super admin can open `admin/`, and the super admin can't be reset through the public "Forgot password" form.
- Full card numbers and CVVs are **never stored**; only the brand and last 4 digits are kept.
- Payments run in a database transaction with a row lock, so a bill can't be paid twice.
- Forgot password shows the same message whether or not the email exists, and only emails the link to the account's own address.

The payment gateway is a **simulation** for the class demo. For real payments, replace `BankingSystem::authorize()` with a provider such as PayMongo or Xendit, and serve the site over HTTPS.

## 6. Tests
- **Automated:** run `php tests/run_tests.php`. This runs 51 checks on the customer side, each tagged with its Jira Test story. It **resets the database**, so run `setup.php` again before demoing.
- **Manual:** follow `TESTING.md` for a click-through script for each Test story.
