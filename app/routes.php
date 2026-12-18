<?php
declare(strict_types=1);

use App\Controllers\{NetworkController, NetworkTopologyController, AgentApiController, AccountingController, AdjustmentController, AgentController, AiController, BillingController, EmployeeController, ImportExportController, IntegrationController, InventoryController, InvoiceController, PaymentController, RefundController, ReportController, StatementController, TicketController, AreaController, AuditController, AuthController, CustomerController, DashboardController, InstallController,
    NotificationController, PackageController, ResellerController, RouterController, SearchController, SettingsController, UserController, UsageController};

/** @var App\Core\Router $router */

// Installer (blocked by App::run once installed)
$router->get('/install', [InstallController::class, 'index']);
$router->get('/install/database', [InstallController::class, 'database']);
$router->post('/install/database', [InstallController::class, 'saveDatabase']);
$router->get('/install/account', [InstallController::class, 'account']);
$router->post('/install/account', [InstallController::class, 'finish']);

// Auth
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);
$router->get('/lang/{code}', [AuthController::class, 'locale']);

// Core
$router->get('/', [DashboardController::class, 'index'], ['perm:dashboard.view']);
$router->get('/search', [SearchController::class, 'index'], ['auth']);
$router->post('/notifications/read', [NotificationController::class, 'markRead'], ['auth']);

// Customers
$router->get('/customers', [CustomerController::class, 'index'], ['perm:customers.view']);
$router->get('/customers/export', [CustomerController::class, 'export'], ['perm:customers.export']);
$router->get('/customers/create', [CustomerController::class, 'create'], ['perm:customers.create']);
$router->post('/customers', [CustomerController::class, 'store'], ['perm:customers.create']);
$router->get('/customers/{id}', [CustomerController::class, 'show'], ['perm:customers.view']);
$router->get('/customers/{id}/edit', [CustomerController::class, 'edit'], ['perm:customers.edit']);
$router->post('/customers/{id}', [CustomerController::class, 'update'], ['perm:customers.edit']);
$router->post('/customers/{id}/status', [CustomerController::class, 'status'], ['perm:customers.edit']);
$router->post('/customers/{id}/delete', [CustomerController::class, 'destroy'], ['perm:customers.delete']);
$router->post('/customers/{id}/connections/{connId}/reveal', [CustomerController::class, 'revealPassword'], ['perm:customers.edit']);

// Phase 8: resellers / partner wallet
$router->get('/resellers', [ResellerController::class, 'index'], ['perm:resellers.view']);
$router->get('/resellers/create', [ResellerController::class, 'create'], ['perm:resellers.manage']);
$router->post('/resellers', [ResellerController::class, 'store'], ['perm:resellers.manage']);
$router->get('/resellers/{id}', [ResellerController::class, 'show'], ['perm:resellers.view']);
$router->get('/resellers/{id}/edit', [ResellerController::class, 'edit'], ['perm:resellers.manage']);
$router->post('/resellers/{id}', [ResellerController::class, 'update'], ['perm:resellers.manage']);
$router->post('/resellers/{id}/toggle', [ResellerController::class, 'toggle'], ['perm:resellers.manage']);
$router->get('/resellers/{id}/wallet', [ResellerController::class, 'wallet'], ['perm:resellers.view']);
$router->post('/resellers/{id}/wallet/topup', [ResellerController::class, 'topup'], ['perm:resellers.manage']);
$router->post('/resellers/{id}/wallet/commission', [ResellerController::class, 'commission'], ['perm:resellers.manage']);
$router->post('/resellers/{id}/wallet/adjust', [ResellerController::class, 'adjust'], ['perm:resellers.manage']);
$router->get('/resellers/{id}/statement', [ResellerController::class, 'statement'], ['perm:resellers.view']);
$router->get('/my-wallet', [ResellerController::class, 'myWallet'], ['auth']);

