# BOL ISP Manager — Implementation TODO

**Priority:** High → Medium → Low

## Phase 1: Documentation ✅ DONE
- [x] PROJECT_STATUS.md created
- [x] CHANGELOG.md created
- [x] Technical audit completed

## Phase 2: Premium Dashboard Upgrade ✅ DONE
- [x] DashboardController upgraded with 12 KPIs + chart data
- [x] Dashboard view: KPI cards, Chart.js charts, router health, upcoming renewals
- [x] Dark mode support (CSS + JS + localStorage + system preference)
- [x] Layout: dark mode toggle in topbar
- [x] Language keys added (English)

## Phase 3: Customer Self-Service Portal ✅ DONE
- [x] Portal layout (layouts/portal)
- [x] Portal CSS (portal.css)
- [x] Portal AuthController (login, authenticate, logout, register, storeRegister)
- [x] Portal DashboardController (dashboard, profile, tickets, ticketsCreate, ticketsStore)
- [x] Portal routes added to routes.php
- [x] Portal views: login, register, dashboard, profile, tickets index/create
- [x] Portal language keys added (English)
- [x] CSRF protection on all portal POST routes
- [x] Portal session isolation (separate from admin session)

## Phase 4: Advanced Operations
- [ ] Support ticket system enhancement (staff side, SLA, assignment)
- [ ] Inventory management screens
- [ ] Employee attendance & performance
- [ ] Advanced reporting center (Excel/PDF export)
- [ ] Bulk import/export (Excel/CSV)

## Phase 5: AI Intelligence
- [ ] AI assistant module (provider abstraction: OpenAI, Claude, Gemini)
- [ ] Natural language query parser (English + Bangla)
- [ ] Revenue forecasting queries
- [ ] Churn prediction
- [ ] Network anomaly detection
- [ ] Automated report generation
- [ ] AI security: parameterized queries only, permission checks

## Phase 6: Communication Integration
- [ ] WhatsApp Business API integration
- [ ] SMS gateway integration
- [ ] Email notifications (PHPMailer)
- [ ] Message templates (Bangla + English)
- [ ] Automated reminders (bills, overdue, suspension)

## Phase 7: Testing & Production
- [ ] Functional testing of all new modules
- [ ] Security penetration testing
- [ ] Data integrity testing
- [ ] Performance testing (1000+ subscribers)
- [ ] cPanel deployment verification
- [ ] Backup & recovery testing
- [ ] Update guide documentation
