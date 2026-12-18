# BOL ISP Manager — Implementation TODO

**Status:** Phases 1–17 delivered. Items below marked "on-site" require the real host/network/providers and cannot be completed in this workspace.

## Phase 1: Documentation ✅ DONE
- [x] PROJECT_STATUS.md created and kept current
- [x] Technical audit completed
- [x] Deployment, testing, upgrade and backup/recovery guides (`docs/`)

## Phase 2: Premium Dashboard Upgrade ✅ DONE
- [x] DashboardController upgraded with 12 KPIs + chart data
- [x] Dashboard view: KPI cards, Chart.js charts, router health, upcoming renewals
- [x] Dark mode (CSS + JS + localStorage + system preference)
- [x] Language keys added (English)

## Phase 3: Customer Self-Service Portal ✅ DONE
- [x] Portal layout + portal.css
- [x] Portal auth (login, register, logout) with isolated session and `portal_password_hash`
- [x] Portal dashboard, profile, invoices, payments, tickets, document listing
- [x] Portal routes, views, language keys and CSRF protection

## Phase 4: Advanced Operations ✅ DONE
- [x] Support ticket system (staff side, assignment, internal notes, status)
- [x] Inventory management screens + stock movements + low-stock report
- [x] Employee attendance & task tracking
- [x] Advanced reporting center (six reports, CSV + PDF export)
- [x] Bulk CSV import/export (formula-injection guard, duplicate protection)

## Phase 5: AI Intelligence (Foundation) ✅ DONE
- [x] AI assistant (provider abstraction: OpenAI, Claude, Gemini; works without a key)
- [x] Natural language query parser (English + Bangla)
- [x] Revenue forecasting, churn prediction, network anomaly detection
- [x] Automated report generation (HTML + PDF)
- [x] AI security: parameterized queries, permission checks, encrypted keys, audit logging

## Phase 6: Communication Integration ✅ DONE
- [x] WhatsApp Business API (Meta Cloud + generic JSON gateway)
- [x] SMS gateway (generic HTTP + BulkSMSBD/Infobip presets)
- [x] Email notifications (vendored PHPMailer v6.12.0)
- [x] Message templates (Bangla + English) and event-driven queue flags
- [x] Automated reminders via `bin/notify.php` cron
- [x] Network topology visualization

## Phase 7: Testing & Production ✅ DONE (code/docs)
- [x] DB-free static checks (`tests/static_check.php`), PHP lint sweep
- [x] CLI preflight (`bin/system_check.php`) and backup verifier (`bin/verify_backup.php`)
- [x] Data integrity checks documented and wired into runtime health check
- [x] Production deployment, upgrade, testing and recovery documentation
- [x] Route import, access-level, superglobal and encoding regressions fixed

## Phase 8: Reseller/Partner Management ✅ DONE
- [x] `ResellerService` — partner CRUD, wallet balance cache, credit/debit movements, top-up/correction/commission with double-entry ledger, `NumberSequence` partner codes (`RSL-0001`)
- [x] `ResellerController` — index/show/create/store/edit/update/toggle/wallet/topup/commission/adjust/statement/myWallet; read-only `/my-wallet` for linked reseller users
- [x] Views under `app/Views/resellers/` (index, form, show, wallet, statement, my_wallet, `_movements` partial)
- [x] Routes: `/resellers`, `/resellers/create`, `/resellers/{id}`, `/resellers/{id}/edit`, `/resellers/{id}/toggle`, `/resellers/{id}/wallet`, `/resellers/{id}/wallet/{topup,commission,adjust}`, `/resellers/{id}/statement`, `/my-wallet`
- [x] `reseller_wallet` added to `PaymentService::METHODS`; wallet debited inside the atomic payment transaction with ledger + `reseller_wallet_transactions`
- [x] Permissions `resellers.view`/`resellers.manage` added to Seeder; nav entry under Administration
- [x] English language keys added (Bengali falls back to English)

