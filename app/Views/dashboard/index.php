<?php $charts = true; ?>
<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => null],
]]) ?>
<div class="page-head">
  <h1><?= e(__('nav.dashboard')) ?></h1>
  <div class="d-flex gap-2">
    <?php if (can('customers.create')): ?><a class="btn btn-primary" href="<?= e(url('/customers/create')) ?>"><i class="bi bi-person-plus me-1"></i><?= e(__('customers.add')) ?></a><?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= e(url('/network')) ?>"><i class="bi bi-activity me-1"></i><?= e(__('nav.network')) ?></a>
  </div>
</div>

<!-- KPI Row -->
<div class="row g-3 mb-3">
  <?php include 'components/stat-card.php'; ?>
  <?php
  $statProps = [
    ['value' => num($total), 'label' => __('dashboard.total_customers'), 'icon' => 'bi-people', 'color' => 'navy', 'href' => '/customers'],
    ['value' => num($active), 'label' => __('dashboard.active'), 'icon' => 'bi-person-check-fill', 'color' => 'teal', 'href' => '/customers?status=active'],
    ['value' => num($suspended), 'label' => __('dashboard.suspended'), 'icon' => 'bi-person-dash-fill', 'color' => 'amber', 'href' => '/customers?status=suspended'],
    ['value' => num($disconnected), 'label' => __('status.disconnected'), 'icon' => 'bi-person-x-fill', 'color' => 'rose', 'href' => '/customers?status=disconnected'],
    ['value' => money($collectedToday), 'label' => __('dashboard.collected_today'), 'icon' => 'bi-currency-taka', 'color' => 'slate', 'href' => '/payments?date=today'],
    ['value' => money($collectedThisMonth), 'label' => __('dashboard.collected'), 'icon' => 'bi-cash-stack', 'color' => 'blue', 'href' => '/payments?month=this'],
    ['value' => money($outstanding), 'label' => __('dashboard.outstanding'), 'icon' => 'bi-credit-card-2-front-fill', 'color' => 'teal', 'href' => '/invoices?status=unpaid'],
    ['value' => money($overdue), 'label' => __('dashboard.overdue'), 'icon' => 'bi-calendar-x-fill', 'color' => 'rose', 'href' => '/invoices?status=overdue'],
    ['value' => money($netProfit), 'label' => __('dashboard.net_profit'), 'icon' => 'bi-graph-up-arrow', 'color' => 'slate'],
    ['value' => num($onlineSessions), 'label' => __('net.sessions'), 'icon' => 'bi-ethernet', 'color' => 'blue', 'href' => '/network/sessions'],
    ['value' => num($upcomingRenewals), 'label' => __('dashboard.upcoming_renewals'), 'icon' => 'bi-calendar-event', 'color' => 'teal', 'href' => '/invoices?upcoming=1'],
  ];
  foreach ($statProps as $props): ?>
    <div class="col-6 col-xl-2">
      <?php extract($props); include 'components/stat-card.php'; ?>
    </div>
  <?php endforeach; ?>
</div>