// Packages
$router->get('/packages', [PackageController::class, 'index'], ['perm:packages.view']);
$router->get('/packages/create', [PackageController::class, 'create'], ['perm:packages.manage']);
$router->post('/packages', [PackageController::class, 'store'], ['perm:packages.manage']);
$router->get('/packages/{id}/edit', [PackageController::class, 'edit'], ['perm:packages.manage']);
$router->post('/packages/{id}', [PackageController::class, 'update'], ['perm:packages.manage']);
$router->post('/packages/{id}/toggle', [PackageController::class, 'toggle'], ['perm:packages.manage']);

// Routers & agents
$router->get('/routers', [RouterController::class, 'index'], ['perm:routers.view']);
$router->get('/routers/create', [RouterController::class, 'create'], ['perm:routers.manage']);
$router->post('/routers', [RouterController::class, 'store'], ['perm:routers.manage']);
$router->get('/routers/{id}', [RouterController::class, 'show'], ['perm:routers.view']);
$router->get('/routers/{id}/edit', [RouterController::class, 'edit'], ['perm:routers.manage']);
$router->post('/routers/{id}', [RouterController::class, 'update'], ['perm:routers.manage']);
$router->post('/routers/{id}/test', [RouterController::class, 'test'], ['perm:routers.manage']);
$router->post('/routers/{id}/auto-ops', [RouterController::class, 'toggleAutoOps'], ['perm:routers.manage']);
$router->post('/routers/{id}/toggle', [RouterController::class, 'toggle'], ['perm:routers.manage']);
$router->get('/agents', [AgentController::class, 'index'], ['perm:agents.manage']);
$router->post('/agents', [AgentController::class, 'store'], ['perm:agents.manage']);
$router->post('/agents/{id}/rotate', [AgentController::class, 'rotate'], ['perm:agents.manage']);
$router->post('/agents/{id}/toggle', [AgentController::class, 'toggle'], ['perm:agents.manage']);

// Users, areas, audit, settings
$router->get('/users', [UserController::class, 'index'], ['perm:users.view']);
$router->get('/users/create', [UserController::class, 'create'], ['perm:users.manage']);
$router->post('/users', [UserController::class, 'store'], ['perm:users.manage']);
$router->get('/users/{id}/edit', [UserController::class, 'edit'], ['perm:users.manage']);
$router->post('/users/{id}', [UserController::class, 'update'], ['perm:users.manage']);
$router->post('/users/{id}/toggle', [UserController::class, 'toggle'], ['perm:users.manage']);
$router->get('/areas', [AreaController::class, 'index'], ['perm:areas.manage']);
$router->post('/areas', [AreaController::class, 'store'], ['perm:areas.manage']);
$router->post('/areas/{id}/toggle', [AreaController::class, 'toggle'], ['perm:areas.manage']);
$router->get('/audit', [AuditController::class, 'index'], ['perm:audit.view']);
$router->post('/audit/verify', [AuditController::class, 'verify'], ['perm:audit.view']);
$router->get('/settings', [SettingsController::class, 'index'], ['perm:settings.manage']);
$router->post('/settings', [SettingsController::class, 'update'], ['perm:settings.manage']);
$router->get('/settings/system', [SettingsController::class, 'system'], ['perm:settings.manage']);
$router->post('/settings/migrate', [SettingsController::class, 'migrate'], ['perm:settings.manage']);
$router->get('/settings/backups', [SettingsController::class, 'backups'], ['perm:backup.manage']);
$router->post('/settings/backups', [SettingsController::class, 'backupCreate'], ['perm:backup.manage']);
$router->get('/settings/backups/{name:[A-Za-z0-9._\-]+}', [SettingsController::class, 'backupDownload'], ['perm:backup.manage']);

// Phase 2: billing, payments, notes, refunds, accounting
$router->get('/customers/lookup', [CustomerController::class, 'lookup'], ['perm:customers.view']);
$router->get('/customers/{id}/statement', [StatementController::class, 'show'], ['perm:invoices.view']);
$router->get('/customers/{id}/statement/pdf', [StatementController::class, 'pdf'], ['perm:invoices.view']);

