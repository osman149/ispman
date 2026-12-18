<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('net.dashboard'), 'url' => '/direct/dashboard'],
  ['label' => __('net.diagnostic'), 'url' => null],
]]) ?>
<?php $results = $results ?? []; $all_pass = $all_pass ?? false; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <h2 class="h4 mb-0"><i class="bi bi-patch-check me-2"></i><?= __('net.diagnostic') ?></h2>
    <p class="text-muted small mb-0"><?= __('net.diagnostic_desc') ?></p>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card card-direct">
      <div class="card-header"><span class="h5 mb-0"><i class="bi bi-terminal me-2"></i><?= __('net.system_checks') ?></span></div>
      <div class="table-responsive p-0">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr><th><?= __('common.check') ?></th><th class="text-center"><?= __('common.status') ?></th><th><?= __('net.detail') ?></th><th class="text-end"><?= __('net.required') ?></th></tr>
          </thead>
          <tbody>
          <?php foreach ($results as $k => $r): ?>
            <?php $badge = $r['status'] === 'pass' ? 'success' : ($r['status'] === 'warn' ? 'warning' : 'danger'); ?>
            <tr>
              <td><?= e($r['name']) ?></td>
              <td class="text-center"><span class="badge text-bg-<?= $badge ?>"><?= e(__('status.' . $r['status'])) ?></span></td>
              <td><?= e($r['detail']) ?></td>
              <td class="text-end small text-muted"><?= e($r['required']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card card-direct mt-4">
      <div class="card-header"><span class="h5 mb-0"><i class="bi bi-router me-2"></i><?= __('net.router_reachability') ?></span></div>
      <div class="card-body">
        <?php if (isset($results['routers_reachable']['detail']) && is_array($results['routers_reachable']['detail'])): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr><th><?= __('common.router') ?></th><th><?= __('common.host') ?></th><th class="text-center"><?= __('net.reachable') ?></th><th class="text-end"><?= __('net.error') ?></th></tr>
              </thead>
              <tbody>
              <?php foreach ($results['routers_reachable']['detail'] as $rr): ?>
                <tr>
                  <td><?= e($rr['router']) ?></td>
                  <td><?= e($rr['host']) ?></td>
                  <td class="text-center"><span class="badge text-bg-<?= $rr['reachable'] ? 'success' : 'danger' ?>"><?= $rr['reachable'] ? __('common.yes') : __('common.no') ?></span></td>
                  <td class="text-end small text-muted"><?= e($rr['error'] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="text-muted small"><?= __('net.no_routers_configured') ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card card-direct mt-4">
      <div class="card-header"><span class="h5 mb-0"><i class="bi bi-gear me-2"></i><?= __('net.test_specific_router') ?></span></div>
      <div class="card-body">
        <form id="formTestRouter" class="row g-3">
          <div class="col-md-4">
            <label class="form-label"><?= __('common.host') ?></label>
            <input type="text" name="host" class="form-control" placeholder="192.168.1.1" required>
          </div>
          <div class="col-md-3">
            <label class="form-label"><?= __('common.port') ?></label>
            <input type="number" name="port" class="form-control" value="8729" min="1" max="65535" required>
          </div>
          <div class="col-md-3">
            <label class="form-label"><?= __('net.timeout_seconds') ?></label>
            <input type="number" name="timeout" class="form-control" value="5" min="1" required>
          </div>
          <div class="col-md-2 d-grid align-items-end">
            <button class="btn btn-primary" type="button" onclick="testRouterHost()"><i class="bi bi-search me-1"></i><?= __('common.test') ?></button>
          </div>
        </form>
        <div class="mt-3" id="testResult" style="display:none;"></div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card card-direct h-100">
      <div class="card-header"><span class="h5 mb-0"><i class="bi bi-info-circle me-2"></i><?= __('net.overall_status') ?></span></div>
      <div class="card-body text-center py-4">
        <div class="display-4 mb-2">
          <span class="badge text-bg-<?= $all_pass ? 'success' : 'danger' ?> fs-3">
            <?= $all_pass ? __('status.passed') : __('status.failed') ?>
          </span>
        </div>
        <p class="text-muted small">
          <?= $all_pass ? __('net.all_checks_passed') : __('net.some_checks_failed') ?>
        </p>
        <hr>
        <h6 class="text-muted small text-uppercase"><?= __('net.cron_commands') ?></h6>
        <div class="text-start small font-monospace bg-light p-2 rounded">
          <div class="mb-1">* * * * * php cron/process_network_jobs.php</div>
          <div class="mb-1">*/2 * * * * php cron/router_health_check.php</div>
          <div class="mb-1">*/2 * * * * php cron/sync_pppoe_sessions.php</div>
          <div class="mb-1">0 2 * * * php cron/reconcile_network.php</div>
          <div class="mb-1">*/10 * * * * php cron/billing_suspension.php</div>
          <div class="mb-1">*/10 * * * * php cron/billing_reactivation.php</div>
          <div class="mb-1">0 3 * * * php cron/cleanup_network_logs.php</div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function testRouterHost() {
  const form = document.getElementById('formTestRouter');
  const fd = new FormData(form);
  const res = document.getElementById('testResult');
  res.style.display = 'none';
  res.innerHTML = '';
  fetch('<?= e(url('/direct/diagnostic/test-router')) ?>', {
    method: 'POST',
    headers: {
      'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: new URLSearchParams(fd)
  })
  .then(r => r.json())
  .then(d => {
    res.style.display = 'block';
    res.className = 'alert alert-' + (d.ok ? 'success' : 'danger');
    res.innerHTML = '<strong>' + e(d.host) + ':' + d.port + '</strong> ' +
      (d.ok ? __('net.reachable') : __('net.unreachable')) +
      (d.latency_ms ? ' <span class="badge text-bg-secondary ms-2">' + d.latency_ms + ' ms</span>' : '') +
      (d.error ? ' <br><small class="text-danger">' + e(d.error) + '</small>' : '');
  })
  .catch(() => {
    res.style.display = 'block';
    res.className = 'alert alert-danger';
    res.innerHTML = '<?= __('net.test_error') ?>';
  });
}
function e(s) { return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
</script>