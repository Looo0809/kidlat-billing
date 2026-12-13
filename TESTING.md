# Manual test script: Test stories in Miralku (KIDLAT)

Before testing, run `setup.php` so you start with the sample data. Log in as `jhon@example.com` / `Password123` unless a step says otherwise. Record Pass or Fail and paste the result into the matching Jira story.

## Login / Manage User

| Story | Steps | Expected result |
|---|---|---|
| KIDLAT-26 Verify User Registration | Log out. Open **Register**. Enter name `Kerwin Noja`, any new email, account `ACC-1000-0003`, meter `MTR-50003`. Submit. | Redirected to login with a success message, and a **Demo inbox** box with a set-password link. Registering the same account again shows "already registered to another user". A wrong meter number shows "could not find an account". |
| KIDLAT-27 Verify Set Password | Click the Demo inbox link. Try `abc`, then `abcdefgh`, then two passwords that don't match. Then enter `Kerwin2026x` twice. | The first three are rejected with a clear message. The last one says "Your password is set", and you can log in with it. Opening the same link again says it's already used. |
| KIDLAT-28 Verify Forgot Password | Log out. Open **Forgot password?** and enter `jhon@example.com`. Open the link and set `NewPass99`. Log in with it. Also try an email that isn't registered. | A reset link appears and the new password works. An unregistered email shows the same "If an account exists…" message but no link. |

## Dashboard

| Story | Steps | Expected result |
|---|---|---|
| KIDLAT-21 Display Amount Due and Due Date | Open **Dashboard**. | Amount due equals the latest open bill total (see Bill Breakdown). The due date is 15 days after the billing period ends. |
| KIDLAT-22 Verify Bill Status | Look at the Bill status card. Pay the bill (see KIDLAT-80) and come back. | It shows **Open** before payment and **Paid** after, and the amount due becomes ₱0.00. |
| KIDLAT-23 Verify Current Period Consumption | Compare the Current period card with **Usage Management**. | Same kWh. The date range starts the day after the last bill ends. |
| KIDLAT-24 Verify Consumption Trend | Note last month's and the month before's kWh in **Usage History**. Compute (new − old) ÷ old × 100. | Matches the dashboard %. The arrow points down and shows green when usage fell, and points up and shows red when it rose. |
| KIDLAT-25 Verify Daily Average Usage | Divide current period kWh by the number of days read (shown on the card). | Matches "Daily average usage". |

## Usage History

| Story | Steps | Expected result |
|---|---|---|
| KIDLAT-29 Verify kWh per Billing Period | Open **Usage History**. Hover over the bars. Switch between 6, 12 and 24 periods. | One bar per bill. Each value matches the kWh in the table and on that bill's breakdown. |
| KIDLAT-30 Verify Month-over-Month Comparison | Check two rows of the table. | Change (kWh) = this month − previous month. Change (%) matches the formula above. The oldest row shows "—". |
| KIDLAT-31 Verify Current Billing Period Highlight | Look at the chart and the table. | The latest bar is dark blue, its table row is highlighted and labelled **Most recent**, and the period in progress is labelled **In progress**. |

## Usage Management

| Story | Steps | Expected result |
|---|---|---|
| KIDLAT-81 Verify Consumption | Open **Usage Management**. | "Consumption so far" equals the sum of the daily bars. |
| KIDLAT-82 Verify Current Period | Check the Current period card. | It shows the right start and end dates and the days left. |
| KIDLAT-83 Verify Cost per kWh | Add the rates in the breakdown table, then add VAT and the universal charge. | Matches "Cost per kWh". The calculator with `100` applies the Lifeline promo; with `abc` it shows an error. |

## Bill Breakdown and Charges

| Story | Steps | Expected result |
|---|---|---|
| KIDLAT-68 to 71 Verify Generation / Transmission / Distribution / System Loss Charge | Open **Bill Breakdown**. Multiply the bill's kWh by each rate. | Each amount matches to the centavo. |
| KIDLAT-72 Verify Government Taxes and Universal Charge | Compute 12% of (subtotal − promotions), and kWh × universal charge rate. | Both match. Adding every line gives the **Total amount due**. |
| (KIDLAT-66) Relative charge promotions | On **Service Accounts**, link `ACC-1000-0002` / `MTR-50002` (Peter Parker, Tagaytay), switch to it with the top-bar dropdown, and open a bill. | Lifeline and Eco Saver are applied (under 100 kWh). On Jhon's Makati account they are greyed out with the reason. |

## Payment