$router->get('/invoices', [InvoiceController::class, 'index'], ['perm:invoices.view']);
$router->get('/invoices/create', [InvoiceController::class, 'create'], ['perm:invoices.create']);
$router->post('/invoices', [InvoiceController::class, 'store'], ['perm:invoices.create']);
$router->get('/invoices/{id}', [InvoiceController::class, 'show'], ['perm:invoices.view']);
$router->get('/invoices/{id}/pdf', [InvoiceController::class, 'pdf'], ['perm:invoices.view']);
$router->post('/invoices/{id}/void', [InvoiceController::class, 'void'], ['perm:invoices.void']);

$router->get('/payments', [PaymentController::class, 'index'], ['perm:payments.view']);
$router->get('/payments/create', [PaymentController::class, 'create'], ['perm:payments.collect']);
$router->post('/payments', [PaymentController::class, 'store'], ['perm:payments.collect']);
$router->get('/payments/customer/{id}', [PaymentController::class, 'customerInfo'], ['perm:payments.collect']);
$router->get('/payments/{id}', [PaymentController::class, 'show'], ['perm:payments.view']);
$router->get('/payments/{id}/pdf', [PaymentController::class, 'pdf'], ['perm:payments.view']);
$router->post('/payments/{id}/reverse', [PaymentController::class, 'reverse'], ['perm:payments.reverse']);

$router->get('/adjustments', [AdjustmentController::class, 'index'], ['perm:invoices.view']);
$router->get('/adjustments/create', [AdjustmentController::class, 'create'], ['perm:adjustments.create']);
$router->post('/adjustments', [AdjustmentController::class, 'store'], ['perm:adjustments.create']);

$router->get('/refunds', [RefundController::class, 'index'], ['perm:payments.view']);
$router->get('/refunds/create', [RefundController::class, 'create'], ['perm:refunds.request']);
$router->post('/refunds', [RefundController::class, 'store'], ['perm:refunds.request']);
$router->post('/refunds/{id}/approve', [RefundController::class, 'approve'], ['perm:refunds.approve']);
$router->post('/refunds/{id}/reject', [RefundController::class, 'reject'], ['perm:refunds.approve']);
$router->post('/refunds/{id}/pay', [RefundController::class, 'pay'], ['perm:refunds.approve']);

$router->get('/billing', [BillingController::class, 'index'], ['perm:billing.run']);
$router->post('/billing/preview', [BillingController::class, 'preview'], ['perm:billing.run']);
$router->post('/billing/run', [BillingController::class, 'run'], ['perm:billing.run']);

$router->get('/accounting', [AccountingController::class, 'trialBalance'], ['perm:accounting.view']);
$router->get('/accounting/journal', [AccountingController::class, 'journal'], ['perm:accounting.view']);

// Phase 3: BOL Network Agent API (token auth, no session, no CSRF)
$router->get('/api/agent/ping', [AgentApiController::class, 'ping']);
$router->post('/api/agent/poll', [AgentApiController::class, 'poll'], [], false);
$router->post('/api/agent/jobs/{id}/result', [AgentApiController::class, 'result'], [], false);
$router->post('/api/agent/health', [AgentApiController::class, 'health'], [], false);

// Phase 3: network operations UI
$router->get('/network', [NetworkController::class, 'index'], ['perm:network.view']);
$router->get('/network/topology', [NetworkTopologyController::class, 'index'], ['perm:network.view']);
$router->post('/network/sync', [NetworkController::class, 'sync'], ['perm:network.operate']);
$router->post('/network/jobs/{id}/retry', [NetworkController::class, 'retryJob'], ['perm:network.operate']);
$router->post('/network/jobs/{id}/cancel', [NetworkController::class, 'cancelJob'], ['perm:network.operate']);
$router->get('/network/sessions', [NetworkController::class, 'sessions'], ['perm:network.view']);
$router->post('/network/sessions/{id}/kick', [NetworkController::class, 'kick'], ['perm:network.operate']);

