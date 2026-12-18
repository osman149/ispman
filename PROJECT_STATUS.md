# BOL ISP Manager — Project Status

**Company:** Baizid Online (BOL)  
**Website:** https://www.baizid.online  
**Current Phase:** Phase 9 complete (Usage Accounting & Walled Garden) — all phases 1–9 delivered  
**Last Updated:** 2026-12-18  
**Version:** 1.9.0-phase9 (`config/app.php`)

---

## ✅ COMPLETED MODULES (Production Ready)

### Phase 1 — Foundation
- [x] Custom PHP 8.2+ lightweight framework (cPanel-compatible)
- [x] Database schema (48 tables, utf8mb4, InnoDB, FK constraints)
- [x] Migration system (001–010, version-controlled)
- [x] RBAC (Role-Based Access Control)
- [x] Audit logging with hash-chain integrity
- [x] CSRF, XSS, SQL injection protection
- [x] Multi-language (English + Bengali)
- [x] Installer wizard
- [x] Backup/restore utilities
- [x] CLI tools (migrate, backup, restore, billing, network, purge-demo)

### Phase 2 — Billing & Accounting
- [x] 3 billing modes (Calendar, Fixed Monthly, Anniversary)
- [x] Automatic invoice generation with pro-rating
- [x] Payment collection (Cash, bKash, Nagad, Rocket, Bank, Card)
- [x] Duplicate payment protection (idempotency keys, gateway_txn_id unique)
- [x] Customer advance/wallet system
- [x] Credit/debit notes with maker-checker approval
- [x] Refunds with approval workflow
- [x] Dunning (auto-suspension for non-payment)
- [x] Double-entry ledger (Chart of Accounts, Journal, Trial Balance)
- [x] PDF invoices & receipts (Dompdf v3.1.6 bundled)
- [x] Reconciliation service
- [x] Immutable financial records (append-only triggers)
- [x] Financial integrity checks

### Phase 3 — Network Automation
- [x] BOL Network Agent (PHP CLI, systemd + Windows service)
- [x] RouterOS API v6/v7 client (plain + TLS api-ssl)
- [x] TLS certificate fingerprint pinning
- [x] Legacy + modern RouterOS login
- [x] Job queue (lease with visibility timeout, retry with back-off, dead-letter)
- [x] Desired-state automation (provision, suspend, reactivate, update_rate, remove)
- [x] PPPoE + Hotspot support
- [x] Safety gates (global switch + per-router switch + connection test + active agent)
- [x] Session monitoring (live sessions, disconnect, history)
- [x] Router health monitoring (CPU, RAM, temperature, uptime)
- [x] Profile sync automation
- [x] Agent API (token auth, stateless, HTTPS, IP/CIDR allow-list, brute-force throttle)

### Phase 2b — Premium Dashboard (UI Upgrade)
- [x] 12 KPI widgets (customers, revenue, outstanding, overdue, net profit, sessions, tickets, renewals)
- [x] Interactive charts: new customers (bar), monthly revenue (line), subscribers by package (doughnut)
- [x] Router health status cards (online/offline/degraded)
- [x] Upcoming renewals card with overdue alert
- [x] Dark mode support with localStorage persistence + system preference detection
- [x] Recent activity feed

### Phase 3b — Customer Self-Service Portal (NEW)
- [x] Customer login/authentication (phone or email + portal_password_hash)
- [x] Customer registration with package selection
- [x] Customer dashboard (connection info, invoices, payments, tickets, quick actions)
- [x] Customer profile management
- [x] Support ticket creation (portal-submitted tickets)
- [x] Support ticket listing/viewing
- [x] Document upload listing
- [x] Portal-specific layout (portal.css, portal layout)
- [x] CSRF-protected portal forms
- [x] Portal language keys (English + Bengali fallback)