## Phase 13: AI Provider Abstraction & Advanced Engine ✅ DONE
- [x] Multi-provider LLM support: OpenAI, Claude, Gemini, OpenRouter, Groq, Custom (OpenAI-compatible)
- [x] AiProviderManager service with sensitive data redaction
- [x] Migration 018: ai_providers, ai_settings, ai_usage_logs, ai_insights, ai_alerts, ai_predictions, ai_automation_rules, ai_approval_requests, ai_audit_logs, ai_usage_quotas
- [x] Automation rules UI (/ai/automation) with CRUD, cron scheduling, categories
- [x] Approvals UI (/ai/approvals) with pending/decided workflow
- [x] Usage logs UI (/ai/usage) with latency, tokens, cost tracking
- [x] Navigation: Intelligence group (AI, Automation, Approvals, Usage)
- [x] Extended permissions: ai.automation, ai.approvals, ai.usage
- [x] Bengali translations for all new AI keys

## Phase 14: Predictive Maintenance & Health Scoring ✅ DONE
- [x] Bandwidth exhaustion prediction (7-day trend, utilization %, days to exhaust)
- [x] Recurring problem detection: router flapping, repeated job failures, PPPoE disconnects
- [x] Router health score (0-100): uptime 30%, CPU 15%, memory 15%, temp 10%, jobs 20%, traffic 10%
- [x] Business health score (0-100): revenue trend 30%, collection 25%, churn 20%, network 15%, tickets 10%
- [x] Predictive maintenance UI (/ai/predictive) with progress bars, severity badges
- [x] Health scores UI (/ai/health) with factor breakdowns
- [x] Navigation: Predictive Maintenance and Health Scores added
- [x] Bengali translations for all new keys

## Phase 15: Rate Limiting, Quotas & Export ✅ DONE
- [x] AiRateLimiter service: requests/min/hr/day, token quotas, cost ceilings
- [x] Role-based multipliers (5x for admins), APCu/file-based counters
- [x] AiExport service: CSV/XLSX for 9 report types (usage, predictions, health, automation, approvals, anomalies, churn, forecast)
- [x] PhpSpreadsheet optional for XLSX, UTF-8 CSV fallback
- [x] Integrated rate limiting into AiService::ask()
- [x] Export routes: /ai/export/{usage,predictions,router-health,business-health,automation,approvals,anomalies,churn,forecast}
- [x] Migration 018 updated: ai_usage_quotas table, default rate_limits setting
- [x] Bengali translations for export keys

## Phase 16: Prompt Injection Protection & Audit Logging ✅ DONE
- [x] Expanded isPromptInjection() to 16 patterns (delimiter stuffing, roleplay, system prompt extraction, safety bypass, SQL injection)
- [x] Added auditLog() to AiProviderManager for centralized security logging
- [x] Integrated audit logging into prompt injection detection
- [x] Bengali translations for security keys
- [x] Fixed encoding issues in bn.php

## Phase 17: Documentation & Final Review ✅ DONE
- [x] README.md updated: version 1.16.0-phase5, AI Intelligence module, AI security controls, migration 018
- [x] PROJECT_STATUS.md updated with Phases 13–17
- [x] All 11 static checks pass; 42 agent unit tests pass
- [x] All PHP files lint clean
- [x] Tagged v1.16.0-phase5 and v1.16.0-phase5-readme
- [x] All documentation files updated (ARCHITECTURE.md, TESTING.md, DEPLOYMENT.md, UPGRADING.md, TODO.md)

### On-site verification (blocked locally — no MySQL/env.php)
- [ ] Run `tests/run.php` and `tests/agent_e2e.php` against a throwaway `*_test` DB, record results in `PROJECT_STATUS.md`
- [ ] Run `php bin/system_check.php --runtime` on the target host
- [ ] Backup/restore drill into a throwaway DB (`docs/BACKUP_RECOVERY.md`)
- [ ] Security/role smoke matrix and 1000+ subscriber performance baseline (`docs/TESTING.md`)
- [ ] cPanel go-live, real MikroTik lab test, live SMS/WhatsApp/SMTP provider tests

## Known limitations (not planned)
Walled-garden "please pay" page, usage/traffic accounting, existing-router secret import, non-PPPoE automation, localized PDFs (English + BDT only).
