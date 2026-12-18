<?php $stats = $stats ?? []; $routers = $routers ?? []; ?>
<div class="row g-4 mb-4">
  <div class="col-xl-3 col-md-6">
    <div class="card card-direct bg-primary text-white h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div>
            <h6 class="text-opacity-75"><?= __('net.total_routers') ?></h6>
            <h3 class="mb-0"><?= e($stats['total_routers'] ?? 0) ?></h3>
          </div>
          <div class="align-self-end"><i class="bi bi-router fs-4 opacity-50"></i></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card card-direct bg-success text-white h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div>
            <h6 class="text-opacity-75"><?= __('net.online_routers') ?></h6>
            <h3 class="mb-0"><?= e($stats['online_routers'] ?? 0) ?></h3>
          </div>
          <div class="align-self-end"><i class="bi bi-wifi-2 fs-4 opacity-50"></i></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card card-direct bg-warning text-white h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div>
            <h6 class="text-opacity-75"><?= __('net.offline_routers') ?></h6>
            <h3 class="mb-0"><?= e($stats['offline_routers'] ?? 0) ?></h3>
          </div>
          <div class="align-self-end"><i class="bi bi-wifi-off fs-4 opacity-50"></i></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card card-direct bg-info text-white h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <div>
            <h6 class="text-opacity-75"><?= __('net.degraded_routers') ?></h6>
            <h3 class="mb-0"><?= e($stats['degraded_routers'] ?? 0) ?></h3>
          </div>
          <div class="align-self-end"><i class="bi bi-exclamation-triangle fs-4 opacity-50"></i></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-xl-3 col-md-6">
    <div class="card card-direct h-100">
      <div class="card-body">
        <h6 class="text-muted small text-uppercase mb-3"><?= __('net.total_pppoe') ?></h6>
        <h2 class="mb-1"><?= e($stats['total_pppoe'] ?? 0) ?></h2>
        <p class="text-small text-muted"><?= __('net.active') ?>: <strong><?= e($stats['active_pppoe'] ?? 0) ?></strong></p>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card card-direct h-100">
      <div class="card-body">
        <h6 class="text-muted small text-uppercase mb-3"><?= __('net.total_hotspot') ?></h6>
        <h2 class="mb-1"><?= e($stats['total_hotspot'] ?? 0) ?></h2>
        <p class="text-small text-muted"><?= __('net.active') ?>: <strong><?= e($stats['active_hotspot'] ?? 0) ?></strong></p>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card card-direct h-100">
      <div class="card-body">
        <h6 class="text-muted small text-uppercase mb-3"><?= __('net.suspended') ?></h6>
        <h2 class="mb-1 text-danger"><?= e($stats['suspended'] ?? 0) ?></h2>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card card-direct h-100">
      <div class="card-body">
        <h6 class="text-muted small text-uppercase mb-3"><?= __('net.pending_jobs') ?></h6>
        <h2 class="mb-1 text-warning"><?= e($stats['pending_jobs'] ?? 0) ?></h2>
        <p class="text-small text-muted"><?= __('net.failed_jobs') ?>: <strong class="text-danger"><?= e($stats['failed_jobs'] ?? 0) ?></strong></p>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card card-direct h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="h5 mb-0"><i class="bi bi-router me-2"></i><?= __('net.router_status') ?></span>
        <button class="btn btn-sm btn-outline-primary" onclick="loadLiveStats()"><i class="bi bi-arrow-clockwise me-1"></i><?= __('common.refresh') ?></button>
      </div>
      <div class="table-responsive p-3" id="routerStatsTable">
        <table class="table table-hover table-sm align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th><?= __('common.router') ?></th>
              <th><?= __('common.location') ?></th>
              <th class="text-center"><?= __('common.status') ?></th>
              <th class="text-center"><?= __('net.active_connections') ?></th>
              <th class="text-end"><?= __('net.cpu_load') ?></th>
              <th class="text-end"><?= __('net.memory') ?></th>
              <th class="text-end"><?= __('net.uptime') ?></th>
              <th class="text-end"><?= __('common.last_seen') ?></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($routers as $r): ?>
            <tr>
              <td><?= e($r['name']) ?></td>
              <td class="text-muted small"><?= e($r['location'] ?? '—') ?></td>
              <td class="text-center">
                <span class="status-badge badge text-bg-<?= $r['status'] === 'online' ? 'success' : ($r['status'] === 'offline' ? 'danger' : 'warning') ?>">
                  <?= e(__('status.' . $r['status'])) ?>
                </span>
              </td>
              <td class="text-center"><?= e($r['active_connections'] ?? 0) ?></td>
              <td class="text-end" id="cpu-<?= (int) $r['id'] ?>"><?= e($stats['avg_cpu'] ?? '—') ?>%</td>
              <td class="text-end" id="mem-<?= (int) $r['id'] ?>">— MB</td>
              <td class="text-end" id="up-<?= (int) $r['id'] ?>">—</td>
              <td class="text-end small" id="seen-<?= (int) $r['id'] ?>"><?= e($r['last_seen_at'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card card-direct h-100">
      <div class="card-header"><span class="h5 mb-0"><i class="bi bi-lightning-charge me-2"></i><?= __('net.quick_actions') ?></span></div>
      <div class="card-body">
        <a class="btn btn-primary w-100 mb-2" href="<?= e(url('/direct/routers/create')) ?>"><i class="bi bi-plus-lg me-2"></i><?= __('routers.add') ?></a>
        <a class="btn btn-outline-primary w-100 mb-2" href="<?= e(url('/direct/pppoe/create')) ?>"><i class="bi bi-person-plus me-2"></i><?= __('net.add_pppoe') ?></a>
        <a class="btn btn-outline-primary w-100 mb-2" href="<?= e(url('/direct/hotspot/create')) ?>"><i class="bi bi-wifi me-2"></i><?= __('net.add_hotspot') ?></a>
        <hr>
        <a class="btn btn-outline-secondary w-100 mb-2" href="<?= e(url('/direct/jobs')) ?>"><i class="bi bi-list-task me-2"></i><?= __('net.job_queue') ?></a>
        <a class="btn btn-outline-secondary w-100 mb-2" href="<?= e(url('/direct/reconcile')) ?>"><i class="bi bi-arrow-repeat me-2"></i><?= __('net.reconciliation') ?></a>
        <a class="btn btn-outline-secondary w-100" href="<?= e(url('/direct/diagnostic')) ?>"><i class="bi bi-patch-check me-2"></i><?= __('net.diagnostic') ?></a>
      </div>
    </div>
  </div>
</div>

<script>
function loadLiveStats() {
  fetch('<?= e(url('/direct/dashboard/live')) ?>', {
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  })
  .then(r => r.json())
  .then(d => { console.log('live stats', d); })
  .catch(() => {});
}
</script>
