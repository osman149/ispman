# BOL ISP Manager

<div align="center">

**Billing, Network Automation & Usage Accounting for ISPs — cPanel & VPS Ready**

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB3?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL/MariaDB](https://img.shields.io/badge/MySQL%2FMariaDB-8%20%2F%2010.4%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mariadb.org)
[![Bootstrap 5](https://img.shields.io/badge/Bootstrap-5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![cPanel Ready](https://img.shields.io/badge/cPanel-Shared%20%2F%20VPS-FFA100?style=for-the-badge&logo=cpanel&logoColor=white)](#installation)
[![MIT License](https://img.shields.io/badge/License-MIT-green.svg?style=for-the-badge)](#license)
[![Phase 12](https://img.shields.io/badge/Phase-12%20Complete%20%2F%20All%20Modules-28a745?style=for-the-badge)](#phase-roadmap)

</div>

---

<div align="center">

> **BOL ISP Manager** — A complete internet service provider management platform by **Baizid Online (BOL)**.  
> Built on a dependency-free PHP 8.2+ framework. No Laravel. No Composer required. Dompdf and PHPMailer are vendored in `lib/`.

</div>

---

## 📑 Table of Contents

<details>
<summary>Click to expand navigation</summary>

- [🚀 Overview](#-overview)
- [✨ Key Features](#-key-features)
- [📂 Project Layout](#-project-layout)
- [🏗️ Architecture](#️-architecture)
- [🗺️ Phase Roadmap](#️-phase-roadmap)
- [🛠️ Tech Stack](#️-tech-stack)
- [💾 Installation — cPanel Shared Hosting](#-installation--cpanel-shared-hosting)
- [🪟 Installation — XAMPP (Windows)](#-installation--xampp-windows)
- [⏰ Cron Jobs](#-cron-jobs)
- [💻 CLI Commands](#-cli-commands)
- [🔐 Security](#-security)
- [🧪 Testing](#-testing)
- [⚠️ Known Limitations](#️-known-limitations)
- [🤝 Contributing](#-contributing)
- [📄 License](#-license)
- [📞 Support](#-support)

</details>

---

## 🚀 Overview

BOL ISP Manager handles the full subscriber lifecycle — from provisioning and billing to network automation, reseller/partner management, and usage accounting with walled-garden enforcement.

| Capability | Description |
|------------|-------------|
| **Subscribers** | Customer CRUD, PPPoE/Hotspot connections, packages, areas, NID, MAC, static IP, advance balance |
| **Billing** | Calendar / fixed-monthly / anniversary cycles with pro-rating, invoices + PDF, duplicate-protected payments, credit/debit notes, refunds (maker-checker), dunning, double-entry ledger |
| **Customer Portal** | Isolated self-service portal — registration, login, invoices, payments, tickets, profile |
| **Network Automation** | BOL Network Agent (PHP CLI), RouterOS API v6/v7 (plain + TLS, fingerprint pinning), safe job queue, session/health monitoring |
| **Operations** | Staff tickets, inventory + stock, employees/attendance/tasks, reporting center (CSV + PDF), bulk CSV import/export |
| **AI Intelligence** | Local deterministic assistant (English + Bangla), revenue forecast, churn risk, anomaly detection |
| **Integrations** | SMS (generic / BulkSMSBD / Infobip), WhatsApp (Meta Cloud / generic), email via PHPMailer, notification queue, topology view |
| **Resellers** | Partner CRUD, wallet top-up / commission / correction / statement, wallet as payment method |
| **Usage & Walled Garden** | Per-connection data quota vs package limit, auto-suspend/reactivation, threshold alerts (50/75/90/100%), usage reports, captive portal redirect |

> 📊 Full phase status: [`PROJECT_STATUS.md`](PROJECT_STATUS.md) · Roadmap/history: [`TODO.md`](TODO.md) · Upgrade notes: [`docs/UPGRADING.md`](docs/UPGRADING.md)

---

## 📂 Project Layout

```text
bol-isp-manager/
├── app/
│   ├── Core/             # Framework core: Router, Database, View, Auth, Csrf, Session, Lang, Config
│   ├── Controllers/      # HTTP controllers (admin + Portal/)
│   │   └── Portal/       # Customer portal controllers (Auth, Dashboard, Captive)
│   ├── Models/           # Domain models (Customer, Package, Invoice, …)
│   ├── Services/         # Business services (UsageService, PaymentService, NetworkSyncService, …)
│   ├── Support/          # Helpers (Paginator, Scope, Money, Phone)
│   └── Views/            # Views (layouts/main, layouts/portal, admin pages)
├── config/
│   ├── app.php           # Application version & settings
│   └── env.php           # Installer-created (0600) — DB credentials + encryption key
├── database/migrations/  # Numbered SQL migrations (001_core … 016_quota_exceeded_reason)
├── lib/                  # Vendored: Dompdf, PHPMailer
├── public/               # Document root (index.php, assets/)
├── storage/              # Backups, logs, cache, sessions (writable)
├── tests/                # static_check, agent_unit, run, agent_e2e
├── docs/                 # DEPLOYMENT, UPGRADING, TESTING, NETWORK, BILLING, ARCHITECTURE
└── agent/                # BOL Network Agent (PHP CLI)
```

### Project structure diagram

```mermaid
graph TD
    subgraph Public ["public/ (Document Root)"]
        index[ index.php ]
        assets[ assets/ ]
    end

    subgraph App ["app/"]
        Core[ Core/ ]
        Ctrl[ Controllers/ ]
        Models[ Models/ ]
        Svc[ Services/ ]
        Views[ Views/ ]
    end

    subgraph Config ["config/"]
        app[ app.php ]
        env[ env.php ]
    end

    subgraph DB ["database/migrations/"]
        m[ 001 → 016.sql ]
    end

    subgraph Storage ["storage/"]
        backups[ backups/ ]
        logs[ logs/ ]
        cache[ cache/ ]
    end

    subgraph Tests ["tests/"]
        static[ static_check.php ]
        unit[ agent_unit.php ]
    end

    Public --> App
    App --> Config
    App --> DB
    App --> Storage
    Tests -.-> App
```

---

## 🏗️ Architecture

```mermaid
flowchart LR
    subgraph UserLayer ["User Layer"]
        Staff[ Staff Admin ]
        Customer[ Customer Portal ]
    end

    subgraph Web ["Web Layer (PHP 8.2+)"]
        Router[ Router ]
        Controller[ Controllers ]
        Service[ Services ]
    end

    subgraph Data ["Data Layer"]
        MySQL[ ( MySQL / MariaDB ) ]
        Storage[ storage/ ]
    end

    subgraph Network ["Network Layer"]
        Agent[ BOL Network Agent ]
        RouterOS[ MikroTik RouterOS ]
    end

    Staff --> Web
    Customer --> Web
    Web --> Data
    Agent <--> RouterOS
    Agent -.-> Web
```

---

## 🗺️ Phase Roadmap

| Phase | Area | Status |
|-------|------|--------|
| 1 | Foundation — framework, installer, RBAC, audit hash-chain | ✅ Done |
| 2 | Design System & Global Application Shell — reusable components, layouts, dashboard | ✅ Done |
| 3 | Dashboard completion — KPIs, charts, router health, i18n | ✅ Done |
| 4 | Customer Management UI — breadcrumbs, tabbed profile (Overview, Personal, Connection, Billing, Payments, Network, Tickets, Activity) | ✅ Done |
| 5 | Package Management UI — breadcrumbs, create/edit forms | ✅ Done |
| 6 | Billing & Invoice UI — breadcrumbs, list/show/create views | ✅ Done |
| 7 | Payment Management UI — breadcrumbs, list/show/create views | ✅ Done |
| 8 | Direct API Network Management UI — breadcrumbs, routers/PPPoE/Hotspot/Jobs/Reconcile/Diagnostic | ✅ Done |
| 9 | Settings/System Management UI — breadcrumbs, system/backups/areas | ✅ Done |
| 10 | MikroTik Direct API Integration — direct PHP-to-MikroTik API-SSL engine, controllers, views, cron | ✅ Done |
| 11 | Tickets/Support UI — breadcrumbs, index/show/create views | ✅ Done |
| 12 | Reports/Analytics UI — breadcrumbs, revenue/outstanding/collections/aging/packages | ✅ Done |

---

## 🛠️ Tech Stack

```
Backend   : PHP 8.2+ (no Composer, no framework)
Database  : MySQL 8.0.16+ / MariaDB 10.4+
Frontend  : Bootstrap 5, vanilla JS, Chart.js
PDF       : Dompdf (vendored in lib/)
Mail      : PHPMailer (vendored in lib/)
Auth      : bcrypt, CSRF tokens, AES-256-GCM credential encryption
Hosting   : cPanel shared hosting, VPS, XAMPP
```

---

## 💾 Installation — cPanel Shared Hosting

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

## 🪟 Installation — XAMPP (Windows)

Copy to `C:\xampp\htdocs\bol`, start Apache + MySQL, create an empty database `bol` in phpMyAdmin, open `http://localhost/bol/`. Enable `openssl`, `mbstring`, `pdo_mysql` in `php.ini`.

---

## ⏰ Cron Jobs

```cron
* * * * *   /usr/local/bin/php /home/USER/bol/bin/network.php
*/5 * * * * /usr/local/bin/php /home/USER/bol/bin/notify.php --limit=25
0 0 * * *   /usr/local/bin/php /home/USER/bol/bin/backup.php
30 0 * * *  /usr/local/bin/php /home/USER/bol/bin/billing.php
```

---

## 💻 CLI Commands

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

## 🔐 Security

| Item | Practice |
|------|----------|
| `config/env.php` | Holds DB credentials + **encryption key**. Created `0600`. Back it up separately — without it, stored secrets cannot be decrypted. |
| Router credentials | Default to **agent-local** (never sent to this server); stored-encrypted mode is optional. |
| Integration secrets | Encrypted at rest (AES-256-GCM), never rendered back to the browser. |
| CSRF | All POST routes protected except the three agent API routes (enforced by `static_check.php`). |
| HTTPS | Required before registering a network agent. |
| Backups | Folder denied by `.htaccess`. Store copies off-server. |

Preserve `config/env.php` and `storage/` on upgrades.

---

## 🧪 Testing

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

## ⚠️ Known Limitations

* PPPoE-focused network automation (Hotspot supported).
* PDF reports are English-only with BDT currency.
* A real MikroTik lab, live SMS/WhatsApp/SMTP providers, and 1000+ subscriber performance require on-site verification.
* The walled-garden "please pay" captive page **is now implemented** (`/portal/captive`) as of Phase 9 — replace placeholder artwork (`public/assets/img/logo.svg`, `public/favicon.svg`) with official BOL branding before production.

---

## 🤝 Contributing

1. Fork the repository.
2. Create a feature branch (`git checkout -b feature/your-feature`).
3. Commit your changes (`git commit -m "feat: ..."`).
4. Push to the branch (`git push origin feature/your-feature`).
5. Open a Pull Request.

Please run `php tests/static_check.php` and `php tests/agent_unit.php` before submitting.

---

## 📄 License

MIT License. See [`LICENSE`](LICENSE) for details.

---

## 📞 Support

* **Docs:** [`docs/`](docs/) — deployment, upgrading, testing, network, billing, architecture
* **Status:** [`PROJECT_STATUS.md`](PROJECT_STATUS.md)
* **Issues:** Open a GitHub issue for bugs or feature requests
* **Contact:** support@baizid.online

---

<div align="center">

**BOL ISP Manager** · Baizid Online, Chattogram · All Phases Complete (1–12)

</div>