// Phase 9: usage accounting & walled garden
$router->get('/usage', [UsageController::class, 'index'], ['perm:usage.view']);
$router->get('/usage/{id}', [UsageController::class, 'show'], ['perm:usage.view']);
$router->post('/usage/{id}/reconcile', [UsageController::class, 'reconcile'], ['perm:usage.manage']);
$router->get('/usage/report', [UsageController::class, 'report'], ['perm:usage.view']);

$router->post('/routers/{id}/sync-profiles', [NetworkController::class, 'syncProfiles'], ['perm:network.operate']);
$router->post('/customers/{id}/sync', [NetworkController::class, 'syncCustomer'], ['perm:network.operate']);

// Support Tickets (staff side)
$router->get('/tickets', [TicketController::class, 'index'], ['perm:tickets.view']);
$router->get('/tickets/create', [TicketController::class, 'create'], ['perm:tickets.manage']);
$router->post('/tickets', [TicketController::class, 'store'], ['perm:tickets.manage']);
$router->get('/tickets/{id}', [TicketController::class, 'show'], ['perm:tickets.view']);
$router->post('/tickets/{id}/reply', [TicketController::class, 'reply'], ['perm:tickets.manage']);
$router->post('/tickets/{id}/assign', [TicketController::class, 'assign'], ['perm:tickets.manage']);
$router->post('/tickets/{id}/status', [TicketController::class, 'status'], ['perm:tickets.manage']);

// Inventory
$router->get('/inventory', [InventoryController::class, 'index'], ['perm:inventory.view']);
$router->get('/inventory/create', [InventoryController::class, 'create'], ['perm:inventory.manage']);
$router->post('/inventory', [InventoryController::class, 'store'], ['perm:inventory.manage']);
$router->get('/inventory/{id}/edit', [InventoryController::class, 'edit'], ['perm:inventory.manage']);
$router->post('/inventory/{id}', [InventoryController::class, 'update'], ['perm:inventory.manage']);
$router->get('/inventory/{id}/stock', [InventoryController::class, 'stock'], ['perm:inventory.view']);
$router->post('/inventory/{id}/stock', [InventoryController::class, 'stockStore'], ['perm:inventory.manage']);
$router->get('/inventory/low-stock', [InventoryController::class, 'lowStock'], ['perm:inventory.view']);

// Advanced Reporting Center
$router->get('/reports', [ReportController::class, 'index'], ['perm:reports.view']);
$router->get('/reports/revenue', [ReportController::class, 'revenue'], ['perm:reports.view']);
$router->get('/reports/collections', [ReportController::class, 'collections'], ['perm:reports.view']);
$router->get('/reports/outstanding', [ReportController::class, 'outstanding'], ['perm:reports.view']);
$router->get('/reports/packages', [ReportController::class, 'packages'], ['perm:reports.view']);
$router->get('/reports/aging', [ReportController::class, 'aging'], ['perm:reports.view']);

// Bulk Import / Export
$router->get('/importexport', [ImportExportController::class, 'index'], ['perm:reports.view']);
$router->get('/importexport/customers/export', [ImportExportController::class, 'customerExport'], ['perm:customers.export']);
$router->get('/importexport/customers/import', [ImportExportController::class, 'customerImportForm'], ['perm:customers.create']);
$router->post('/importexport/customers/import', [ImportExportController::class, 'customerImportStore'], ['perm:customers.create']);
$router->get('/importexport/payments/export', [ImportExportController::class, 'paymentExport'], ['perm:payments.view']);
$router->get('/importexport/payments/import', [ImportExportController::class, 'paymentImportForm'], ['perm:payments.collect']);
$router->post('/importexport/payments/import', [ImportExportController::class, 'paymentImportStore'], ['perm:payments.collect']);