<!-- Second KPI row (compact) -->
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="kpi navy"><div class="v"><?= e(num($pendingTickets)) ?></div><div class="l"><?= e(__('dashboard.pending_tickets')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi amber"><div class="v"><?= e(num($urgentTickets)) ?></div><div class="l"><?= e(__('dashboard.urgent_tickets')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi slate"><div class="v"><?= e(num($unsynced)) ?></div><div class="l"><?= e(__('dashboard.unsynced')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi slate"><div class="v"><?= e(num($openJobs)) ?><?= $deadJobs ? ' <small class="fs-6 text-danger">+' . e(num($deadJobs)) . ' ' . e(__('net.dead_jobs')) . '</small>' : '' ?></div><div class="l"><?= e(__('dashboard.open_jobs')) ?></div></div></div>
</div>

<!-- Charts Row -->
<div class="row g-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center"><?= e(__('dashboard.new_customers')) ?><span class="badge text-bg-primary rounded-pill"><?= e(num($newThisMonth)) ?></span></div><div class="card-body"><canvas id="chNew" height="130" aria-label="<?= e(__('dashboard.new_customers')) ?>"></canvas></div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header"><?= e(__('dashboard.monthly_revenue')) ?></div><div class="card-body"><canvas id="chRev" height="130" aria-label="<?= e(__('dashboard.monthly_revenue')) ?>"></canvas></div></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header"><?= e(__('dashboard.by_package')) ?></div><div class="card-body d-flex align-items-center justify-content-center">
    <?php if ($pkgData): ?><canvas id="chPkg" height="220"></canvas><?php else: ?><span class="text-muted"><?= e(__('dashboard.empty_chart')) ?></span><?php endif; ?></div></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header"><?= e(__('dashboard.routers')) ?></div><div class="card-body">
    <?php if (!$routers): ?><span class="text-muted"><?= e(__('dashboard.no_routers')) ?></span><?php endif; ?>
    <?php foreach ($routers as $st => $n): ?><div class="d-flex justify-content-between py-1"><?= status_badge((string) $st) ?><strong><?= e(num($n)) ?></strong></div><?php endforeach; ?></div></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header"><?= e(__('dashboard.network_health')) ?></div><div class="card-body">
    <div class="d-flex justify-content-between py-2 border-bottom"><span><?= e(__('net.online_routers')) ?></span><span class="fw-medium text-success"><?= e(num((int) ($routers['online'] ?? 0))) ?></span></div>
    <div class="d-flex justify-content-between py-2 border-bottom"><span><?= e(__('net.offline_routers')) ?></span><span class="fw-medium text-danger"><?= e(num((int) ($routers['offline'] ?? 0))) ?></span></div>
    <div class="d-flex justify-content-between py-2"><span><?= e(__('net.degraded_routers')) ?></span><span class="fw-medium text-warning"><?= e(num((int) ($routers['degraded'] ?? 0))) ?></span></div>
  </div></div></div>
</div>

<!-- Recent activity + Upcoming renewals -->
<div class="row g-3">
  <?php if ($recent): ?><div class="col-lg-7"><div class="card h-100"><div class="card-header"><?= e(__('dashboard.recent')) ?></div>
    <ul class="list-group list-group-flush"><?php foreach ($recent as $r): ?><li class="list-group-item d-flex justify-content-between"><span><code><?= e($r['action']) ?></code> <?= $r['name'] ? '· ' . e($r['name']) : '' ?></span><small class="text-muted"><?= e(fmt_datetime(substr($r['created_at'], 0, 19))) ?></small></li><?php endforeach; ?></ul></div></div><?php endif; ?>
  <div class="col-lg-5"><div class="card h-100"><div class="card-header"><?= e(__('dashboard.upcoming_renewals_label')) ?></div><div class="card-body">
    <div class="alert alert-warning border-0 bg-warning bg-opacity-10 p-3 mb-3">
      <strong><?= e(num($overdueCount)) ?></strong> <?= e(__('dashboard.overdue_invoices')) ?> · <?= e(money($overdue)) ?>
    </div>
    <p class="text-muted small mb-3"><?= e(__('dashboard.renewals_desc', ['n' => num($upcomingRenewals)])) ?></p>
    <a href="<?= e(url('/invoices')) ?>" class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-calendar-event me-1"></i><?= e(__('common.view_all')) ?></a>
  </div></div></div>
</div>

<?php ob_start(); ?>
<script>
const tealC='#0f9d9a', blueC='#1766c2', navyC='#0b2545', roseC='#c2410c', amberC='#d99a00';
new Chart(document.getElementById('chNew'),{type:'bar',data:{labels:<?= json_encode($monthLabels) ?>,datasets:[{label:'<?= e(__('dashboard.new_customers')) ?>',data:<?= json_encode($monthData) ?>,backgroundColor:blueC,borderRadius:4}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
new Chart(document.getElementById('chRev'),{type:'line',data:{labels:<?= json_encode($revLabels) ?>,datasets:[{label:'<?= e(__('dashboard.monthly_revenue')) ?>',data:<?= json_encode($revData) ?>,borderColor:blueC,backgroundColor:'rgba(23,102,194,0.1)',tension:0.3,fill:true,pointRadius:4,pointHoverRadius:6}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{callback:function(v){return ''+v}}}}}});
<?php if ($pkgData): ?>new Chart(document.getElementById('chPkg'),{type:'doughnut',data:{labels:<?= json_encode($pkgLabels, JSON_UNESCAPED_UNICODE) ?>,datasets:[{data:<?= json_encode($pkgData) ?>,backgroundColor:['#0b2545','#1766c2','#0f9d9a','#5aa9e6','#7fd1cf','#8aa0bd','#c9d6ea','#d99a00']}]},options:{plugins:{legend:{position:'bottom',labels:{font:{size:11}}}}}});<?php endif; ?>
</script>
<?php $scripts = ob_get_clean(); ?>
