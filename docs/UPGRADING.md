# Upgrading an Existing Install (Phase 8)

Upgrades are additive. Existing customers, invoices, payments, ledger rows, settings, routes and tables are preserved.

## Standard upgrade

1. **Back up first.** In the app: **Settings → Backups → Create backup**, then download the `.sql.gz`. Also copy `config/env.php` and `storage/` off-server.
2. Upload the new project files. Keep the existing `config/env.php` and `storage/` untouched. Do not delete tables.
3. Apply migrations either from **Settings → System → Apply pending migrations** or:

   ```bash
   php bin/migrate.php --seed
   ```

4. Re-run the seeder to add new permissions/templates. `--seed` above does this; from the UI use the migration action which also seeds.
5. Verify:

   ```bash
   php bin/system_check.php --runtime
   php tests/static_check.php
   ```

6. Check **Admin → Users/Roles** for new permissions (`resellers.view`, `resellers.manage`) and grant them where needed.

## Version-specific notes

### Phase 7 → 8

- No new migration is required: `resellers`, `users.reseller_id`, `payments.reseller_id` and `reseller_wallet_transactions` already exist from earlier migrations.
- `config/app.php` version string is now `1.8.0-phase8`.
- New `ResellerService` and `ResellerController` manage partner CRUD and the partner wallet (top-up / commission / correction / statement).
- `reseller_wallet` added to `PaymentService::METHODS`. Collecting a customer payment by Reseller Wallet debits the reseller wallet inside the atomic payment transaction and writes `reseller_wallet_transactions` plus a ledger entry.
- New permissions `resellers.view` / `resellers.manage` are seeded; grant them via **Admin → Users/Roles**.
- New nav entry: Resellers under Administration; `/my-wallet` is available to linked reseller users.
- Language keys added (English; Bengali falls back).

### Phase 4 → 5

- Applies `012_ai_intelligence.sql` (`ai_conversations`, `ai_messages`, AI settings).
- New permissions: `ai.view`, `ai.manage`. Accountant receives `ai.view`.
- AI works without an API key; encrypted keys are optional.

### Phase 5 → 6

- Applies `013_phase6_integrations.sql`: adds `integration_logs`, extends notification channels, seeds integration settings and email/WhatsApp templates.
- New permission: `integrations.manage`.
- Add the notify cron: `*/5 * * * * /usr/local/bin/php /home/USER/bol/bin/notify.php --limit=25`.
- Configure providers in `/integrations` before enabling queue flags.

### Phase 6 → 7

- Applies `014_fix_bengali_templates.sql`, replacing the mojibake Bengali email/WhatsApp templates seeded by `013`. Safe and idempotent.
- `app/routes.php` now imports all four previously missing controllers (`TicketController`, `InventoryController`, `IntegrationController`, `NetworkTopologyController`). No data changes.
- `TicketController` and `InventoryController` no longer declare a private `json()` override; they use the base `Controller::json()`.
- Controllers now read input through `Request::query()`, `Request::queryAll()` and `Request::post()` instead of `$_GET`/`$_POST`.
- First-party PHP/SQL BOMs were removed; `tests/static_check.php` prevents regressions.
- New tools: `bin/system_check.php`, `bin/verify_backup.php`, `tests/static_check.php`.
- Version string in `config/app.php` is now `1.7.0-phase7`.

### Phase 8 → 13 (AI Provider Abstraction)

- Applies migration `018_ai_advanced.sql` (additive; no existing tables modified): creates `ai_providers`, `ai_settings`, `ai_usage_logs`, `ai_insights`, `ai_alerts`, `ai_predictions`, `ai_automation_rules`, `ai_approval_requests`, `ai_audit_logs`, `ai_usage_quotas`.
- New permissions: `ai.view`, `ai.manage`, `ai.automation`, `ai.approvals`, `ai.usage`. Grant via **Admin → Users/Roles**.
- New nav group: "Intelligence" with AI Assistant, Automation, Approvals, Usage.
- AI works without an API key (local engine); encrypted keys are optional.
- New files: `app/Services/AiProviderManager.php` (OpenRouter, Groq, Custom providers), updated `AiService.php`.

### Phase 13 → 14 (Predictive Maintenance & Health)

- No new migration (uses existing migration 018 tables).
- New routes: `/ai/predictive`, `/ai/health` with views under `app/Views/ai/`.
- New nav entries: Predictive Maintenance, Health Scores.
- New service: `app/Services/AiPredictiveMaintenance.php` (bandwidth exhaustion, recurring problems, router/business health scores).
- Bengali translations added.

### Phase 14 → 15 (Rate Limiting, Quotas & Export)

- Migration 018 updated: adds `ai_usage_quotas` table and default `ai.rate_limits` setting.
- New services: `AiRateLimiter.php`, `AiExport.php`.
- Export routes: `/ai/export/{usage,predictions,router-health,business-health,automation,approvals,anomalies,churn,forecast}`.
- CSV export always works; XLSX requires `phpoffice/phpspreadsheet` (optional, add to `composer.json`).
- Rate limiting integrated into `AiService::ask()`.
- Bengali translations for export keys.

### Phase 15 → 16 (Prompt Injection Protection & Audit Logging)

- Enhanced `isPromptInjection()` in `AiService.php` with 16 detection patterns.
- Added `auditLog()` to `AiProviderManager.php` for centralized security logging.
- Audit logging integrated into prompt injection detection (writes to `ai_audit_logs`).
- Bengali translations for security keys.
- Fixed encoding issues in `lang/bn.php`.

### Phase 16 → 17 (Documentation & Final Review)

- README.md updated: version 1.16.0-phase5, AI Intelligence module, AI security controls, migration 018.
- PROJECT_STATUS.md updated with Phases 13–17.
- Version string in `config/app.php` is now `1.16.0-phase5`.
- All 11 static checks pass; 42 agent unit tests pass; all PHP files lint clean.
- Tagged v1.16.0-phase5 and v1.16.0-phase5-readme.

## Rollback

Point the domain back to the previous release directory and restore the database backup if schema changes must be undone. Do not reuse a newer database with older code. Keep the same `config/env.php` so encrypted values remain readable.

## Upgrade verification checklist

- [ ] Backup downloaded and `bin/verify_backup.php` passes.
- [ ] `config/env.php` and `storage/` preserved.
- [ ] Pending migrations applied, including `014_fix_bengali_templates.sql`.
- [ ] Seeder re-run; new permissions granted (`resellers.view`, `resellers.manage`).
- [ ] `/tickets`, `/inventory`, `/integrations`, `/network/topology`, `/ai`, `/resellers`, `/my-wallet` all open without 500 errors.
- [ ] Static check, PHP lint and runtime health check pass.
- [ ] Cron entries updated in cPanel.
