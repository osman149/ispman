# Testing & Production Verification (Phase 7)

## Safety rule

Only the financial and network E2E suites are destructive. They **drop every table** in the database passed on the command line. The database name must end in `_test`. Never point them at production.

## 1. Checks that need no database

```bash
php tests/static_check.php
php tests/agent_unit.php
php bin/system_check.php
```

`static_check.php` verifies route imports and controller actions, view references, permission keys, the CSRF allow-list, migration numbering, controller input abstraction, mojibake and UTF-8 BOMs. It runs on a clean checkout before installation.

For a full syntax sweep:

```bash
# Windows PowerShell
Get-ChildItem app,agent,bin,config,database,lang,public,tests -Recurse -Filter *.php |
  ForEach-Object { php -l $_.FullName }

# Linux/macOS
find app agent bin config database lang public tests -name '*.php' -print0 | xargs -0 -n1 php -l
```

## 2. Database suites (throwaway DB only)

```bash
php tests/run.php HOST bol_test USER PASS
php tests/agent_e2e.php HOST bol_test USER PASS
```

- `tests/run.php` — billing modes, pro-rating, invoices, payments, idempotency, advance, credit/debit notes, refunds, dunning, ledger posting, reconciliation and integrity checks.
- `tests/agent_e2e.php` — real web server + real agent + simulated RouterOS: auth, TLS fingerprint option, leasing, provisioning, suspend/reactivate, speed changes, retry/back-off, dead-letter, sessions and health ingest.
- `tests/agent_unit.php` — RouterOS wire protocol, old/new login, trap handling, Hotspot and collector (42 assertions, no DB).

## 3. Module smoke matrix

| Module | Smoke test |
|---|---|
| Dashboard | Sign in as admin; KPI cards and three charts render; dark-mode toggle persists after reload. |
| Customers/packages | Create package → customer → connection; filters/pagination work; CSV export downloads. |
| Billing/payments | Run billing preview then a controlled run; collect payment; verify PDF invoice/receipt and ledger entries. |
| Accounting | Trial balance debits = credits; journal view shows the posting from the payment. |
| Portal | Register a customer, log in, open dashboard/profile/tickets; verify portal session is separate from admin. |
| Tickets | Staff creates ticket, replies with internal note, assigns, changes status; portal customer sees public replies only. |
| Inventory | Create item, receive stock, issue to customer, check history and low-stock report. |
| Employees | Add employee, mark attendance, assign task, update status and comment. |
| Reports | Open all six reports; export CSV and PDF for a fixed date range. |
| Import/export | Export customers/payments; re-import a small CSV; verify duplicate protection and formula-injection guard. |
| AI | Open assistant/forecast/churn/anomalies/reports without an API key; save encrypted key in settings and test provider. Open predictive maintenance and health scores. Test automation rules CRUD, approvals workflow, usage logs. Test export buttons (CSV/XLSX) on all AI views. Verify rate limiting triggers after threshold. Test prompt injection rejection and audit log entry. |
| Integrations | Configure one SMS/email/WhatsApp channel, use Test, queue an event, process queue, inspect delivery log. |
| Topology | Open `/network/topology`; routers and connections render read-only from live data. |
| Resellers | Create a partner (code/name/phone/commission/credit limit); toggle status; top up wallet with cash/bank/bKash/Nagad/Rocket; pay commission; adjust wallet; verify movements appear and balance updates. Collect a customer payment by Reseller Wallet — verify the reseller wallet is debited inside the payment transaction and `reseller_wallet_transactions` is written. Open `/my-wallet` as a linked reseller user (read-only). Open the wallet statement page. |

## 4. Data integrity & security verification

Run **Settings → System check** or:

```bash
php bin/system_check.php --runtime
```

Expected green checks: application key, debug off, HTTPS, writable dirs, ledger balanced, receivables/advance/invoice allocation reconciliation, audit hash-chain intact, recent backup, network agents reporting, no dead jobs.

Additional checks:

- `/audit/verify` returns no broken chain.
- Secrets (AI key, SMTP password, gateway tokens) never render back in HTML or logs.
- All POST routes are CSRF-protected except the three agent API routes; `static_check.php` enforces this.
- Role smoke: login as accountant, support, technician and reseller; confirm menu and route permissions match `Seeder::PERMISSIONS`.
- Agent API rejects a wrong token, a replayed result and a non-allowlisted IP when configured.

## 5. Performance baseline (1000+ subscribers)

Use a throwaway DB seeded through `ImportExportController` CSV import. Record timings before go-live:

1. Import 1,000 customers + 1,000 connections.
2. Run billing preview and a full billing run; target < 60s for 1,000 invoices on the planned host.
3. Open dashboard, customer list, invoice list, reports and `/network/topology`; target < 2s server response.
4. Run `php bin/network.php` and `php bin/notify.php --limit=25` with 1,000 queued notifications.
5. Check `storage/logs` for PHP warnings and slow queries.

If the host is shared, lower `per_page` in `config/app.php` and schedule heavy jobs off-peak.

## 6. Backup & recovery drill

Follow `docs/BACKUP_RECOVERY.md`. A release is not production-ready until at least one backup has been restored into a throwaway database and verified.

## 7. cPanel go-live checklist

- Document root points to `public/` (or root `.htaccess` is active).
- PHP 8.2+, required extensions enabled, `intl` recommended.
- `config/env.php` created by installer and backed up off-server.
- `config/`, `storage/` and subfolders writable; `/storage` not web-accessible.
- HTTPS enforced before registering a network agent.
- Cron entries installed: backup, billing, network, notify.
- `php bin/system_check.php --runtime` has no blocking failure.
- One real MikroTik has passed **Test connection** in a lab before `auto_ops_enabled` is switched on.

## AI Intelligence verification (can run without DB)

```bash
# Static check includes AI routes, controllers, views, permissions
php tests/static_check.php

# Unit tests include agent protocol (no DB)
php tests/agent_unit.php

# Lint AI services
php -l app/Services/AiService.php
php -l app/Services/AiProviderManager.php
php -l app/Services/AiPredictiveMaintenance.php
php -l app/Services/AiRateLimiter.php
php -l app/Services/AiExport.php
php -l app/Controllers/AiController.php
```

Expected: 11/11 static checks pass; 42/42 agent unit assertions pass; all PHP lint clean.

## Current local verification state

This workspace has no MySQL server or `config/env.php`, so the DB-backed suites (`tests/run.php`, `tests/agent_e2e.php`, runtime health checks) could not be executed here. Static checks, PHP lint and the agent unit suite pass. Run the DB suites on the target host before sign-off.