// AI Intelligence
$router->get('/ai', [AiController::class, 'index'], ['perm:ai.view']);
$router->get('/ai/assistant', [AiController::class, 'assistant'], ['perm:ai.view']);
$router->post('/ai/assistant', [AiController::class, 'assistantAsk'], ['perm:ai.view']);
$router->post('/ai/assistant/{id}/delete', [AiController::class, 'assistantDelete'], ['perm:ai.view']);
$router->get('/ai/forecast', [AiController::class, 'forecast'], ['perm:ai.view']);
$router->get('/ai/churn', [AiController::class, 'churn'], ['perm:ai.view']);
$router->get('/ai/anomalies', [AiController::class, 'anomalies'], ['perm:ai.view']);
$router->get('/ai/reports', [AiController::class, 'reports'], ['perm:ai.view']);
$router->get('/ai/reports/pdf', [AiController::class, 'reportPdf'], ['perm:ai.view']);
$router->get('/ai/settings', [AiController::class, 'settings'], ['perm:ai.manage']);
$router->post('/ai/settings', [AiController::class, 'saveSettings'], ['perm:ai.manage']);
$router->post('/ai/test', [AiController::class, 'test'], ['perm:ai.manage']);

// AI Automation Rules & Approvals
$router->get('/ai/automation', [AiController::class, 'automation'], ['perm:ai.automation']);
$router->post('/ai/automation', [AiController::class, 'saveAutomation'], ['perm:ai.automation']);
$router->post('/ai/automation/{id}/toggle', [AiController::class, 'toggleAutomation'], ['perm:ai.automation']);
$router->get('/ai/approvals', [AiController::class, 'approvals'], ['perm:ai.approvals']);
$router->post('/ai/approvals/{id}/decide', [AiController::class, 'decideApproval'], ['perm:ai.approvals']);
$router->get('/ai/usage', [AiController::class, 'usage'], ['perm:ai.usage']);

// AI Predictive Maintenance & Health
$router->get('/ai/predictive', [AiController::class, 'predictive'], ['perm:ai.view']);
$router->get('/ai/health', [AiController::class, 'health'], ['perm:ai.view']);

// AI Exports
$router->get('/ai/export/usage', [AiController::class, 'exportUsage'], ['perm:ai.usage']);
$router->get('/ai/export/predictions', [AiController::class, 'exportPredictions'], ['perm:ai.view']);
$router->get('/ai/export/router-health', [AiController::class, 'exportRouterHealth'], ['perm:ai.view']);
$router->get('/ai/export/business-health', [AiController::class, 'exportBusinessHealth'], ['perm:ai.view']);
$router->get('/ai/export/automation', [AiController::class, 'exportAutomation'], ['perm:ai.automation']);
$router->get('/ai/export/approvals', [AiController::class, 'exportApprovals'], ['perm:ai.approvals']);
$router->get('/ai/export/anomalies', [AiController::class, 'exportAnomalies'], ['perm:ai.view']);
$router->get('/ai/export/churn', [AiController::class, 'exportChurn'], ['perm:ai.view']);
$router->get('/ai/export/forecast', [AiController::class, 'exportForecast'], ['perm:ai.view']);

// Phase 6: integrations (SMS/email/WhatsApp) + topology
$router->get('/integrations', [IntegrationController::class, 'index'], ['perm:integrations.manage']);
$router->post('/integrations', [IntegrationController::class, 'save'], ['perm:integrations.manage']);
$router->post('/integrations/test', [IntegrationController::class, 'test'], ['perm:integrations.manage']);
$router->post('/integrations/process', [IntegrationController::class, 'processQueue'], ['perm:integrations.manage']);

