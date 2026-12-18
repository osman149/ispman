# BOL ISP Manager

<div align="center">

**Billing, network automation & usage accounting for ISPs — built for cPanel shared hosting & VPS.**

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB3?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![MySQL/MariaDB](https://img.shields.io/badge/MySQL%2FMariaDB-8%20%2F%2010.4%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://mariadb.org)
[![Bootstrap 5](https://img.shields.io/badge/Bootstrap-5-7952B3?style=flat-square&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![cPanel Ready](https://img.shields.io/badge/cPanel-Shared%20Hosting%20%2F%20VPS-FFA100?style=flat-square&logo=cpanel&logoColor=white)](#install-cpanel-shared-hosting)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg?style=flat-square)](#license)
[![Phase 9](https://img.shields.io/badge/Phase-9%20Usage%20%26%20Walled%20Garden-28a745?style=flat-square)](#phase-9-usage-accounting--walled-garden)

</div>

---

## Table of Contents

- [Overview](#overview)
- [Key Features](#key-features)
- [Phase Roadmap](#phase-roadmap)
- [Tech Stack](#tech-stack)
- [Project Structure](#project-structure)
- [Installation — cPanel Shared Hosting](#installation--cpanel-shared-hosting)
- [Installation — XAMPP (Windows)](#installation--xampp-windows)
- [Cron Jobs](#cron-jobs)
- [CLI Commands](#cli-commands)
- [Usage](#usage)
- [Configuration](#configuration)
- [Testing](#testing)
- [Security](#security)
- [Known Limitations](#known-limitations)
- [Contributing](#contributing)
- [License](#license)
- [Support](#support)

---

## Overview

**BOL ISP Manager** is a complete internet service provider management platform built for **Baizid Online (BOL)**, Chattogram. It handles the full subscriber lifecycle — from provisioning and billing to network automation, reseller/partner management, and usage accounting with walled-garden enforcement.

It is a **dependency-free custom PHP 8.2+ framework** (no Laravel, no Composer required). Dompdf and PHPMailer are vendored in `lib/`. Designed to run on **cPanel shared hosting, VPS, and XAMPP** with zero environment friction.

> 📊 Full phase status: [`PROJECT_STATUS.md`](PROJECT_STATUS.md) · Roadmap/history: [`TODO.md`](TODO.md) · Upgrade notes: [`docs/UPGRADING.md`](docs/UPGRADING.md)

---

## Key Features

| Area | Capabilities |
|------|-------------|
| **Subscribers** | Customer CRUD, connections (PPPoE/Hotspot), packages, areas, NID, MAC, static IP, advance balance |
| **Billing** | Calendar / fixed-monthly / anniversary cycles with pro-rating, invoices + PDF, duplicate-protected payments, credit/debit notes, refunds (maker-checker), dunning, double-entry ledger, reconciliation |
| **Dashboard** | 12 KPI widgets + Chart.js charts, router health, dark mode |
| **Customer Portal** | Isolated self-service portal — registration, login, invoices, payments, tickets, profile |
| **Network Automation** | BOL Network Agent (PHP CLI, outbound HTTPS), RouterOS API v6/v7 (plain + TLS, legacy + modern login, fingerprint pinning), safe job queue, PPPoE + Hotspot, session/health monitoring |
| **Operations** | Staff tickets, inventory + stock movements, employees/attendance/tasks, reporting center (CSV + PDF), bulk CSV import/export |
| **AI Intelligence** | Local deterministic assistant (English + Bangla), revenue forecast, churn risk, anomaly detection, PDF reports, optional encrypted OpenAI/Claude/Gemini keys |
| **Integrations** | SMS (generic HTTP / BulkSMSBD / Infobip), WhatsApp (Meta Cloud / generic JSON), email via vendored PHPMailer, notification queue + logs, network topology view |
| **Resellers** | Reseller CRUD, partner wallet (top-up / commission / correction / statement), reseller wallet as a payment method, `NumberSequence` partner codes |
| **Phase 9 — Usage & Walled Garden** | Per-connection data quota vs `packages.data_quota_mb`, auto-suspend/reactivation, threshold alerts (50/75/90/100%), usage reports, captive portal / walled-garden redirect page |

---

## Phase Roadmap

| Phase | Area | Status |
|-------|------|--------|
| 1 | Foundation — framework, installer, RBAC, audit hash-chain | ✅ Done |
| 2 | Billing & accounting | ✅ Done |
| 2b–3b | Dashboard & customer portal | ✅ Done |
| 3 | Network automation (RouterOS agent) | ✅ Done |
| 4a–4e | Operations — tickets, inventory, staff, reports, import/export | ✅ Done |
| 5 | AI intelligence | ✅ Done |
| 6 | Integrations — SMS / WhatsApp / email / topology | ✅ Done |
| 7 | Testing & production hardening | ✅ Done |
| 8 | Reseller / partner wallet management | ✅ Done |
| 9 | Usage accounting & walled garden | ✅ Done |

---

## Tech Stack

```
Backend : PHP 8.2+ (no Composer, no framework)
Database: MySQL 8.0.16+ / MariaDB 10.4+
Frontend: Bootstrap 5, vanilla JS, Chart.js
PDF     : Dompdf (vendored)
Mail    : PHPMailer (vendored)
Auth    : bcrypt password hashing, CSRF tokens, AES-256-GCM credential encryption
```

---

## Project Structure

```
bol-isp-manager/
├── app/
│   ├── Core/             # Framework core (Router, Database, View, Auth, Csrf, Session, Lang, Config)
│   ├── Controllers/      # HTTP controllers (admin + Portal/)
│   ├── Models/           # Domain models (Customer, Package, Invoice, …)
│   ├── Services/         # Business services (UsageService, PaymentService, NetworkSyncService, …)
│   ├── Support/          # Helpers (Paginator, Scope, Money, Phone)
│   └── Views/            # Blade-like PHP views (layouts/main, layouts/portal, admin pages)
├── config/               # app.php (version), env.php (created by installer, 0600)
├── database/migrations/  # Numbered SQL migrations (001_core … 016_quota_exceeded_reason)
├── lib/                  # Vendored: Dompdf, PHPMailer
├── public/               # Document root (index.php, assets/)
├── storage/              # Backups, logs, cache, sessions (writable)
├── tests/                # static_check, agent_unit, run, agent_e2e
├── docs/                 # DEPLOYMENT, UPGRADING, TESTING, NETWORK, BILLING, ARCHITECTURE
└── agent/                # BOL Network Agent (PHP CLI)
```

---

## Installation — cPanel Shared Hosting

1. **Upload** the project folder contents (e.g. `/home/USER/bol/`). Do **not** upload a local `config/env.php`.
2. **Document root:** point the domain/subdomain to `bol/public`.  
   If cPanel won't allow it, place the project in `public_html` — the root `.htaccess` routes into `/public` and blocks `app`, `config`, `storage`, `database`, `bin`, `agent`, `docs`.
3. **Database:** create a MySQL database + user with **ALL PRIVILEGES** (includes `TRIGGER`).
4. **PHP:** select **PHP 8.2+** and enable `pdo_mysql, openssl, mbstring, json, ctype, zlib, dom` (recommended: `gd, intl, zip`).
5. **Permissions:** make `config/` and `storage/` (and subfolders) writable (`755`/`775`).
6. **Run installer:** open `https://your-domain/`, complete the installer, sign in, then clear every red item in **Settings → System check**.
7. **Cron:** install the cron jobs below. Enforce **HTTPS** before registering a network agent.

Step-by-step: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md)

---

## Installation — XAMPP (Windows)

Copy to `C:\xampp\htdocs\bol`, start Apache + MySQL, create an empty database `bol` in phpMyAdmin, open `http://localhost/bol/`. Enable `openssl`, `mbstring`, `pdo_mysql` in `php.ini`.

---

## Cron Jobs

```cron
* * * * *   /usr/local/bin/php /home/USER/bol/bin/network.php
*/5 * * * * /usr/local/bin/php /home/USER/bol/bin/notify.php --limit=25
0 0 * * *   /usr/local/bin/php /home/USER/bol/bin/backup.php
30 0 * * *  /usr/local/bin/php /home/USER/bol/bin/billing.php
```

---

## CLI Commands

```
php bin/migrate.php [--seed]                         apply pending migrations (+ reseed reference data)
php bin/system_check.php [--runtime] [--strict]      requirements / health preflight
php bin/verify_backup.php FILE.sql.gz                non-destructive backup verification
php bin/backup.php                                   create a backup now
php bin/restore.php FILE.gz --yes                    restore (destructive) and re-apply triggers
php bin/network.php                                  network maintenance (cron every minute)
php bin/notify.php [--limit=N]                       drain SMS/email/WhatsApp queue
php bin/billing.php [--date=Y-m-d] [--mode=..] [--dry-run]   daily billing run
php bin/purge-demo.php                               remove demo data (refuses if demo customers have financial records)
php tests/static_check.php                           DB-free route/view/security/encoding checks
php tests/agent_unit.php                             agent protocol/Hotspot unit tests (no DB)
php tests/run.php H DB_test U P                      financial suite (DESTRUCTIVE to that DB)
php tests/agent_e2e.php H DB_test U P                server + real agent + simulated router (DESTRUCTIVE to that DB)
```

---

## Usage

### Usage Accounting & Walled Garden (Phase 9)

- Each `package` carries `data_quota_mb`. Usage is reconciled per billing cycle (`calendar`, `fixed_monthly`, `anniversary`) from `active_sessions` + `session_history`.
- Connections exceeding quota are **auto-suspended** (walled garden) and can be reactivated at cycle reset or manually.
- Staff view: `/usage` (list), `/usage/{id}` (detail + reconcile), `/usage/report` (system-wide GB report).
- Captive portal: suspended/quota-exceeded customers are redirected to `/portal/captive` on login, showing their usage, quota, cycle, and support contact.
- Permissions: `usage.view` (staff), `usage.manage` (reconcile).

### Reseller / Partner Wallet (Phase 8)

- Reseller CRUD with partner wallet balance, top-up / commission / correction / statement.
- Reseller wallet is a payment method inside the atomic payment transaction with double-entry ledger.
- Read-only `/my-wallet` for linked reseller users.

---

## Configuration

`config/app.php` — application version, base URL override, session settings.  
`config/env.php` — **created by the installer** (mode `0600`). Holds DB credentials and the **encryption key**. Back it up separately; without it, stored router passwords and integration secrets cannot be decrypted.

Preserve `config/env.php` and `storage/` on upgrades.

---

## Testing

See [`docs/TESTING.md`](docs/TESTING.md) for the full smoke matrix, backup drill (`docs/BACKUP_RECOVERY.md`) and cPanel go-live checklist.

> No MySQL server or `config/env.php` exists in this workspace, so DB-backed suites and runtime health checks were **not** run locally; PHP lint (all files), `tests/static_check.php` (11 checks) and `tests/agent_unit.php` (42 assertions) pass.

| Check / Suite | Result |
|---------------|--------|
| PHP lint (all project PHP files) | ✅ Pass — 0 failures |
| `tests/static_check.php` | ✅ 11 checks passed |
| `tests/agent_unit.php` | ✅ 42 assertions passed |
| `bin/system_check.php` (requirements) | ✅ Pass |
| `bin/verify_backup.php` (synthetic backup) | ✅ Pass |

Real cPanel deployment, real MikroTik lab, live SMS/WhatsApp/SMTP providers, restore drill, and 1000+ subscriber performance testing remain environment-dependent.

---

## Security

* `config/env.php` holds DB credentials and the **encryption key** — back it up separately (`0600`).
* Router API credentials default to **agent-local** (never sent to this server); stored-encrypted mode is optional.
* Secrets in `/integrations` and `/ai/settings` are encrypted at rest (AES-256-GCM) and never rendered back.
* All POST routes are CSRF-protected except the three agent API routes (enforced by `static_check.php`).
* HTTPS is required before registering a network agent.
* Backups contain customer data; the backup folder is denied by `.htaccess`. Store copies off-server.

---

## Known Limitations

* PPPoE-focused network automation (Hotspot supported).
* PDF reports are English-only with BDT currency.
* A real MikroTik lab, live SMS/WhatsApp/SMTP providers, and 1000+ subscriber performance require on-site verification.
* The walled-garden "please pay" captive page **is now implemented** (`/portal/captive`) as of Phase 9 — replace placeholder artwork (`public/assets/img/logo.svg`, `public/favicon.svg`) with official BOL branding before production.

---

## Contributing

1. Fork the repository.
2. Create a feature branch (`git checkout -b feature/your-feature`).
3. Commit your changes (`git commit -m "feat: ..."`).
4. Push to the branch (`git push origin feature/your-feature`).
5. Open a Pull Request.

Please run `php tests/static_check.php` and `php tests/agent_unit.php` before submitting.

---

## License

MIT License. See [`LICENSE`](LICENSE) for details.

---

## Support

* **Docs:** [`docs/`](docs/) — deployment, upgrading, testing, network, billing, architecture
* **Status:** [`PROJECT_STATUS.md`](PROJECT_STATUS.md)
* **Issues:** Open a GitHub issue for bugs or feature requests
* **Contact:** support@baizid.online

---

<div align="center">

**BOL ISP Manager** · Baizid Online, Chattogram · Phase 9: Usage Accounting & Walled Garden

</div>
