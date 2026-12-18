<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('net.dashboard'), 'url' => '/direct/dashboard'],
  ['label' => __('routers.index'), 'url' => '/direct/routers'],
  ['label' => $router['name'] ?? '', 'url' => null],
]]) ?>
<?php $router = $router ?? []; $health = $health ?? []; $conns = $active_connections ?? 0; $jobs = $recent_jobs ?? []; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <h2 class="h4 mb-0"><?= e($router['name']) ?></h2>
    <p class="text-muted small mb-0"><?= e($router['lan_host']) ?>:<?= e($router['api_port']) ?> · <?= e($router['location'] ?? '—') ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-sm btn-primary" href="<?= e(url('/direct/routers/' . $router['id'] . '/edit')) ?>"><i class="bi bi-pencil me-1"></i><?= __('common.edit') ?></a>
    <button class="btn btn-sm btn-outline-info" onclick="testRouter(<?= (int) $router['id'] ?>)"><i class="bi bi-patch-check me-1"></i><?= __('routers.test') ?></button>
    <button class="btn btn-sm btn-outline-secondary" onclick="checkHealth(<?= (int) $router['id'] ?>)"><i class="bi bi-heart-pulse me-1"></i><?= __('net.health_check') ?></button>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-4">
    <div class="card card-direct h-100">
      <div class="card-header"><span class="h6 mb-0"><?= __('common.identity') ?></span></div>
      <div class="card-body">
        <table class="table table-borderless table-sm">
          <tr><th style="width:40%"><?= __('common.name') ?></th><td><?= e($router['name']) ?></td></tr>
          <tr><th><?= __('common.location') ?></th><td><?= e($router['location'] ?? '—') ?></td></tr>
          <tr><th><?= __('common.host') ?></th><td><code><?= e($router['lan_host']) ?>:<?= e($router['api_port']) ?></code></td></tr>
          <tr><th><?= __('net.ros_version') ?></th><td><?= e($router['ros_version']) ?></td></tr>
          <tr><th><?= __('net.api_ssl') ?></th><td><span class="badge text-bg-<?= (int) $router['api_ssl'] ? 'success' : 'secondary' ?>"><?= (int) $router['api_ssl'] ? __('common.yes') : __('common.no') ?></span></td></tr>
          <tr><th><?= __('net.direct_api') ?></th><td><span class="badge text-bg-<?= (int) $router['direct_api_enabled'] ? 'success' : 'secondary' ?>"><?= (int) $router['direct_api_enabled'] ? __('common.enabled') : __('common.disabled') ?></span></td></tr>
          <tr><th><?= __('net.integration_tested') ?></th><td><?= $router['integration_tested_at'] ? e($router['integration_tested_at']) : '<span class="text-muted">—</span>' ?></td></tr>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-direct h-100">
      <div class="card-header"><span class="h6 mb-0"><?= __('common.status') ?></span></div>
      <div class="card-body">
        <table class="table table-borderless table-sm">
          <tr><th style="width:40%"><?= __('common.status') ?></th><td><span class="badge text-bg-<?= $router['status'] === 'online' ? 'success' : ($router['status'] === 'offline' ? 'danger' : 'warning') ?>"><?= e(__('status.' . $router['status'])) ?></span></td></tr>
          <tr><th><?= __('common.last_seen') ?></th><td><?= e($router['last_seen_at'] ?? '—') ?></td></tr>
          <tr><th><?= __('net.active_connections') ?></th><td><strong><?= e($conns) ?></strong></td></tr>
          <?php if ($health): ?>
            <tr><th><?= __('net.cpu_load') ?></th><td><?= e($health['cpu_load']) ?>%</td></tr>
            <tr><th><?= __('net.memory') ?></th><td><?= e($health['free_memory_mb']) ?> MB</td></tr>
            <tr><th><?= __('net.uptime') ?></th><td><?= e($health['uptime_seconds'] ?? 0) ?> s</td></tr>
          <?php endif; ?>
          <?php if ($router['direct_api_error']): ?>
            <tr><th><?= __('common.last_error') ?></th><td class="text-danger small"><?= e($router['direct_api_error']) ?></td></tr>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-direct h-100">
      <div class="card-header"><span class="h6 mb-0"><?= __('net.actions') ?></span></div>
      <div class="card-body d-grid gap-2">
        <a class="btn btn-outline-primary w-100" href="<?= e(url('/direct/pppoe?router_id=' . $router['id'])) ?>"><i class="bi bi-people-fill me-1"></i><?= __('net.pppoe_subscribers') ?></a>
        <a class="btn btn-outline-primary w-100" href="<?= e(url('/direct/hotspot?router_id=' . $router['id'])) ?>"><i class="bi bi-wifi me-1"></i><?= __('net.hotspot_subscribers') ?></a>
        <a class="btn btn-outline-secondary w-100" href="<?= e(url('/direct/jobs?router_id=' . $router['id'])) ?>"><i class="bi bi-list-task me-1"></i><?= __('net.job_queue') ?></a>
        <button class="btn btn-outline-info w-100" onclick="testRouter(<?= (int) $router['id'] ?>)"><i class="bi bi-patch-check me-1"></i><?= __('routers.test_connection') ?></button>
        <button class="btn btn-outline-secondary w-100" onclick="checkHealth(<?= (int) $router['id'] ?>)"><i class="bi bi-heart-pulse me-1"></i><?= __('net.check_health') ?></button>
      </div>
    </div>
  </div>
</div>

<div class="card card-direct">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span class="h5 mb-0"><i class="bi bi-clock-history me-2"></i><?= __('net.recent_jobs') ?></span>
    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/direct/jobs?router_id=' . $router['id'])) ?>"><?= __('common.view_all') ?></a>
  </div>
  <div class="table-responsive p-0">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th><?= __('common.job_type') ?></th><th class="text-center"><?= __('common.status') ?></th><th class="text-end small"><?= __('common.created_at') ?></th></tr>
      </thead>
      <tbody>
      <?php foreach ($jobs as $j): ?>
        <tr>
          <td><?= e($j['job_type']) ?></td>
          <td class="text-center"><span class="badge text-bg-<?= $j['status'] === 'succeeded' ? 'success' : ($j['status'] === 'failed' || $j['status'] === 'dead' ? 'danger' : 'warning') ?>"><?= e($j['status']) ?></span></td>
          <td class="text-end small"><?= e($j['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($jobs === []): ?>
        <tr><td colspan="3" class="text-center text-muted py-3"><?= __('common.no_records') ?></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function testRouter(id) {
  if (!confirm('<?= __('routers.confirm_test') ?>')) return;
  fetch('<?= e(url('/direct/routers/')) ?>' + id + '/test', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  }).then(() => location.reload());
}
function checkHealth(id) {
  if (!confirm('<?= __('routers.confirm_health') ?>')) return;
  fetch('<?= e(url('/direct/routers/')) ?>' + id + '/health', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  }).then(() => location.reload());
}
</script>
