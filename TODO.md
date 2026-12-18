# BOL ISP Manager — Implementation TODO

**Status:** Phases 1–7 delivered. Items below marked "on-site" require the real host/network/providers and cannot be completed in this workspace.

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

## Phase 5: AI Intelligence ✅ DONE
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

### On-site verification (blocked locally — no MySQL/env.php)
- [ ] Run `tests/run.php` and `tests/agent_e2e.php` against a throwaway `*_test` DB, record results in `PROJECT_STATUS.md`
- [ ] Run `php bin/system_check.php --runtime` on the target host
- [ ] Backup/restore drill into a throwaway DB (`docs/BACKUP_RECOVERY.md`)
- [ ] Security/role smoke matrix and 1000+ subscriber performance baseline (`docs/TESTING.md`)
- [ ] cPanel go-live, real MikroTik lab test, live SMS/WhatsApp/SMTP provider tests

## Known limitations (not planned)
Walled-garden "please pay" page, usage/traffic accounting, existing-router secret import, non-PPPoE automation, localized PDFs (English + BDT only).