### Phase 4a — Support Ticket System (Staff Side) ✅ DONE
- [x] TicketController (index, show, create, store, reply, assign, status)
- [x] Ticket listing with filtering (status, priority, assignee, search, pagination)
- [x] Ticket detail view with conversation thread
- [x] Ticket creation with customer selection
- [x] Staff replies (public + internal notes)
- [x] Ticket assignment & status changes
- [x] Email notifications on new tickets
- [x] Pagination via standard Paginator partial
- [x] Routes: /tickets, /tickets/create, /tickets/{id}, /tickets/{id}/reply, /tickets/{id}/assign, /tickets/{id}/status
- [x] Permissions: tickets.view, tickets.manage
- [x] Navigation added to main layout
- [x] Language keys added (English)

### Phase 4b — Inventory Management ✅ DONE
- [x] InventoryController (index, create, store, edit, update, stock, stockStore, lowStock)
- [x] Inventory listing with filtering (search, category, pagination)
- [x] Item create/edit with SKU, name, category, unit, cost, reorder level
- [x] Stock movement tracking (purchase, issue to customer/technician, return, adjustment)
- [x] Low stock alert report
- [x] Stock movement history per item
- [x] Routes: /inventory, /inventory/create, /inventory/{id}/edit, /inventory/{id}/stock, /inventory/low-stock
- [x] Permissions: inventory.view, inventory.manage
- [x] Navigation added to main layout
- [x] Language keys added (English)

---

## ✅ COMPLETED MODULES (continued)

### Phase 4c — Employee & Operations ✅ DONE
- [x] Employee management (CRUD, active/inactive toggle, audit logging)
- [x] Employee attendance tracking (check-in/check-out, status, per-employee history)
- [x] Task assignment system (create, assign, status updates, comments/history)
- [x] EmployeeController (index, create, store, edit, update, toggle, attendance, attendanceStore, tasks, taskCreate, taskStore, taskShow, taskUpdate)
- [x] Employee listing with search/active filter and pagination
- [x] Attendance list per employee with mark attendance modal
- [x] Task list with filtering (status, search, pagination)
- [x] Task detail view with comments/history and status update form
- [x] Routes: /employees, /employees/create, /employees/{id}/edit, /employees/{id}/toggle, /employees/{id}/attendance, /employees/tasks, /employees/tasks/create, /employees/tasks/{id}
- [x] Permissions: employees.view, employees.manage
- [x] Navigation added to main layout
- [x] Language keys added (English)
- [x] Seeder updated with employee permissions for support & technician roles

### Phase 4d — Advanced Reporting Center ✅ DONE
- [x] ReportController (index, revenue, collections, outstanding, packages, aging)
- [x] Revenue report: daily revenue, collected, outstanding by date range
- [x] Collections report: payments collected by date range
- [x] Outstanding/overdue report: unpaid invoices with days overdue
- [x] Package performance report: subscribers + outstanding per package
- [x] Customer aging report: per-customer outstanding + overdue
- [x] CSV export for all reports
- [x] PDF export for all reports (Dompdf)
- [x] Date range / as-of date filters
- [x] Reporting Center dashboard with report cards
- [x] Routes: /reports, /reports/revenue, /reports/collections, /reports/outstanding, /reports/packages, /reports/aging
- [x] Permissions: reports.view, reports.export
- [x] Navigation added to main layout
- [x] Language keys added (English)
- [x] PDF views: pdf_revenue, pdf_collections, pdf_outstanding, pdf_aging

### Phase 4e — Bulk Import/Export ✅ DONE
- [x] Customer import via CSV (ImportExportController::customerImportForm/Store)
- [x] Payment import via CSV (ImportExportController::paymentImportForm/Store)
- [x] Customer & payment export to CSV with formula-injection guard
- [x] Import/Export center UI + routes (/importexport...) + nav entry
- [x] Permissions: importexport.import, importexport.export (Seeder)

