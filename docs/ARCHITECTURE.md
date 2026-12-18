# Architecture

```
public/            web root (index.php, assets)       app/Core/         framework kernel
app/Controllers/   thin HTTP handlers                 app/Models/       SQL + invariants per aggregate
app/Services/      cross-cutting logic (ledger, audit, backup, migrator…)
app/Validators/    rule sets per form                 app/Middleware/   auth + permission guards
app/Views/         PHP templates (escaped by e())      app/Support/      Money, Paginator, helpers
config/            app.php (static) + env.php (generated, private)
database/          migrations/*.sql (source of truth) + schema.sql (consolidated reference)
lang/              en.php, bn.php (bn falls back to en)   bin/ CLI tools   storage/ logs, backups, sessions
```
Request flow: `public/index.php → App::run → Router (CSRF → middleware → controller) → Model/Service → View`.

## Database (utf8mb4, InnoDB; migrations 001–014)
Core (`roles, permissions, role_permissions, users, login_attempts, settings, audit_logs, number_sequences, notifications, resellers`) ·
CRM (`areas, packages, customers, customer_documents, connections, installations`) ·
Network (`agents, routers, router_health_logs, network_jobs, active_sessions, session_history, hotspot_vouchers`) ·
Billing (`billing_runs, invoices, invoice_items, payments, payment_allocations, adjustments, refunds, customer_wallets, wallet_transactions, reseller_wallet_transactions, advance_applications`) ·
Accounting (`accounts, fiscal_periods, journal_entries, journal_lines, vendors, expenses`) ·
Operations (`tickets, ticket_replies, suppliers, inventory_items, stock_movements, employees, employee_attendance, employee_tasks, employee_task_updates, notification_templates, notification_queue, backup_logs`) ·
Phase 5 adds `ai_conversations, ai_messages`; Phase 6 adds `integration_logs` and notification channel fields. `014_fix_bengali_templates.sql` repairs seed data only (no schema change).

### Financial integrity rules (enforced in schema)
* Money is `DECIMAL(14,2)`; PHP computes on integer paisa (`Money`), never floats.
* `journal_entries` CHECK `total_debit = total_credit`; `journal_lines` CHECK exactly one positive side; `LedgerService` re-validates before insert.
* `journal_entries UNIQUE(source_type, source_id, source_event)` → a business event can be posted once.
* `payments.idempotency_key UNIQUE` and `UNIQUE(method, gateway_txn_id)` → duplicate-payment protection (double-click, gateway retry).
* `invoices UNIQUE(customer_id, connection_id, period_start, period_end)` → billing runs are re-runnable; `billing_runs.run_key UNIQUE` blocks concurrent duplicate runs.
* Optional triggers (`007_optional_*`) make ledger lines, allocations, wallet transactions, adjustments, invoice items and audit logs append-only; invoice/payment core fields immutable; nothing financial can be deleted. Corrections = credit/debit note or reversing entry.
* Customer advance is a liability account `2000`; `customer_wallets.advance_balance` is a cache of `wallet_transactions` (CHECK ≥ 0).

## Billing modes (implemented in Phase 2 — see docs/BILLING.md)
| Mode | Period | First invoice |
|---|---|---|
| `fixed_monthly` | same day each month (`billing_day` 1–28) | full month from activation |
| `calendar` | 1st → last day of month | pro-rated: `Money::prorate(price, days_remaining, days_in_month)` |
| `anniversary` | activation/anniversary date → same date next month (clamped to month end) | full month |
Due date = issue date + `billing.due_days`; suspension after `grace_days` if `auto_suspend`.

## Posting rules (implemented — see docs/BILLING.md for the full table)
| Event | Dr | Cr |
|---|---|---|
| Invoice issued | 1100 A/R | 4000 / 4010 revenue |
| Payment applied to invoice | 1000/1010/1020 cash-bank-wallet | 1100 A/R |
| Payment in excess (advance) | cash/bank/wallet | 2000 Customer Advance |
| Advance consumed | 2000 | 1100 |
| Credit note | 4900 | 1100 (or 2000 if invoice already paid) |
| Debit note | 1100 | 4020 |
| Refund paid | 2000 / 2200 | cash/bank |
All inside one `Database::transaction`, together with the audit entry.

## Network architecture (implemented in Phase 3 — details in docs/NETWORK.md)
cPanel never connects to MikroTik. A **BOL Network Agent** inside the LAN:
1. `POST /api/agent/poll` over HTTPS with `Authorization: Bearer bolagent_<prefix>_<secret>` (server compares SHA-256 of the secret; optional IP allow-list).
2. Server leases jobs: `status='leased'`, `lease_token`, `leased_until` (visibility timeout); expired leases return to `queued`; `attempts ≥ max_attempts` → `dead`.
3. Agent executes via RouterOS API (v6/v7), posts result `POST /api/agent/jobs/{id}/result` with the lease token (idempotent), plus periodic health and session snapshots.
4. A passed `test_connection` sets `routers.integration_tested_at`; only then can `auto_ops_enabled` be switched on (enforced by `NetworkJobService` and `NetworkSyncService`, not just the UI).
Job types are already defined: provision, update_rate, suspend, reactivate, remove, disconnect_session, sync_profiles, health_check, collect_sessions, test_connection. `NetworkJobService::enqueue` (idempotent) is implemented.

## Integration services
`App\Services`: `NotificationService` (channels + queue), `IntegrationService` (SMS/WhatsApp/email providers), `NetworkTopologyService`, `AiService`, `LedgerService`, `AuditService`, `BackupService`, `Migrator`, `ConfigValidator`, `NumberSequence`, `PdfService`. `bin/notify.php` drains `notification_queue`; `bin/network.php` leases jobs; `bin/system_check.php` and `bin/verify_backup.php` are the Phase 7 preflight tools.

## Roadmap — all delivered
* **Phase 1–2 — DONE** Framework, RBAC, audit chain, migrations, customers/packages, billing engine (Dompdf PDF), duplicate-protected payments, advance, credit/debit notes, refunds, ledger, dunning, reconciliation, accounting views.
* **Phase 2b–3 — DONE** Premium dashboard (KPIs, charts, dark mode), customer portal, BOL Network Agent, agent API + job queue, provisioning/suspension automation, session and router-health monitoring (see `docs/NETWORK.md`).
* **Phase 4a–4e — DONE** Tickets, inventory, employees, reporting center, bulk CSV import/export.
* **Phase 5 — DONE** AI assistant, forecast, churn, anomalies, automated reports, optional encrypted provider keys.
* **Phase 6 — DONE** SMS, WhatsApp, email (vendored PHPMailer), notification queue/logs, network topology.
* **Phase 7 — DONE** Static checks, CLI preflight, backup verifier, migration repair, production docs. See `docs/TESTING.md`, `docs/DEPLOYMENT.md`, `docs/UPGRADING.md`, `docs/BACKUP_RECOVERY.md`.
* **Phase 8 — DONE** Reseller/partner management: partner CRUD, partner wallet (top-up/commission/correction/statement), reseller wallet as a payment method, audit + double-entry ledger, `NumberSequence` partner codes (`RSL-0001`), `resellers.view`/`resellers.manage` permissions and nav entry.

