<?php
use App\Core\{Lang, Request};
use App\Services\{NotificationService, SettingsService};
$u = auth_user();
$path = (new Request())->path();
$nav = [
  [__('nav.group.subscribers'), [
    ['/', 'bi-speedometer2', 'nav.dashboard', 'dashboard.view'],
    ['/customers', 'bi-people', 'nav.customers', 'customers.view'],
    ['/packages', 'bi-box-seam', 'nav.packages', 'packages.view'],
  ]],
  [__('nav.group.billing'), [
    ['/invoices', 'bi-receipt', 'nav.invoices', 'invoices.view'],
    ['/payments', 'bi-cash-coin', 'nav.payments', 'payments.view'],
    ['/adjustments', 'bi-journal-plus', 'nav.adjustments', 'invoices.view'],
    ['/refunds', 'bi-arrow-return-left', 'nav.refunds', 'payments.view'],
    ['/billing', 'bi-calendar-check', 'nav.billing', 'billing.run'],
    ['/accounting', 'bi-calculator', 'nav.accounting', 'accounting.view'],
    ['/reports', 'bi-graph-up', 'nav.reports', 'reports.view'],
    ['/tickets', 'bi-headset', 'nav.tickets', 'tickets.view'],
    ['/inventory', 'bi-box', 'nav.inventory', 'inventory.view'],
  ]],
  [__('nav.group.network'), [
    ['/network', 'bi-activity', 'nav.network', 'network.view'],
    ['/network/sessions', 'bi-people-fill', 'nav.sessions', 'network.view'],
    ['/usage', 'bi-graph-up', 'nav.usage', 'usage.view'],
    ['/routers', 'bi-router', 'nav.routers', 'routers.view'],
    ['/agents', 'bi-hdd-network', 'nav.agents', 'agents.manage'],
    ['/network/topology', 'bi-diagram-3', 'nav.topology', 'network.view'],
    ['/direct/routers', 'bi-router-fill', 'net.direct_api', 'routers.view'],
    ['/direct/pppoe', 'bi-ethernet', 'net.pppoe', 'network.view'],
    ['/direct/hotspot', 'bi-wifi', 'net.hotspot', 'network.view'],
    ['/direct/jobs', 'bi-cpu', 'net.job_queue', 'network.operate'],
    ['/direct/reconcile', 'bi-arrow-repeat', 'net.reconciliation', 'network.operate'],
    ['/direct/diagnostic', 'bi-pc-display', 'net.diagnostic', 'settings.manage'],
  ]],
  [__('nav.group.intelligence'), [
    ['/ai', 'bi-stars', 'nav.ai', 'ai.view'],
    ['/ai/automation', 'bi-robot', 'ai.automation_rules', 'ai.automation'],
    ['/ai/approvals', 'bi-check-circle', 'ai.approvals', 'ai.approvals'],
    ['/ai/usage', 'bi-bar-chart', 'ai.usage_logs', 'ai.usage'],
    ['/ai/predictive', 'bi-graph-up', 'ai.predictive_maintenance', 'ai.view'],
    ['/ai/health', 'bi-heart-pulse', 'ai.health_scores', 'ai.view'],
  ]],
  [__('nav.group.admin'), [
    ['/users', 'bi-person-gear', 'nav.users', 'users.view'],
    ['/resellers', 'bi-diagram-2', 'nav.resellers', 'resellers.view'],
    ['/employees', 'bi-person-badge', 'nav.employees', 'employees.view'],
    ['/importexport', 'bi-cloud-arrow-up-down', 'nav.importexport', 'importexport.import'],
    ['/areas', 'bi-geo-alt', 'nav.areas', 'areas.manage'],
    ['/integrations', 'bi-plug', 'nav.integrations', 'integrations.manage'],
    ['/audit', 'bi-journal-check', 'nav.audit', 'audit.view'],
    ['/settings', 'bi-sliders', 'nav.settings', 'settings.manage'],
  ]],
];
$unread = NotificationService::unread((int) $u['id']);
$unreadCount = NotificationService::unreadCount((int) $u['id']);
$company = SettingsService::get('company.name', 'Baizid Online (BOL)');
$theme = $_COOKIE['bol_theme'] ?? 'system';
?><!doctype html>
<html lang="<?= e(Lang::locale()) ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>"><meta name="base-url" content="<?= e(url('')) ?>">
<title><?= e($title ?? '') ?> · <?= e(__('app.name')) ?></title>
<link rel="icon" href="<?= e(asset('../favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body data-theme="<?= e($theme) ?>">
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <a class="brand" href="<?= e(url('/')) ?>"><img src="https://github.com/osman149/ispman/blob/main/public/assets/img/ispman.png" alt=""><span><b>BOL</b><small><?= e($company) ?></small></span></a>
    <nav>
      <?php foreach ($nav as [$group, $items]): $vis = array_filter($items, fn($i) => can($i[3])); if (!$vis) continue; ?>
        <div class="nav-group"><?= e($group) ?></div>
        <?php foreach ($vis as [$href, $icon, $label]): $active = $href === '/' ? $path === '/' : str_starts_with($path, $href);
          if ($href === '/payments' && $path === '/payments/create') { $active = true; }
          if ($href === '/network' && $path !== '/network') { $active = false; } ?>
          <a class="item<?= $active ? ' active' : '' ?>" href="<?= e(url($href)) ?>" <?= $active ? 'aria-current="page"' : '' ?>><i class="bi <?= e($icon) ?>"></i><?= e(__($label)) ?></a>
        <?php endforeach; endforeach; ?>
      <div class="soon"><i class="bi bi-hourglass-split"></i> <?= e(__('nav.billing_soon')) ?></div>
    </nav>
  </aside>
  <div class="scrim" id="scrim"></div>
  <div class="main">
    <header class="topbar">
      <button class="btn btn-light d-lg-none" id="menuBtn" aria-label="Menu"><i class="bi bi-list"></i></button>
      <div class="search-wrap">
        <i class="bi bi-search"></i>
        <input id="globalSearch" type="search" class="form-control" autocomplete="off" placeholder="<?= e(__('common.global_search')) ?>" data-empty="<?= e(__('common.no_results')) ?>" aria-label="<?= e(__('common.search')) ?>">
        <div id="searchResults" role="listbox"></div>
      </div>
      <?php if (can('customers.create') || can('packages.manage') || can('routers.manage') || can('network.operate')): ?>
      <div class="quick-create d-none d-md-flex align-items-center">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-label="Quick create"><i class="bi bi-plus-circle me-1"></i><?= e(__('common.quick_create')) ?></button>
        <div class="dropdown-menu dropdown-menu-end">
          <?php if (can('customers.create')): ?><a class="dropdown-item" href="<?= e(url('/customers/create')) ?>"><i class="bi bi-person-plus me-2 text-success"></i><?= e(__('customers.add')) ?></a><?php endif; ?>
          <?php if (can('packages.manage')): ?><a class="dropdown-item" href="<?= e(url('/packages/create')) ?>"><i class="bi bi-box-plus me-2 text-success"></i><?= e(__('packages.add')) ?></a><?php endif; ?>
          <?php if (can('routers.manage')): ?><a class="dropdown-item" href="<?= e(url('/routers/create')) ?>"><i class="bi bi-router-fill me-2 text-success"></i><?= e(__('routers.add')) ?></a><?php endif; ?>
          <?php if (can('network.operate')): ?>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="<?= e(url('/direct/routers/create')) ?>"><i class="bi bi-plus-square me-2 text-info"></i><?= e(__('routers.add')) ?> (Direct API)</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
      <div class="ms-auto d-flex align-items-center gap-2">
        <div class="dropdown">
          <button class="btn btn-light position-relative" data-bs-toggle="dropdown" aria-label="<?= e(__('common.notifications')) ?>"><i class="bi bi-bell"></i>
            <?php if ($unreadCount): ?><span id="notifBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= e(num($unreadCount)) ?></span><?php endif; ?></button>
          <div class="dropdown-menu dropdown-menu-end p-0" style="width:340px">
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom"><strong><?= e(__('common.notifications')) ?></strong><button class="btn btn-link btn-sm p-0" id="markRead"><?= e(__('common.mark_read')) ?></button></div>
            <div id="notifList"><?php foreach ($unread as $n): ?><a class="dropdown-item py-2 text-wrap" href="<?= e($n['link'] ? url($n['link']) : '#') ?>"><div class="fw-medium"><?= e($n['title']) ?></div><small class="text-muted"><?= e($n['body']) ?></small></a><?php endforeach; ?>
            <?php if (!$unread): ?><div class="p-3 text-muted"><?= e(__('common.no_notifications')) ?></div><?php endif; ?></div>
          </div>
        </div>
        <div class="btn-group btn-group-sm d-none d-md-block" role="group" aria-label="<?= e(__('common.theme')) ?>">
          <button class="btn btn-<?= $theme === 'light' ? 'primary' : 'outline-secondary' ?> btn-sm theme-select" data-theme="light" title="Light"><i class="bi bi-sun-fill"></i></button>
          <button class="btn btn-<?= $theme === 'dark' ? 'primary' : 'outline-secondary' ?> btn-sm theme-select" data-theme="dark" title="Dark"><i class="bi bi-moon-stars-fill"></i></button>
          <button class="btn btn-<?= $theme === 'system' ? 'primary' : 'outline-secondary' ?> btn-sm theme-select" data-theme="system" title="System"><i class="bi bi-pc-display"></i></button>
        </div>
        <div class="btn-group btn-group-sm d-none d-md-block" role="group" aria-label="<?= e(__('common.language')) ?>">
          <?php foreach (\App\Core\Config::get('locales') as $code => $label): ?><a class="btn btn-<?= Lang::locale() === $code ? 'primary' : 'outline-secondary' ?> btn-sm" href="<?= e(url('/lang/' . $code)) ?>"><?= e($label) ?></a><?php endforeach; ?>
        </div>
        <div class="dropdown d-md-none">
          <button class="btn btn-light btn-sm" data-bs-toggle="dropdown"><i class="bi bi-globe"></i></button>
          <div class="dropdown-menu dropdown-menu-end p-2">
            <?php foreach (\App\Core\Config::get('locales') as $code => $label): ?><a class="dropdown-item d-flex align-items-center gap-2 <?= Lang::locale() === $code ? 'fw-bold text-primary bg-light' : '' ?>" href="<?= e(url('/lang/' . $code)) ?>"><?= e($label) ?></a><?php endforeach; ?>
          </div>
        </div>
        <button class="btn btn-light theme-toggle d-none d-md-inline" id="themeToggle" aria-label="<?= e(__('common.dark_mode')) ?>" title="<?= e(__('common.dark_mode')) ?>"><i class="bi bi-moon-stars"></i></button>
        <div class="dropdown">
          <button class="btn btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i><span class="d-none d-md-inline"><?= e($u['name']) ?></span></button>
          <div class="dropdown-menu dropdown-menu-end">
            <div class="px-3 py-1 text-muted small"><?= e($u['role_name']) ?></div>
            <?php if (!empty($u['reseller_id'])): ?><a class="dropdown-item" href="<?= e(url('/my-wallet')) ?>"><i class="bi bi-wallet2 me-2"></i><?= e(__('resellers.my_wallet')) ?></a><?php endif; ?>
            <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i><?= e(__('common.logout')) ?></button></form>
          </div>
        </div>
      </div>
    </header>
    <main class="content">
      <?php foreach (\App\Core\Session::pullFlash() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert"><?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      <?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<?php if (!empty($charts)): ?><script src="<?= e(asset('vendor/chart.umd.min.js')) ?>"></script><?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?= $scripts ?? '' ?>
</body></html>
