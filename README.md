<div align="center">

<img src="https://github.com/osman149/ispman/blob/main/public/assets/img/ispman.png" alt="BOL ISP Manager logo" width="88" height="88" style="border-radius: 12px;">

# BOL ISP Manager

**Baizid Online** &nbsp;·&nbsp; Connecting You to a Better Tomorrow.

ISP Billing & Network Management Platform — subscriber lifecycle, billing, payments, MikroTik network automation, and business analytics for ISPs in Bangladesh.

</div>

<div align="center">

[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB3?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL/MariaDB](https://img.shields.io/badge/MySQL%2FMariaDB-8%20%2F%2010.4%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mariadb.org)
[![Bootstrap 5](https://img.shields.io/badge/Bootstrap-5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![cPanel Ready](https://img.shields.io/badge/cPanel-Shared%20%2F%20VPS-FFA100?style=for-the-badge&logo=cpanel&logoColor=white)](#installation)
[![MikroTik API-SSL](https://img.shields.io/badge/MikroTik-API--SSL-0D9488?style=for-the-badge)](https://mikrotik.com)
[![BDT ৳](https://img.shields.io/badge/Currency-BDT%20৳-1769AA?style=for-the-badge)](https://www.bb.org.bd)
[![Asia/Dhaka](https://img.shields.io/badge/Timezone-Asia%2FDhaka-2488D8?style=for-the-badge)](https://en.wikipedia.org/wiki/Bangladesh_Standard_Time)

</div>

<div align="center">

[Overview](#overview) &nbsp;|&nbsp;
[Features](#feature-showcase) &nbsp;|&nbsp;
[Architecture](#system-architecture) &nbsp;|&nbsp;
[Installation](#installation-guide) &nbsp;|&nbsp;
[Documentation](#documentation-center) &nbsp;|&nbsp;
[Roadmap](#roadmap) &nbsp;|&nbsp;
[Security](#security)

</div>

---

## Overview

BOL ISP Manager is a unified ISP management platform built for internet service providers operating in Bangladesh. It centralizes the full subscriber lifecycle — from provisioning and billing to payment collection, MikroTik network automation, reseller accounting, and usage analytics — in a single cPanel-compatible PHP application.

Designed for shared hosting and VPS environments, the platform requires no framework, no Composer step, and no Laravel. Dompdf and PHPMailer are vendored in `lib/`. All monetary values use BDT (৳) with Asia/Dhaka timezone, and the interface supports English and Bengali.

### At a Glance

| | |
|---|---|
| **Product** | BOL ISP Manager |
| **Company** | Baizid Online (BOL) |
| **Category** | ISP Billing & Network Management |
| **Primary Market** | Bangladesh |
| **Currency** | BDT (৳) |
| **Timezone** | Asia/Dhaka |
| **Version** | 1.16.0-phase5 |
| **Architecture** | Monolithic PHP, multi-module |

---

## Feature Showcase

Features are grouped by module. Status tags reflect actual implementation: <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> <span style="background:#94a3b8;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Planned</span>

| Module | Key Capabilities | Status |
|---|---|---|
| **Subscriber Management** | Customer CRM, NID/MAC/static IP, connection management, subscriber history, bulk CSV import/export | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| **Smart Billing** | Three billing modes (Calendar, Fixed Monthly, Anniversary), automatic invoices with pro-rating, partial/advance payments, duplicate-payment protection | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| **MikroTik Network Management** | Multi-router (RouterOS v6/v7), Direct PHP-to-MikroTik API-SSL, BOL Network Agent, PPPoE & Hotspot provisioning, bandwidth profiles, active sessions, router health | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| **Financial Management** | Payment collection (Cash, bKash, Nagad, Rocket, Bank, Card), reseller wallet accounting, double-entry ledger, credit/debit notes, refunds with maker-checker, trial balance | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| **Business Operations** | Support tickets (staff + portal), inventory & stock movement, employee & attendance management, RBAC, notification queue (SMS/WhatsApp/email) | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| **AI Intelligence** | Multi-provider LLM (OpenAI, Claude, Gemini, OpenRouter, Groq, Custom), natural-language queries, revenue forecasting, churn prediction, anomaly detection, automated reports, predictive maintenance, health scores, automation rules with approval workflow, usage logging, rate limiting, CSV/Excel export, prompt injection protection, audit trail | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| **Customer Experience** | Self-service portal (login/registration), invoice & payment history, connection information, support tickets, captive portal / walled garden | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |

---

## Screenshot Gallery

The following screenshots document the BOL ISP Manager interface. If a screenshot is not yet available, the slot is marked as a placeholder.

| Screen | Description | Image |
|---|---|---|
| Admin Dashboard | KPI widgets, revenue charts, router health, upcoming renewals, recent activity | <em>Pending — add `public/assets/screenshots/dashboard.png`</em> |
| Customer Management | Tabbed customer profile: Overview, Personal, Connection, Billing, Payments, Network, Tickets, Activity | <em>Pending — add `public/assets/screenshots/customers.png`</em> |
| Billing Dashboard | Invoice list with filters, status badges, PDF export, payment collection actions | <em>Pending — add `public/assets/screenshots/billing.png`</em> |
| Payment Collection | Multi-method payment entry, receipt generation, advance balance tracking | <em>Pending — add `public/assets/screenshots/payments.png`</em> |
| Router Management | Multi-router list with connection test, health status, direct API controls | <em>Pending — add `public/assets/screenshots/routers.png`</em> |
| Network Monitoring | Live sessions, router CPU/RAM/temperature, network topology visualization | <em>Pending — add `public/assets/screenshots/network.png`</em> |
| PPPoE Management | PPPoE subscriber provisioning, session monitoring, rate-limit profiles | <em>Pending — add `public/assets/screenshots/pppoe.png`</em> |
| Customer Portal | Self-service portal: login, registration, invoices, payments, support tickets | <em>Pending — add `public/assets/screenshots/portal.png`</em> |

To contribute screenshots, place PNG images under `public/assets/screenshots/` and reference them in this section.

---

## System Architecture

BOL ISP Manager follows a clean separation between the web application layer and the network integration layer. Two network integration paths are supported:

1. **Direct PHP-to-MikroTik API-SSL** — the server connects directly to each MikroTik router over API-SSL. No separate agent is required.
2. **BOL Network Agent** — a LAN-based PHP agent that polls the server over HTTPS and executes RouterOS API commands locally. Router credentials never leave the LAN.

### Application Architecture

```mermaid
flowchart TD
    subgraph Users ["User Layer"]
        Staff[ Staff / Admin ]
        Customer[ Customer Portal ]
        Reseller[ Reseller / Partner ]
    end

    subgraph Web ["Web Layer — public/index.php"]
        Router[ Router ]
        Middleware[ Auth + Permission Guards ]
        Controller[ Controllers ]
        Service[ Business Services ]
    end

    subgraph Data ["Data Layer — MySQL / MariaDB"]
        DB[ ( Core · CRM · Network · Billing · Accounting · Operations ) ]
    end

    subgraph Network ["Network Integration Layer"]
        Direct[ Direct PHP-to-MikroTik API-SSL ]
        Agent[ BOL Network Agent (LAN) ]
        RouterOS[ Multiple MikroTik Routers v6/v7 ]
    end

    Staff --> Web
    Customer --> Web
    Reseller --> Web
    Web --> Middleware
    Middleware --> Controller
    Controller --> Service
    Service --> Data
    Direct -.-> RouterOS
    Agent -.-> RouterOS
    Service -.-> Direct
    Service -.-> Agent
```

### Key Architectural Notes

- **No Laravel, no Composer runtime dependency.** Plain PHP 8.2+ with vendored Dompdf and PHPMailer.
- **cPanel compatible.** Document root is `public/`; `app/`, `config/`, `storage/`, `database/`, `bin/`, `agent/`, and `docs/` are blocked by `.htaccess`.
- **Direct API connectivity** depends on the hosting provider allowing outbound TCP 8729 (API-SSL) to the router, and on the router's firewall permitting the server's IP.
- **Agent-based connectivity** requires outbound HTTPS from the agent machine to the server; nothing on the internet connects to the routers.

---

## Technology Stack

| Layer | Technology | Role |
|---|---|---|
| Language | PHP 8.2+ | Application runtime, no framework |
| Database | MySQL 8.0.16+ / MariaDB 10.4+ | Relational data store, InnoDB, utf8mb4 |
| Frontend | Bootstrap 5 | Responsive UI components |
| JavaScript | Vanilla JS | Interactive behavior, AJAX |
| Icons | Bootstrap Icons | UI iconography |
| PDF | Dompdf (vendored) | Invoice, receipt, statement, report PDFs |
| Email | PHPMailer (vendored) | SMTP / PHP mail() delivery |
| Network API | RouterOS API / API-SSL | MikroTik v6 / v7 management |
| Cryptography | OpenSSL | AES-256-GCM credential encryption, bcrypt |
| Hosting | cPanel shared / VPS / XAMPP | Deployment targets |
| Localization | en / bn | English + Bengali (BN falls back to EN) |
| Currency | BDT | Bangladeshi Taka (৳) |
| Timezone | Asia/Dhaka | +06:00 |

---

## Module Overview

Application modules organized by category. Documentation links point to the `docs/` directory.

### Core Management

| Module | Purpose | Status |
|---|---|---|
| Dashboard | KPI widgets, charts, router health, renewals, activity | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Customers | CRM, profiles, connections, history | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Packages | Bandwidth profiles, pricing, auth type, shared users | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Routers | Multi-router MikroTik management, health, profiles | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Users / RBAC | Staff accounts, roles, permissions | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Areas | Service areas, districts, customer counts | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |

### Billing & Finance

| Module | Purpose | Status |
|---|---|---|
| Invoices | Generation, PDF, void, statement | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Payments | Collection, methods, receipts, reversal | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Billing Engine | Three cycles, pro-rating, dunning, auto-suspend | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Adjustments | Credit / debit notes | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Refunds | Request → approve → pay workflow | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Accounting | Chart of accounts, journal, trial balance | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Reseller Wallet | Partner wallet, commission, statement | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |

### Network Management

| Module | Purpose | Status |
|---|---|---|
| Direct API | PHP-to-MikroTik API-SSL engine | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| PPPoE | Subscriber provisioning, sessions | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Hotspot | Hotspot user/profile management | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Network Agent | LAN agent, outbound HTTPS, job queue | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Sessions | Live sessions, disconnect, history | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Topology | Network topology visualization | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Usage | Per-connection quota, walled garden | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |

### Business Operations

| Module | Purpose | Status |
|---|---|---|
| Tickets | Staff + portal support tickets | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Inventory | Items, stock movements, low-stock alerts | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Employees | Staff, attendance, tasks | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Reports | Revenue, collections, outstanding, aging, packages | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Import/Export | Bulk CSV customer & payment import/export | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Integrations | SMS, WhatsApp, email, notification queue | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| AI Assistant | Revenue forecast, churn, anomalies (EN + BN) | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |

### Customer & Reseller Portals

| Module | Purpose | Status |
|---|---|---|
| Customer Portal | Login, registration, invoices, payments, tickets | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Captive Portal | Walled garden for suspended / quota-exceeded | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Reseller Wallet | My-wallet view for linked reseller users | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |

### System Administration

| Module | Purpose | Status |
|---|---|---|
| Settings | Company, billing, system check, migrations | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Backups | Create, download, prune SQL.gz backups | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Audit | Hash-chain audit log, verification | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |
| Notifications | Queue, delivery logs, templates | <span style="background:#0d9488;color:#fff;padding:2px 8px;border-radius:8px;font-size:11px;font-weight:700;">Done</span> |

---

## Project Structure

```
bol-isp-manager/
├── public/                  # Document root — index.php, assets/
│   ├── index.php            # Front controller
│   └── assets/
│       ├── css/app.css      # BOL design system (brand colors)
│       ├── js/app.js        # Theme selector, AJAX handlers
│       ├── img/ispman.png    # BOL brand logo
│       └── vendor/          # Bootstrap, Bootstrap Icons
├── app/                     # Application code
│   ├── Core/                # Framework kernel: Router, Database, View, Auth, Csrf, Session, Lang, Config, Request, Validator, Crypto
│   ├── Controllers/         # HTTP controllers (admin + Portal/)
│   │   └── Portal/          # Customer portal controllers
│   ├── Models/              # Domain models: Customer, Package, RouterNode
│   ├── Services/            # Business services (billing, ledger, network, usage, AI, integrations…)
│   ├── Network/             # MikroTik API transports (API-SSL, v6/v7 adapters, PPPoE, Hotspot)
│   ├── Middleware/          # Auth + permission guards
│   ├── Validators/          # Form validation rules
│   ├── Support/             # Money (integer paisa), Paginator, helpers
│   └── Views/               # PHP templates + reusable components
│       ├── components/      # breadcrumb, stat-card, alerts, notification-center, pagination
│       ├── layouts/         # main, direct, portal, blank
│       ├── direct/          # Direct API views (routers, PPPoE, Hotspot, Jobs, Reconcile, Diagnostic)
│       └── portal/          # Customer portal views
├── config/
│   ├── app.php              # Static config: version, timezone, currency, locales
│   └── env.php              # Generated by installer (0600) — DB credentials, encryption key — never committed
├── database/
│   ├── migrations/          # 001–017 numbered SQL migrations
│   └── schema.sql           # Consolidated schema reference
├── docs/                    # Architecture, deployment, billing, network, testing, backup, upgrading
├── agent/                   # BOL Network Agent (PHP CLI, LAN-based)
├── bin/                     # CLI tools: migrate, backup, restore, billing, network, notify, system_check, verify_backup
├── lang/                    # en.php, bn.php
├── lib/                     # Vendored: Dompdf, PHPMailer
├── storage/                 # Backups, logs, cache, sessions (writable)
├── tests/                   # static_check, agent_unit, run, agent_e2e
└── cron/                    # Cron job definitions
```

### Important Folders

| Folder | Purpose | Notes |
|---|---|---|
| `public/` | Document root | Only folder exposed to the web |
| `config/env.php` | Installer-generated | Holds DB credentials + encryption key. Back it up separately — losing it makes stored secrets undecryptable. |
| `database/migrations/` | Schema migrations | Numbered 001–017, applied via `php bin/migrate.php` |
| `agent/` | Network Agent | Optional LAN-based agent for router management |
| `storage/` | Runtime writable | Backups, logs, cache, sessions |
| `lib/` | Vendored libraries | Dompdf, PHPMailer — no Composer required |
| `bin/` | CLI utilities | Maintenance, billing, backup, network, testing |

---

## Installation Guide

### Server Requirements

- **PHP 8.2+** with extensions: `pdo_mysql`, `openssl`, `mbstring`, `json`, `ctype`, `zlib`, `dom`
- **Recommended:** `gd` (PDF images), `intl` (number formatting), `zip`
- **MySQL ≥ 8.0.16** or **MariaDB ≥ 10.4** (with `TRIGGER` privilege for optional append-only protection)
- **Apache `mod_rewrite`** (or equivalent routing to `public/index.php`)
- **HTTPS** required for the customer portal and before registering a Network Agent

### cPanel Shared Hosting — Overview

1. Upload the project contents to your account (e.g. `/home/USER/bol/`). Do **not** upload a local `config/env.php`.
2. Set the document root to `bol/public`. If cPanel does not allow this, place the project in `public_html` — the root `.htaccess` routes requests to `/public` and blocks `app`, `config`, `storage`, `database`, `bin`, `agent`, and `docs`.
3. Create a MySQL database and user with **ALL PRIVILEGES** (includes `TRIGGER`).
4. Select PHP 8.2+ and enable the required extensions.
5. Make `config/` and `storage/` (and subfolders) writable (`755`/`775`).
6. Open `https://your-domain/`. The installer creates `config/env.php`, applies migrations, and seeds reference data.
7. Sign in, then open **Settings → System check** and clear every red item.
8. Install the cron jobs below.

### Cron Jobs

```cron
* * * * *   /usr/local/bin/php /home/USER/bol/bin/network.php
*/5 * * * * /usr/local/bin/php /home/USER/bol/bin/notify.php --limit=25
0 0 * * *   /usr/local/bin/php /home/USER/bol/bin/backup.php
30 0 * * *  /usr/local/bin/php /home/USER/bol/bin/billing.php
```

- `network.php` — leases network jobs (only when safety gates permit)
- `notify.php` — drains SMS/email/WhatsApp queue
- `backup.php` — creates logical SQL.gz dump, prunes to 14 backups
- `billing.php` — daily billing run (use `--dry-run` when testing)

### VPS / XAMPP

Copy the project, create an empty database, set the document root to `public/`, and browse to the site. On XAMPP, enable `openssl`, `mbstring`, and `pdo_mysql` in `php.ini`.

For step-by-step deployment instructions, see [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

> **Important:** Never commit `config/env.php`. It contains your encryption key and database credentials. Back it up separately — without it, stored router passwords and integration secrets cannot be decrypted.

---

## MikroTik Integration

BOL ISP Manager supports **two network integration paths**. Both are implemented and production-ready.

### Path 1 — Direct PHP-to-MikroTik API-SSL

The application connects directly to each MikroTik router over API-SSL (TCP 8729). No separate agent process is required.

- RouterOS v6 and v7 compatibility
- Multiple routers, each with independent API-SSL credentials
- PPPoE and Hotspot user/provisioning
- Bandwidth profiles (rate-limit, burst)
- Active session monitoring
- Router health (CPU, RAM, temperature, uptime)
- Two-way reconciliation (application vs. router state)
- Per-router certificate fingerprint pinning

### Path 2 — BOL Network Agent (LAN-based)

A PHP agent running inside your LAN polls the server over HTTPS and executes RouterOS API commands locally.

- Outbound HTTPS only — nothing on the internet connects to your routers
- Router credentials stay in `agent.json` on the agent machine
- Token-authenticated, stateless API with IP/CIDR allow-list
- Job queue with lease visibility timeout, retry with back-off, dead-letter
- Desired-state automation: provision, update_rate, suspend, reactivate, remove

### Security Note

Direct API connectivity requires:
- A dedicated API account on each MikroTik router (restricted policies, no full admin)
- Firewall allowlisting on the router for the server's IP
- TLS certificate validation or SHA-256 fingerprint pinning for self-signed certificates
- Outbound TCP 8729 access from the hosting server (subject to your provider's egress policy)

For detailed setup, see [`docs/NETWORK.md`](docs/NETWORK.md) and [`agent/README.md`](agent/README.md).

---

## Documentation Center

| Document | Description | Link |
|---|---|---|
| Architecture | Application architecture, database schema, billing modes, posting rules | [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) |
| Deployment | cPanel / VPS / XAMPP installation, cron, network agent, integrations | [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) |
| Billing Guide | Billing cycles, payments, adjustments, refunds, accounting, PDFs | [`docs/BILLING.md`](docs/BILLING.md) |
| Network Guide | Network Agent setup, RouterOS preparation, job queue, monitoring | [`docs/NETWORK.md`](docs/NETWORK.md) |
| AI Intelligence | AI-assisted ISP management: multi-provider, forecasting, churn, anomalies, reports, predictive maintenance, health scores, automation, exports, security | [`docs/AI.md`](docs/AI.md) |
| Testing | Test suites, smoke matrix, financial suite, E2E network tests | [`docs/TESTING.md`](docs/TESTING.md) |
| Backup & Recovery | Backup creation, verification, restore drill | [`docs/BACKUP_RECOVERY.md`](docs/BACKUP_RECOVERY.md) |
| Upgrading | Upgrade notes and migration guidance | [`docs/UPGRADING.md`](docs/UPGRADING.md) |
| Project Status | Phase completion status, testing status, security checklist | [`PROJECT_STATUS.md`](PROJECT_STATUS.md) |
| Project Brochure | One-page marketing overview — features, AI intelligence, tech stack, roadmap | [`docs/BROCHURE.html`](docs/BROCHURE.html) |

---

## Roadmap

All core delivery phases are complete. The following areas are candidates for future investment:

| Area | Possible Future Features | Status |
|---|---|---|
| Analytics | Advanced ISP analytics, predictive network analytics | Planned |
| AI | AI-assisted ISP management, natural-language operations | **Done (Phases 1-5 complete)** |
| Customer Portal | Enhanced self-service features, mobile-responsive improvements | Done (foundation) |
| Payments | Advanced payment gateway integrations | Done (foundation) |
| Mobile | Native mobile application | Planned |
| Monitoring | Advanced network monitoring, SNMP, bandwidth graphs | Planned |

Completed phases are tracked in [`PROJECT_STATUS.md`](PROJECT_STATUS.md) with per-module checklists.

---

## Security

### Implemented Controls

| Control | Description |
|---|---|
| Password hashing | `password_hash()` / `password_verify()` with bcrypt |
| Role-based access | Fine-grained permissions on every route and controller |
| Secure queries | PDO prepared statements throughout; no raw SQL interpolation |
| CSRF protection | Tokens on all POST routes (except the three agent API routes, enforced by `tests/static_check.php`) |
| XSS escaping | `e()` helper escapes all output |
| Credential encryption | AES-256-GCM for stored router passwords and integration secrets |
| Audit logging | Hash-chain integrity audit log for all state changes |
| Immutable finance | Optional DB triggers make ledger lines, payments, invoices append-only |
| Session security | Secure session handling, separate admin and portal sessions |
| Backup protection | Backup folder denied by `.htaccess` |

### AI-Specific Security Controls

| Control | Description |
|---|---|
| Provider abstraction | Provider-independent adapter pattern; no hardcoded API keys |
| Encrypted API keys | AES-256-GCM at rest; never displayed after saving |
| Prompt injection protection | 16-pattern detection with audit logging |
| Rate limiting | Per-user/provider quotas (requests, tokens, USD cost) |
| Read-only by default | AI diagnostics never execute destructive actions |
| Sensitive data redaction | API keys, JWTs, tokens redacted before logging |
| Usage audit trail | Immutable `ai_audit_logs` for all AI operations |

### Recommended Controls (Deployer Responsibility)

- Enforce **HTTPS** before registering a Network Agent or accessing the customer portal
- Restrict router API accounts to minimal required policies (no `password`, `web`, `sniff`, `sensitive`, etc.)
- Allowlist the server IP in each MikroTik firewall
- Back up `config/env.php` separately — it holds the encryption key
- Store backup copies off-server
- Rotate integration secrets periodically

For a complete checklist, see [`PROJECT_STATUS.md`](PROJECT_STATUS.md#security-checklist).

> **Responsible Disclosure:** If you discover a security issue, please contact support@baizid.online directly rather than opening a public issue.

---

## Development & Contribution

### Local Development (XAMPP)

1. Copy the project to `C:\xampp\htdocs\bol`
2. Start Apache + MySQL
3. Create an empty database `bol` in phpMyAdmin
4. Open `http://localhost/bol/` and complete the installer
5. Enable `openssl`, `mbstring`, `pdo_mysql` in `php.ini`

### Coding Standards

- PHP 8.2+, `declare(strict_types=1)` on all files
- PSR-12-inspired formatting
- All input via `Request::query()` / `Request::post()` — never `$_GET` / `$_POST` directly
- All output escaped via `e()` helper
- All monetary math in integer paisa via `Money` class — never floats

### Database Migrations

- Numbered SQL files under `database/migrations/` (001–018)
- Apply: `php bin/migrate.php`
- Apply + reseed: `php bin/migrate.php --seed`
- Migration numbers must be contiguous with no duplicates (enforced by `tests/static_check.php`)

Key migration highlights:
- 001–012: Core schema (customers, billing, network, finance, inventory, tickets, employees, agents, integrations)
- 013: Agent protocol tables
- 014: Hotspot & PPPoE logging
- 015: Router health & job queue
- 016: Network topology & agent auth
- 017: Direct API router health/sessions/jobs
- 018: **AI Intelligence** — providers, settings, usage logs, insights, alerts, predictions, automation rules, approvals, audit logs, usage quotas

### Testing

```bash
php -l <file>                    # Lint a single PHP file
php tests/static_check.php       # DB-free route, view, permission, CSRF, encoding checks (11 checks)
php tests/agent_unit.php         # Agent protocol / Hotspot unit tests (42 assertions)
php tests/run.php H DB U P       # Financial suite (67+ assertions, destructive to *_test DB)
php tests/agent_e2e.php H DB U P # E2E network test with simulated router
php bin/system_check.php         # CLI preflight (requirements + optional --runtime / --strict)
```

### Contribution Guidelines

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/your-feature`
3. Commit your changes: `git commit -m "feat: ..."`
4. Push: `git push origin feature/your-feature`
5. Open a Pull Request

Please run `php tests/static_check.php` and `php tests/agent_unit.php` before submitting. Report bugs and feature requests via GitHub Issues.

---

## License & Copyright

Copyright © Baizid Online. All rights reserved.

No repository-level `LICENSE` file exists in this project. Vendored libraries (`lib/dompdf`, `lib/PHPMailer`) carry their own licenses (see `lib/`). Licensing terms for BOL ISP Manager itself are subject to confirmation by the project owner. Do not assume an open-source license.

---

<div align="center" style="color:#64748b;font-size:13px;padding:24px 0;border-top:1px solid #e4e9f0;margin-top:32px;">

**Baizid Online** &nbsp;·&nbsp; **BOL ISP Manager**<br>
Connecting You to a Better Tomorrow.<br>
<br>
[Overview](#overview) &nbsp;|&nbsp;
[Features](#feature-showcase) &nbsp;|&nbsp;
[Architecture](#system-architecture) &nbsp;|&nbsp;
[Installation](#installation-guide) &nbsp;|&nbsp;
[Documentation](#documentation-center) &nbsp;|&nbsp;
[Security](#security)<br>
<br>
ISP Billing & Network Management Platform &nbsp;·&nbsp; BDT (৳) &nbsp;·&nbsp; Asia/Dhaka &nbsp;·&nbsp; PHP 8.2+

</div>