// Employee & Operations
$router->get('/employees', [EmployeeController::class, 'index'], ['perm:employees.view']);
$router->get('/employees/create', [EmployeeController::class, 'create'], ['perm:employees.manage']);
$router->post('/employees', [EmployeeController::class, 'store'], ['perm:employees.manage']);
$router->get('/employees/{id}/edit', [EmployeeController::class, 'edit'], ['perm:employees.manage']);
$router->post('/employees/{id}', [EmployeeController::class, 'update'], ['perm:employees.manage']);
$router->post('/employees/{id}/toggle', [EmployeeController::class, 'toggle'], ['perm:employees.manage']);
$router->get('/employees/{id}/attendance', [EmployeeController::class, 'attendance'], ['perm:employees.view']);
$router->post('/employees/{id}/attendance', [EmployeeController::class, 'attendanceStore'], ['perm:employees.manage']);
$router->get('/employees/tasks', [EmployeeController::class, 'tasks'], ['perm:employees.view']);
$router->get('/employees/tasks/create', [EmployeeController::class, 'taskCreate'], ['perm:employees.manage']);
$router->post('/employees/tasks', [EmployeeController::class, 'taskStore'], ['perm:employees.manage']);
$router->get('/employees/tasks/{id}', [EmployeeController::class, 'taskShow'], ['perm:employees.view']);
$router->post('/employees/tasks/{id}', [EmployeeController::class, 'taskUpdate'], ['perm:employees.manage']);

// Customer Portal
$router->get('/portal/login', [\App\Controllers\Portal\AuthController::class, 'login']);
$router->post('/portal/login', [\App\Controllers\Portal\AuthController::class, 'authenticate']);
$router->post('/portal/logout', [\App\Controllers\Portal\AuthController::class, 'logout']);
$router->get('/portal/register', [\App\Controllers\Portal\AuthController::class, 'register']);
$router->post('/portal/register', [\App\Controllers\Portal\AuthController::class, 'storeRegister']);
$router->get('/portal/dashboard', [\App\Controllers\Portal\DashboardController::class, 'index']);
$router->get('/portal/profile', [\App\Controllers\Portal\DashboardController::class, 'profile']);
$router->get('/portal/tickets', [\App\Controllers\Portal\DashboardController::class, 'tickets']);
$router->get('/portal/tickets/create', [\App\Controllers\Portal\DashboardController::class, 'ticketsCreate']);
$router->post('/portal/tickets', [\App\Controllers\Portal\DashboardController::class, 'ticketsStore']);

// Phase 9: captive portal (walled garden)
$router->get('/portal/captive', [\App\Controllers\Portal\CaptiveController::class, 'show']);

// Phase 10: MikroTik Direct API Integration (no Network Agent)
$router->get('/direct/dashboard', [\App\Controllers\DirectDashboardController::class, 'index'], ['perm:network.view']);
$router->get('/direct/dashboard/live', [\App\Controllers\DirectDashboardController::class, 'live'], ['perm:network.view']);

// Router management (direct API)
$router->get('/direct/routers', [\App\Controllers\DirectRouterController::class, 'index'], ['perm:routers.view']);
$router->get('/direct/routers/create', [\App\Controllers\DirectRouterController::class, 'create'], ['perm:routers.manage']);
$router->post('/direct/routers', [\App\Controllers\DirectRouterController::class, 'store'], ['perm:routers.manage']);
$router->get('/direct/routers/{id}', [\App\Controllers\DirectRouterController::class, 'show'], ['perm:routers.view']);
$router->get('/direct/routers/{id}/edit', [\App\Controllers\DirectRouterController::class, 'edit'], ['perm:routers.manage']);
$router->post('/direct/routers/{id}', [\App\Controllers\DirectRouterController::class, 'update'], ['perm:routers.manage']);
$router->post('/direct/routers/{id}/delete', [\App\Controllers\DirectRouterController::class, 'destroy'], ['perm:routers.manage']);
$router->post('/direct/routers/{id}/toggle', [\App\Controllers\DirectRouterController::class, 'toggle'], ['perm:routers.manage']);
$router->post('/direct/routers/{id}/test', [\App\Controllers\DirectRouterController::class, 'test'], ['perm:routers.manage']);
$router->post('/direct/routers/{id}/health', [\App\Controllers\DirectRouterController::class, 'health'], ['perm:routers.view']);
$router->get('/direct/routers/{id}/status', [\App\Controllers\DirectRouterController::class, 'status'], ['perm:routers.view']);
$router->get('/direct/routers/list', [\App\Controllers\DirectRouterController::class, 'list'], ['perm:routers.view']);

