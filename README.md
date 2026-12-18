# BOL ISP Manager — Phase 9 (Usage Accounting & Walled Garden)

Billing and network management for **Baizid Online (BOL)**, Chattogram. Pure PHP 8.2+, MySQL 8 / MariaDB 10.4+, Bootstrap 5, vanilla JS. No framework. Runs on cPanel shared hosting, a VPS, and XAMPP.

## What is included

| Phase | Area | Highlights |
|---|---|---|
| 1 | Foundation | Custom lightweight framework, installer, RBAC, audit hash-chain, customers/connections/packages/areas, backups, CLI tools, English + Bengali |
| 2 | Billing & accounting | Calendar / fixed-monthly / anniversary billing with pro-rating, invoices + PDF, duplicate-protected payments, advance, credit/debit notes, refunds (maker-checker), dunning, double-entry ledger, reconciliation. See `docs/BILLING.md` |
| 2b–3b | Dashboard & portal | 12 KPI widgets + Chart.js charts, router health, dark mode, isolated customer self-service portal (registration, invoices, payments, tickets, profile) |
| 3 | Network automation | BOL Network Agent (PHP CLI, outbound HTTPS), RouterOS API v6/v7 (plain + TLS, legacy + modern login, fingerprint pinning), safe job queue, PPPoE + Hotspot, session/health monitoring. See `docs/NETWORK.md` and `agent/README.md` |
| 4a–4e | Operations | Staff tickets, inventory + stock movements, employees/attendance/tasks, reporting center (CSV + PDF), bulk CSV import/export |
| 5 | AI intelligence | Local deterministic assistant (English + Bangla), revenue forecast, churn risk, anomaly detection, PDF reports, optional encrypted OpenAI/Claude/Gemini keys |
| 6 | Integrations | SMS (generic HTTP / BulkSMSBD / Infobip), WhatsApp (Meta Cloud / generic JSON), email via vendored PHPMailer, notification queue + logs, network topology view, `bin/notify.php` |
| 7 | Testing & production | Static route/view/security checks, CLI preflight, backup verifier, migration repair, deployment/testing/upgrade/recovery docs |
| 8 | Reseller/partner management | Reseller CRUD, partner wallet (top-up / commission / correction / statement), reseller wallet as a payment method, audit + double-entry ledger, `NumberSequence` partner codes |

Full status: `PROJECT_STATUS.md`. Roadmap/history: `TODO.md`.

## Upgrade an existing install
Upload the files (keep `config/env.php` and `storage/`), then **Settings → System check → Apply pending migrations** or `php bin/migrate.php --seed`. Add the notify cron below. Version-specific notes: `docs/UPGRADING.md`.

## Requirements
PHP ≥ 8.2 with `pdo_mysql, openssl, mbstring, json, ctype, zlib, dom` (recommended: `gd, intl, zip`) · MySQL ≥ 8.0.16 or MariaDB ≥ 10.4 · Apache with `mod_rewrite` or any server routing to `public/index.php`. No Composer step: Dompdf and PHPMailer are vendored in `lib/`.

## Install — cPanel shared hosting
1. Upload the project folder contents (e.g. `/home/USER/bol/`). Do **not** upload a local `config/env.php`.
2. Point the domain/subdomain document root to `bol/public`. If cPanel will not allow it, put the project in `public_html`; the root `.htaccess` routes into `/public` and blocks `app`, `config`, `storage`, `database`, `bin`, `agent`, `docs`.
3. Create a MySQL database + user with **ALL PRIVILEGES** (includes `TRIGGER`).
4. Select PHP 8.2+ and enable the extensions above.
5. Make `config/` and `storage/` (and subfolders) writable (755/775).
6. Open `https://your-domain/`, finish the installer, sign in, then clear every red item in **Settings → System check**.
7. Install the cron jobs (below). Enforce HTTPS before registering a network agent.

Step-by-step: `docs/DEPLOYMENT.md`.

## Install — XAMPP (Windows)
Copy to `C:\xampp\htdocs\bol`, start Apache + MySQL, create an empty database `bol` in phpMyAdmin, open `http://localhost/bol/`. Enable `openssl`, `mbstring`, `pdo_mysql` in `php.ini`.

## Cron jobs
```cron
* * * * *   /usr/local/bin/php /home/USER/bol/bin/network.php
*/5 * * * * /usr/local/bin/php /home/USER/bol/bin/notify.php --limit=25
0 0 * * *   /usr/local/bin/php /home/USER/bol/bin/backup.php
30 0 * * *  /usr/local/bin/php /home/USER/bol/bin/billing.php
```

## CLI
```
php bin/migrate.php [--seed]        apply pending migrations (+ reseed reference data)
php bin/system_check.php [--runtime] [--strict]   requirements / health preflight
php bin/verify_backup.php FILE.sql.gz            non-destructive backup verification
php bin/backup.php                  create a backup now
php bin/restore.php FILE.gz --yes   restore (destructive) and re-apply triggers
php bin/network.php                 network maintenance (cron every minute)
php bin/notify.php [--limit=N]      drain SMS/email/WhatsApp queue
php bin/billing.php [--date=Y-m-d] [--mode=..] [--dry-run]   daily billing run
php bin/purge-demo.php              remove demo data (refuses if demo customers have financial records)
php tests/static_check.php          DB-free route/view/security/encoding checks
php tests/agent_unit.php            agent protocol/Hotspot unit tests (no DB)
php tests/run.php H DB_test U P     financial suite (DESTRUCTIVE to that DB)
php tests/agent_e2e.php H DB_test U P  server + real agent + simulated router (DESTRUCTIVE to that DB)
```

## Testing
See `docs/TESTING.md` for the full smoke matrix, backup drill (`docs/BACKUP_RECOVERY.md`) and cPanel go-live checklist. In this workspace no MySQL server or `config/env.php` exists, so DB-backed suites and runtime health checks were **not** run locally; PHP lint (218 files), `tests/static_check.php` (11 checks) and `tests/agent_unit.php` (42 assertions) pass.

## Security notes
* `config/env.php` holds DB credentials and the **encryption key**. Back it up separately: without it, stored router passwords and integration secrets cannot be decrypted. It is created `0600`.
* Router API credentials default to **agent-local** (never sent to this server); stored-encrypted mode is optional.
* Secrets entered in `/integrations` and `/ai/settings` are encrypted at rest and never rendered back to the browser.
* Backups contain customer data; the folder is denied by `.htaccess`. Store copies off-server (see `docs/BACKUP_RECOVERY.md`).
* All POST routes are CSRF-protected except the three agent API routes (`static_check.php` enforces this). HTTPS is required before registering a network agent.
* Replace `public/assets/img/logo.svg` and `public/favicon.svg` with official BOL artwork (a clean placeholder is included).

## Known limitations
No walled-garden "please pay" page, no usage/traffic accounting, PPPoE-focused automation, English-only PDFs with BDT. A real MikroTik, live SMS/WhatsApp/SMTP providers and 1000+ subscriber performance still require on-site verification.
