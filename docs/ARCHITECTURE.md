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

## Database (48 tables, unchanged in Phase 3 apart from two new columns, utf8mb4, InnoDB)
Core (`roles, permissions, role_permissions, users, login_attempts, settings, audit_logs, number_sequences, notifications, resellers`) ·
CRM (`areas, packages, customers, customer_documents, connections, installations`) ·
Network (`agents, routers, router_health_logs, network_jobs, active_sessions, session_history, hotspot_vouchers`) ·
Billing (`billing_runs, invoices, invoice_items, payments, payment_allocations, adjustments, refunds, customer_wallets, wallet_transactions, reseller_wallet_transactions`) ·
Accounting (`accounts, fiscal_periods, journal_entries, journal_lines, vendors, expenses`) ·
Phase 2 adds `advance_applications`. Operations (`tickets, ticket_replies, suppliers, inventory_items, stock_movements, notification_templates, notification_queue, backup_logs`).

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

## Roadmap
* **Phase 2 — DONE** Billing engine, invoices (Dompdf PDF), payment collection + allocation, advance, credit/debit notes, refunds, ledger posting, receipts, dunning, reconciliation, trial balance/journal views.
* **Phase 3 — DONE** BOL Network Agent, agent API + job queue, provisioning/suspension automation, session and router-health monitoring (see docs/NETWORK.md).
* **Phase 4** Resellers + wallets, customer portal, tickets, installations.
* **Phase 5** Inventory, expenses/accounting screens, trial balance, P&L, balance sheet.
* **Phase 6** SMS/e-mail (PHPMailer) queues, reports, XLSX/PDF exports, dashboards v2.