// PPPoE management (direct API)
$router->get('/direct/pppoe', [\App\Controllers\DirectPPPoEController::class, 'index'], ['perm:network.view']);
$router->get('/direct/pppoe/create', [\App\Controllers\DirectPPPoEController::class, 'create'], ['perm:network.operate']);
$router->post('/direct/pppoe', [\App\Controllers\DirectPPPoEController::class, 'store'], ['perm:network.operate']);
$router->get('/direct/pppoe/{id}', [\App\Controllers\DirectPPPoEController::class, 'show'], ['perm:network.view']);
$router->get('/direct/pppoe/{id}/edit', [\App\Controllers\DirectPPPoEController::class, 'edit'], ['perm:network.operate']);
$router->post('/direct/pppoe/{id}', [\App\Controllers\DirectPPPoEController::class, 'update'], ['perm:network.operate']);
$router->post('/direct/pppoe/{id}/status', [\App\Controllers\DirectPPPoEController::class, 'status'], ['perm:network.operate']);
$router->post('/direct/pppoe/{id}/delete', [\App\Controllers\DirectPPPoEController::class, 'destroy'], ['perm:network.operate']);
$router->post('/direct/pppoe/sessions/{id}/kick', [\App\Controllers\DirectPPPoEController::class, 'kick'], ['perm:network.operate']);

// Hotspot management (direct API)
$router->get('/direct/hotspot', [\App\Controllers\DirectHotspotController::class, 'index'], ['perm:network.view']);
$router->get('/direct/hotspot/create', [\App\Controllers\DirectHotspotController::class, 'create'], ['perm:network.operate']);
$router->post('/direct/hotspot', [\App\Controllers\DirectHotspotController::class, 'store'], ['perm:network.operate']);
$router->get('/direct/hotspot/{id}', [\App\Controllers\DirectHotspotController::class, 'show'], ['perm:network.view']);
$router->get('/direct/hotspot/{id}/edit', [\App\Controllers\DirectHotspotController::class, 'edit'], ['perm:network.operate']);
$router->post('/direct/hotspot/{id}', [\App\Controllers\DirectHotspotController::class, 'update'], ['perm:network.operate']);
$router->post('/direct/hotspot/{id}/status', [\App\Controllers\DirectHotspotController::class, 'status'], ['perm:network.operate']);
$router->post('/direct/hotspot/{id}/delete', [\App\Controllers\DirectHotspotController::class, 'destroy'], ['perm:network.operate']);
$router->post('/direct/hotspot/sessions/{id}/kick', [\App\Controllers\DirectHotspotController::class, 'kick'], ['perm:network.operate']);

// Network job queue (direct API)
$router->get('/direct/jobs', [\App\Controllers\DirectJobController::class, 'index'], ['perm:network.operate']);
$router->post('/direct/jobs/process', [\App\Controllers\DirectJobController::class, 'process'], ['perm:network.operate']);
$router->post('/direct/jobs/{id}/retry', [\App\Controllers\DirectJobController::class, 'retry'], ['perm:network.operate']);
$router->post('/direct/jobs/{id}/cancel', [\App\Controllers\DirectJobController::class, 'cancel'], ['perm:network.operate']);

// Reconciliation (direct API)
$router->get('/direct/reconcile', [\App\Controllers\DirectReconcileController::class, 'index'], ['perm:network.operate']);
$router->post('/direct/reconcile/{id}/run', [\App\Controllers\DirectReconcileController::class, 'run'], ['perm:network.operate']);
$router->get('/direct/reconcile/{id}/report', [\App\Controllers\DirectReconcileController::class, 'report'], ['perm:network.operate']);

// Diagnostic (direct API connectivity)
$router->get('/direct/diagnostic', [\App\Controllers\DirectDiagnosticController::class, 'index'], ['perm:settings.manage']);
$router->post('/direct/diagnostic/test-router', [\App\Controllers\DirectDiagnosticController::class, 'testRouter'], ['perm:settings.manage']);