### Phase 5 — AI Intelligence ✅ DONE
- [x] AI Management Assistant (`AiController::assistant/assistantAsk/assistantDelete`, conversation + message history per user, AJAX chat)
- [x] Natural language queries (English + Bangla) with intent routing: revenue/collections, receivables, customers, tickets, routers, packages, low stock, business summary
- [x] Revenue forecasting (least-squares linear trend over 12 months of completed payments, 3-month projection + confidence)
- [x] Churn prediction (rule-based risk scoring: account status, overdue invoices/days, payment recency)
- [x] Network anomaly detection (router offline/degraded, CPU/temperature/memory pressure, repeated job failures, provisioning backlog)
- [x] Automated report generation (executive summary + KPI/forecast/churn/anomaly sections; HTML view + PDF via Dompdf)
- [x] Configurable AI providers (OpenAI, Claude, Gemini), encrypted API key storage, base URL override, temperature/max tokens, connection test
- [x] AI Intelligence dashboard, Forecast, Churn, Anomalies, Reports and AI Settings views (`app/Views/ai/`)
- [x] `AiService` engine works without an API key (local deterministic intelligence) and optionally augments free-form questions via provider
- [x] Migration `database/migrations/012_ai_intelligence.sql` (`ai_conversations`, `ai_messages`, `ai.*` settings)
- [x] Routes: `/ai`, `/ai/assistant`, `/ai/assistant/{id}/delete`, `/ai/forecast`, `/ai/churn`, `/ai/anomalies`, `/ai/reports`, `/ai/reports/pdf`, `/ai/settings`, `/ai/test`
- [x] Permissions: `ai.view`, `ai.manage` (admin/super_admin; `ai.view` for accountant); nav group "Intelligence"
- [x] Language keys added (English); `View::render` now propagates `$scripts`/`$charts` from views to the layout so chart and chat scripts load
- [x] Audit logging for assistant questions, conversation deletion and AI settings changes (API keys never logged)

### Phase 6 — Integration & Polish ✅ DONE
- [x] `IntegrationService` with generic HTTP SMS gateway + BulkSMSBD/Infobip presets
- [x] WhatsApp Meta Cloud API + generic JSON gateway, default country code 880
- [x] Email via vendored PHPMailer v6.12.0 (SMTP or PHP `mail()`)
- [x] Encrypted provider secrets via `SettingsService::set(..., true)`; secrets never rendered back
- [x] Notification queue/worker (`bin/notify.php --limit=25`), delivery logs and Test buttons
- [x] Email + WhatsApp message templates (English + Bengali) and event-driven queue flags
- [x] Network topology visualization (`/network/topology`), read-only from live routers/connections
- [x] Migration `013_phase6_integrations.sql`, `integrations.manage` permission, nav entries, `IntegrationController`
- [x] Routes: `/integrations` (GET/POST save), `/integrations/test`, `/integrations/process` (queue), `/network/topology`

### Phase 7 — Testing & Production ✅ DONE
- [x] `tests/static_check.php` — route imports/actions, duplicate routes, view references, permission keys, CSRF allow-list, controller `Request` abstraction, migration numbering, mojibake + BOM checks (11 checks, DB-free)
- [x] `bin/system_check.php` — CLI preflight over `ConfigValidator::requirements()` + optional `--runtime`/`--strict`
- [x] `bin/verify_backup.php` — non-destructive `.sql.gz` integrity/structure verification with SHA-256
- [x] Fixed missing controller imports in `app/routes.php` (tickets, inventory, integrations, topology)
- [x] Fixed private `json()` overrides in `TicketController`/`InventoryController` (now use `Controller::json()`)
- [x] Controllers now read input via `Request::query()/queryAll()/post()` instead of `$_GET`/`$_POST`
- [x] Repaired mojibake Bengali templates in `013_phase6_integrations.sql`; added idempotent repair migration `014_fix_bengali_templates.sql`
- [x] Removed UTF-8 BOMs from first-party PHP/SQL; static check prevents regressions
- [x] Production docs: `docs/DEPLOYMENT.md`, `docs/TESTING.md`, `docs/UPGRADING.md`, `docs/BACKUP_RECOVERY.md`; status/README/TODO/ARCHITECTURE refreshed