| Story | Steps | Expected result |
|---|---|---|
| KIDLAT-74 Verify Card Details | Open **Pay Bill**, then click **Pay**. Try card `4111 1111 1111 1112`, a past expiry date, and CVV `12`. | Each is rejected with a field message, and nothing is sent to the gateway or saved. |
| KIDLAT-75 Verify Card Type Selection | Choose **Debit card** and pay. | The payment result and history show "Debit". |
| KIDLAT-76 Verify Payment Request | Pay with `4111 1111 1111 1111`. | A result page shows a gateway reference (GW…). |
| KIDLAT-77 Verify Real-Time Payment Authentication | Pay with `4000 0000 0000 9995`, then with any card and CVV `000`. | Each is declined immediately ("Insufficient funds", "Incorrect CVV"). |
| KIDLAT-78 Verify Payment Approval | Pay with `5555 5555 5555 4444`. | **Payment approved** with a 6-character authorization code. |
| KIDLAT-79 Verify Declined Payment Reason | After a decline, click **Try again**. | The reason is shown, the bill stays Open, and the form keeps the name and card type (not the card number). |
| KIDLAT-80 Verify Bill Status Update | After approval, open the Dashboard and the bill again, then go to `pay.php?bill=<same id>`. | The bill is **Paid**, and paying it again shows "already paid". |

## Payment History

| Story | Steps | Expected result |
|---|---|---|
| KIDLAT-56 Verify Past Payments | Open **Payment History**. | Each row shows date, bill, card (brand, type, last 4), amount, and status. Newest first. |
| KIDLAT-57 Verify Payment Status | Filter by **Declined**, then by **Approved**. | Declined rows show the reason; approved rows show the auth code. |
| KIDLAT-73 Verify Payment Records Across Sessions | Log out, close the browser, log in again (or use another browser). | The same payments are still listed. |

## Super Admin (KIDLAT-90)

Log in as `admin@example.com` / `Admin12345`. Run `setup.php` first so the sample data has an overdue account (ACC-1000-0004, Jepoy Dizon) and one flagged reading (ACC-1000-0003).

| DEV story | How to check it | Expected result |
|---|---|---|
| KIDLAT-91 Login and Overview | Log in as the admin; then log in as a customer and open `admin/bills.php`. | Admin lands on Overview with totals and "Needs attention"; the customer is sent back to their dashboard. |
| KIDLAT-92 Input Meter Readings | Meter Readings → ACC-1000-0002 → save 9 kWh for yesterday; try a billed date and a future date. | Saved; billed and future dates are rejected. |
| KIDLAT-93 Generate Bills | Bills → Generate due bills. | "No bills were due", or bills created for finished months. Months with flagged readings wait. |
| KIDLAT-94 Manual kWh Bill | Delete an Open bill, then Create a bill manually with 150 kWh for that month. | Bill created with 150 kWh; the same month again is rejected. |
| KIDLAT-95 Office Payment | Bills → Open → Mark paid. | Bill Paid, "At office", and an Official Receipt number is issued. |
| KIDLAT-96 Service Accounts | Add ACC-1000-0005 / MTR-50005; add it again. | Added once; the duplicate is rejected. |
| KIDLAT-97 Customers | Lock a customer with 5 wrong passwords → Unlock → Send reset link. | Customer can log in; the link opens "Choose a new password". |
| KIDLAT-98 All Payments | Payments & Receipts, From = an early date. | Online and office payments from everyone, with receipt links. |
| KIDLAT-99 Rates and Promotions | Add rates for next month; add promo HOLIDAY10 and turn it off. | Rates show as Upcoming; promo Active, then Off. |
| KIDLAT-109 Import Readings | Meter Readings → Import a CSV with a good row, a negative kWh, an unknown account and a very high kWh (use "Download a sample CSV" as a template). | Good row saved, bad rows rejected with reasons, the high one flagged. Approve or delete it under "Readings waiting for review". |
| KIDLAT-110 Late Penalty | Bills → Apply late fees. Click it again. | ACC-1000-0004's overdue bill gets +2% once; bills not yet due are unchanged. |
| KIDLAT-111 Adjustments | Bills → Adjust the overdue bill: credit memo ₱100, debit memo ₱50, waive the penalty. Try a credit bigger than the total. | Total changes each time; the too-large credit is refused. The customer's Bill Breakdown shows each memo and its reason. |
| KIDLAT-112 Official Receipts | Pay a bill online as a customer, then open Payment History → receipt link → Print. | Receipt with a unique OR number. Declined payments have no receipt. |
| KIDLAT-113 Disconnection | Disconnections → ACC-1000-0004 → Send notice → Disconnect → Reconnect (before and after paying). | Customer sees the notice, then Disconnected. Reconnect is refused until overdue bills are paid; then the ₱300 fee is added to the next bill. |
| KIDLAT-115 Reports | Reports → each tab → Export CSV. | Totals match payments, unpaid bills and kWh; the CSV opens in Excel. |
| KIDLAT-116 Audit Log | Do a few admin actions and a wrong-password login, then open Audit Log. | Each action is listed with time, user, record and details; there is no edit or delete. |
