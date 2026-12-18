<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('net.dashboard'), 'url' => '/direct/dashboard'],
  ['label' => __('net.reconciliation'), 'url' => null],
]]) ?>
<?php $routers = $routers ?? []; $reports = $reports ?? []; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <h2 class="h4 mb-0"><i class="bi bi-arrow-repeat me-2"></i><?= __('net.reconciliation') ?></h2>
    <p class="text-muted small mb-0"><?= __('net.reconciliation_desc') ?></p>
  </div>
</div>

<div class="row g-4">
  <?php foreach ($routers as $idx => $router): ?>
    <?php $report = $reports[$idx] ?? ['missing_on_router' => [], 'extra_on_router' => [], 'matched' => [], 'summary' => '']; ?>
    <div class="col-md-6">
      <div class="card card-direct h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span class="h5 mb-0"><?= e($router['name']) ?></span>
          <button class="btn btn-sm btn-outline-primary" onclick="runReconcile(<?= (int) $router['id'] ?>)"><i class="bi bi-arrow-repeat me-1"></i><?= __('common.run') ?></button>
        </div>
        <div class="card-body">
          <div class="row g-3 mb-3">
            <div class="col-6">
              <div class="small text-muted text-uppercase"><?= __('net.matched_on_router') ?></div>
              <div class="h3 text-success"><?= e(count($report['matched'] ?? [])) ?></div>
            </div>
            <div class="col-6">
              <div class="small text-muted text-uppercase"><?= __('net.missing_on_router') ?></div>
              <div class="h3 text-danger"><?= e(count($report['missing_on_router'] ?? [])) ?></div>
            </div>
            <div class="col-6">
              <div class="small text-muted text-uppercase"><?= __('net.extra_on_router') ?></div>
              <div class="h3 text-warning"><?= e(count($report['extra_on_router'] ?? [])) ?></div>
            </div>
          </div>
          <?php if (!empty($report['missing_on_router'])): ?>
            <div class="mb-3">
              <h6 class="text-danger small text-uppercase mb-2"><i class="bi bi-x-circle me-1"></i><?= __('net.missing_on_router_title') ?></h6>
              <ul class="list-unstyled small">
                <?php foreach (array_slice($report['missing_on_router'], 0, 10) as $m): ?>
                  <li><?= e($m['username'] ?? $m) ?> <span class="text-muted">(<?= e($m['auth_type'] ?? 'pppoe') ?>)</span></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
          <?php if (!empty($report['extra_on_router'])): ?>
            <div class="mb-3">
              <h6 class="text-warning small text-uppercase mb-2"><i class="bi bi-plus-circle me-1"></i><?= __('net.extra_on_router_title') ?></h6>
              <ul class="list-unstyled small">
                <?php foreach (array_slice($report['extra_on_router'], 0, 10) as $m): ?>
                  <li><?= e($m['username'] ?? $m) ?> <span class="text-muted">(<?= e($m['auth_type'] ?? 'pppoe') ?>)</span></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
          <?php if (empty($report['missing_on_router']) && empty($report['extra_on_router'])): ?>
            <div class="alert alert-success small"><?= __('net.no_differences') ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if ($routers === []): ?>
    <div class="col-12">
      <div class="alert alert-info"><?= __('net.no_routers') ?></div>
    </div>
  <?php endif; ?>
</div>

<script>
function runReconcile(id) {
  if (!confirm('<?= __('net.confirm_reconcile') ?>')) return;
  fetch('<?= e(url('/direct/reconcile/')) ?>' + id + '/run', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  }).then(() => location.reload());
}
</script>