### Phase 8 — Reseller/Partner Management ✅ DONE
- [x] `ResellerService` — partner CRUD, wallet balance cache, credit/debit movements, top-up/correction/commission with double-entry ledger, `NumberSequence` reseller codes (`RSL-0001`…)
- [x] `ResellerController` — index/show/create/store/edit/update/toggle/wallet/topup/commission/adjust/statement/myWallet; read-only `/my-wallet` for linked reseller users
- [x] Views: `app/Views/resellers/` (index, form, show, wallet, statement, my_wallet, `_movements` partial)
- [x] Routes: `/resellers`, `/resellers/create`, `/resellers/{id}`, `/resellers/{id}/edit`, `/resellers/{id}/toggle`, `/resellers/{id}/wallet`, `/resellers/{id}/wallet/{topup,commission,adjust}`, `/resellers/{id}/statement`, `/my-wallet`
- [x] `reseller_wallet` added to `PaymentService::METHODS`; debits reseller wallet inside the atomic payment transaction with ledger + `reseller_wallet_transactions`
- [x] Permissions `resellers.view`/`resellers.manage` added to Seeder (accountant + reseller roles); nav entry under Administration
- [x] Language keys added (English); Bengali falls back to English

### Phase 9 — Usage Accounting & Walled Garden ✅ DONE
- [x] `usage_accounts` + `usage_alerts` tables (migration `015_usage_accounting.sql`)
- [x] `UsageService` — per-connection cycle usage, quota enforcement, walled-garden auto-suspend, threshold alerts, usage reports
- [x] `UsageController` — index/show/reconcile/report; scope-aware (`Scope::customers`)
- [x] Routes: `/usage`, `/usage/{id}`, `/usage/{id}/reconcile`, `/usage/report`; `usage.view`/`usage.manage` permissions
- [x] Wired into `RouterHealthService::ingest()` so quotas reconcile on every agent session sync
- [x] Views: `app/Views/usage/` (index, show, report); nav entry under Network
- [x] Captive portal / walled garden: `app/Controllers/Portal/CaptiveController.php`, `app/Views/portal/captive.php`, route `/portal/captive`; suspended/quota-exceeded customers redirected from portal login + dashboard guard
- [x] `suspension_reason` ENUM extended to `quota_exceeded` (migration `016_quota_exceeded_reason.sql`)
- [x] Language keys added (English); Bengali falls back to English

---

## 📊 TESTING STATUS

| Check / Suite | Assertions | Local result |
|---|---|---|
| PHP lint (app, agent, bin, config, database, lang, public, tests) | all files | ✅ PASS — 0 failures |
| `tests/static_check.php` | 11 checks | ✅ PASS |
| `tests/agent_unit.php` | 42 | ✅ PASS |
| `bin/system_check.php` (requirements) | 18 checks | ✅ PASS (1 recommended `intl` warning) |
| `bin/verify_backup.php` (synthetic good/corrupt files) | 8 + 6 | ✅ PASS |
| Financial (`tests/run.php`) | 67+ | ⏳ NOT RUN locally — needs throwaway `*_test` MySQL DB |
| Network E2E (`tests/agent_e2e.php`) | 69 + 42 | ⏳ NOT RUN locally — needs throwaway DB + web server |
| Runtime health (`--runtime`) | — | ⏳ NOT RUN locally — needs `config/env.php` + DB |
| 1000+ subscriber performance / UI HTTP / role smoke | Manual | ⏳ On-site verification required |

### Environment-dependent verification still required
No MySQL server and no `config/env.php` exist in this workspace. On the target host, run the DB suites, the backup restore drill, a real MikroTik lab test, live SMS/WhatsApp/SMTP provider tests, the role smoke matrix and the performance baseline (see `docs/TESTING.md`). Record results here before go-live sign-off.

---

## 🔐 SECURITY CHECKLIST

- [x] PDO prepared statements
- [x] Password hashing (password_hash)
- [x] CSRF tokens on all POST routes
- [x] XSS escaping via e() helper
- [x] Rate limiting (login + agent API)
- [x] Secure session handling
- [x] RBAC authorization
- [x] Immutable audit trail
- [x] Encrypted credentials (Crypto service)
- [x] HTTPS enforcement (agent)
- [x] Backup folder protection (.htaccess)
- [x] Config files outside public root
- [x] Portal CSRF protection
- [x] Portal session isolation (separate from admin session)
- [x] Ticket CSRF protection
- [x] Inventory CSRF protection

---
