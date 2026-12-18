# BOL ISP Manager — Phase 3 (network automation)

Billing and network management for **Baizid Online (BOL)**, Chattogram. Pure PHP 8.2+, MySQL 8 / MariaDB 10.4+, Bootstrap 5, vanilla JS. No framework. Runs on cPanel shared hosting and XAMPP.

## What is in this release

**Phase 1 (foundation)** — framework, installer, RBAC, audit hash-chain, customers/connections/packages/areas, routers + agent registration + job-queue producer, backups, English/Bengali.

**Phase 2 (billing)** — calendar / fixed-monthly / anniversary billing with pro-rating, invoices + PDF, payments with duplicate protection, advance, credit/debit notes, refunds (maker-checker), dunning, double-entry ledger, reconciliation. See `docs/BILLING.md`.

**Phase 3 (this release) — network automation.** See `docs/NETWORK.md` and `agent/README.md`.

| Area | Delivered |
|---|---|
| BOL Network Agent | Standalone PHP CLI program (`agent/`), outbound HTTPS only, own RouterOS API v6/v7 client (plain + TLS, legacy + modern login, TLS fingerprint pinning), systemd/Windows service files |
| Agent API | Token-authenticated, stateless JSON API: poll / result / health. IP & CIDR allow-list, HTTPS enforced, brute-force throttle, lease tokens, replay-safe results |
| Job queue | Lease with visibility timeout, desired-state specs built at lease time, retry with back-off, dead-letter, manual retry/cancel, change-while-running detection |
| Automation | New/activated → provision; suspended (manual or non-payment) → disable + drop session; reactivate; speed change → profile update + session reset; rename/router move → old secret removed; disconnect → removed. PPPoE **and** Hotspot |
| Safety gates | Nothing automatic until: global switch + per-router switch + passed router connection test + active agent. Manual "Sync pending now" for operators |
| Monitoring | Router health history + chart, live sessions (search, disconnect), session history, offline/online notifications, stale-router detection, retention purge |
| Credentials | Router passwords stay on the agent machine by default; optional encrypted server storage |

## Upgrading from Phase 2
Upload files (keep `config/env.php`) → **Settings → System check → Apply pending migrations** (backs up first) or `php bin/migrate.php`. Add the cron line `* * * * * /usr/local/bin/php /home/USER/bol/bin/network.php`. Then follow the go-live checklist in `docs/NETWORK.md`.

## Not built yet
Resellers/portal/tickets/installations (Phase 4), inventory and full accounting screens (5), SMS/e-mail delivery, XLSX export and reports (6). Also not included: walled-garden "please pay" page for suspended users, usage/traffic accounting, importing existing router secrets.

## Requirements
PHP ≥ 8.2 with `pdo_mysql, openssl, mbstring, json, ctype, zlib` · MySQL ≥ 8.0.16 or MariaDB ≥ 10.4 · Apache with `mod_rewrite` (or any server routing to `public/index.php`).

## Install — cPanel shared hosting
1. Upload the project folder contents to your account (e.g. `/home/USER/bol/`).
2. Point the domain/subdomain **document root to `bol/public`** (cPanel → Domains). If you cannot change it, put the project in `public_html` — the root `.htaccess` routes everything into `/public` and blocks `app`, `config`, `storage`, `database`, `bin`.
3. cPanel → *MySQL Databases*: create a database + user, grant **ALL PRIVILEGES** (this includes `TRIGGER`, needed for the optional append-only protections).
4. cPanel → *Select PHP Version*: choose 8.2+, enable the extensions above.
5. Make `config/` and `storage/` (and sub-folders) writable (755/775).
6. Open `https://your-domain/` → the wizard starts. Finish, sign in, then open **Settings → System check** and clear every red item.
7. Cron (cPanel → Cron Jobs): backups daily `/usr/local/bin/php /home/USER/bol/bin/backup.php` and billing daily 00:30 `/usr/local/bin/php /home/USER/bol/bin/billing.php`
8. PDF generation needs nothing extra: Dompdf is bundled in `lib/dompdf` (needs PHP `dom`, `mbstring`; `gd` recommended). PHPMailer arrives with e-mail in Phase 6.

## Install — XAMPP (Windows)
Copy to `C:\xampp\htdocs\bol`, start Apache + MySQL, create an empty database `bol` in phpMyAdmin, open `http://localhost/bol/`. (`php.ini`: enable `extension=openssl`, `mbstring`, `pdo_mysql`.)

## CLI
```
php bin/migrate.php [--seed]        apply pending migrations
php bin/backup.php                  create a backup now
php bin/restore.php FILE.gz --yes   restore (destructive) and re-apply triggers
php bin/network.php                 network maintenance (cron every minute)
php tests/agent_unit.php            agent protocol/Hotspot tests (no DB)
php tests/agent_e2e.php H DB_test U P   server + real agent + simulated router (DESTRUCTIVE to that DB)
php bin/billing.php [--date=YYYY-MM-DD] [--mode=..] [--dry-run]   daily billing run (cron)
php tests/run.php H DB_test U P     financial test-suite (DESTRUCTIVE to that DB)
php bin/purge-demo.php              remove demo data (refuses if demo customers have financial records)
```

## Security notes
* `config/env.php` holds DB credentials and the **encryption key**. Back it up separately: without the key, stored connection passwords cannot be decrypted. It is created `0600`.
* Router API credentials default to **agent-local** (never sent to this server). Stored-encrypted mode exists for convenience only.
* Backups contain customer data; the folder is denied by `.htaccess` and files have random suffixes. Download and store them off-server.
* Enable HTTPS before registering a network agent.
* Replace `public/assets/img/logo.svg` and `public/favicon.svg` with the official BOL artwork (a clean placeholder mark is included; the official logo file was not available to me).

## Tested in this build
* **Billing/finance (67 assertions):** `tests/run.php` — unchanged and still green.
* **Network (69 + 42 assertions):** `tests/agent_e2e.php` runs a real web server, the real agent and a simulated MikroTik through API security, the connection-test gate, provisioning, suspend/reactivate, speed changes, renames, router outage with back-off, dead-letter and retry, lease expiry/replay, sessions/history, server-stored credentials. `tests/agent_unit.php` covers the RouterOS wire protocol and Hotspot.
* **UI over HTTP:** network pages, job retry/cancel, disconnect, profile sync, technician-role permissions.
* **Upgrade:** Phase 2 database with data → Phase 3 migration, idempotent re-run.
* **NOT tested — please read:** a **real MikroTik** (the simulator is my own model of RouterOS; field names/values such as `disabled`, error texts and policy names may differ on your firmware — follow the go-live checklist on a lab router first), RouterOS `api-ssl` with a real certificate, Windows service setup, MySQL 8 itself, cPanel itself, reseller-scoped views with live data.
* **Known limitations:** PDFs are English with "BDT"; a voided invoice waives that period; PPPoE-only billing; suspended customers are disabled outright (no walled garden).
