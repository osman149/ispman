# Billing, payments and accounting — operator guide (Phase 2)

## How a month works
1. **Daily cron** (`bin/billing.php`, e.g. 00:30) or **Billing runs → Run billing**. It issues invoices *in advance* for every active/suspended PPPoE connection whose next period has started, marks overdue invoices, and suspends customers who are past *due date + their grace days* (if `auto_suspend` is on).
2. **Preview first** when in doubt: it shows exactly what a run will create. Running twice never duplicates (unique period key per connection).
3. **Collect payments** (Payments → Collect payment). Oldest invoice is paid first; excess becomes the customer's *advance*, which is applied automatically to the next invoice.
4. A customer suspended **for non-payment** is reactivated automatically once nothing is overdue beyond grace. Manually suspended customers are never auto-reactivated.
5. Month-end: **Accounting → Trial balance** must show "Books are balanced" and "receivables and advances reconcile". Same checks run under Settings → System check.

## Billing modes
| Mode | Period boundary | First (partial) period |
|---|---|---|
| Calendar | 1st of the month | pro-rated: price × days remaining ÷ days in the month |
| Fixed monthly (day 1–28) | the chosen day each month | pro-rated up to the next boundary day |
| Anniversary | day-of-month of the anniversary date (29–31 clamp to month end, no drift) | full month from activation |
Pro-rating uses integer paisa and rounds half up (e.g. 1200 × 15/31 = 580.65). If a run was missed, up to 3 periods per connection are caught up per run. Hotspot (voucher) packages are not billed monthly.

## "I made a mistake" decision table
| Situation | Do this | What it does |
|---|---|---|
| Invoice issued in error, nothing paid | Invoice → **Void** (reason) | Reverses the ledger entry. The period is *waived*, not re-billed. |
| Customer is owed a reduction | **Credit note** against the invoice | Reduces what is due; if already paid, the excess moves to the customer's advance |
| Extra charge needed (e.g. reconnection) | **Debit note** or **New charge** | Issues a new invoice |
| Wrong/bounced payment | Payment → **Reverse** (reason) | Negative allocations, invoice reopens, ledger entry reversed. Blocked if the advance it created was already spent |
| Customer wants unused advance back | **Refund**: request → approve (another person) → mark paid | Debits wallet, Dr Customer Advance / Cr Cash-Bank |
Nothing is ever edited or deleted. Database triggers (when the DB user has TRIGGER privilege) enforce this.

## Duplicate protection
* Payment form carries a one-time key; double-clicks and browser re-submits return the original receipt. A repeated gateway transaction ID for the same method is rejected as duplicate.
* Credit/debit notes, refunds and manual invoices use one-time form tokens.
* Billing run uses a database lock; concurrent runs are refused.

## Posting rules (implemented)
| Event | Debit | Credit |
|---|---|---|
| Invoice | 1100 Receivable (total) + 4900 (discount) | 4000/4010/4020 revenue (gross) + 2400 tax |
| Payment | 1000 cash / 1010 bank,card / 1020 bKash,Nagad,Rocket | 1100 (allocated) + 2000 Advance (excess) |
| Advance applied | 2000 | 1100 |
| Credit note | 4900 | 1100 (reduction) + 2000 (excess) |
| Refund paid | 2000 | cash / bank / wallet |
| Void / reversal | mirror image of the original entry | |

## Statements & PDFs
The customer statement is the customer's Receivable ledger, so it cannot disagree with the books. PDFs are produced by the bundled Dompdf 3.1.6 (`lib/dompdf`, LGPL). They are English with "BDT" amounts because Dompdf cannot shape Bengali script or draw the ৳ glyph.

## Tests
`php tests/run.php HOST DBNAME USER PASS` (database name must end in `_test`; **all its tables are dropped**). 67 assertions cover the three billing modes, proration, idempotency, allocation, advance, notes, voids, reversals, refunds, dunning, reconciliation, DB-level immutability and PDF rendering.
