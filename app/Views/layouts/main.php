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
  ]],
  [__('nav.group.intelligence'), [
    ['/ai', 'bi-stars', 'nav.ai', 'ai.view'],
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
<body>
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <a class="brand" href="<?= e(url('/')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt=""><span><b>BOL</b><small><?= e($company) ?></small></span></a>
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
      <div class="ms-auto d-flex align-items-center gap-2">
        <div class="dropdown">
          <button class="btn btn-light position-relative" data-bs-toggle="dropdown" aria-label="<?= e(__('common.notifications')) ?>"><i class="bi bi-bell"></i>
            <?php if ($unreadCount): ?><span id="notifBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= e(num($unreadCount)) ?></span><?php endif; ?></button>
          <div class="dropdown-menu dropdown-menu-end p-0" style="width:320px">
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom"><strong><?= e(__('common.notifications')) ?></strong><button class="btn btn-link btn-sm p-0" id="markRead"><?= e(__('common.mark_read')) ?></button></div>
            <div id="notifList"><?php foreach ($unread as $n): ?><a class="dropdown-item py-2 text-wrap" href="<?= e($n['link'] ? url($n['link']) : '#') ?>"><div class="fw-medium"><?= e($n['title']) ?></div><small class="text-muted"><?= e($n['body']) ?></small></a><?php endforeach; ?>
            <?php if (!$unread): ?><div class="p-3 text-muted"><?= e(__('common.no_notifications')) ?></div><?php endif; ?></div>
          </div>
        </div>
        <button class="btn btn-light theme-toggle" id="themeToggle" aria-label="<?= e(__('common.dark_mode')) ?>" title="<?= e(__('common.dark_mode')) ?>"><i class="bi bi-moon-stars"></i></button>
        <div class="btn-group btn-group-sm" role="group" aria-label="<?= e(__('common.language')) ?>">
          <?php foreach (\App\Core\Config::get('locales') as $code => $label): ?><a class="btn btn-<?= Lang::locale() === $code ? 'primary' : 'outline-secondary' ?>" href="<?= e(url('/lang/' . $code)) ?>"><?= e($label) ?></a><?php endforeach; ?>
        </div>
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
