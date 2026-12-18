<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('net.dashboard'), 'url' => '/direct/dashboard'],
  ['label' => __('net.job_queue'), 'url' => null],
]]) ?>
<?php $jobs = $jobs ?? []; $filters = $filters ?? []; $routers = $routers ?? []; $types = $types ?? []; $rows = $jobs['rows'] ?? []; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <h2 class="h4 mb-0"><i class="bi bi-list-task me-2"></i><?= __('net.job_queue') ?></h2>
    <p class="text-muted small mb-0"><?= __('net.job_queue_desc') ?></p>
  </div>
  <button class="btn btn-primary" id="btnProcessJobs"><i class="bi bi-play me-1"></i><?= __('net.process_now') ?></button>
</div>

<form method="get" class="card card-direct p-3 mb-4">
  <div class="row g-3 align-items-end">
    <div class="col-md-2">
      <label class="form-label visually-hidden"><?= __('common.status') ?></label>
      <select name="status" class="form-select">
        <option value=""><?= __('common.all_status') ?></option>
        <option value="queued" <?= ($filters['status'] ?? '') === 'queued' ? 'selected' : '' ?>><?= __('status.queued') ?></option>
        <option value="succeeded" <?= ($filters['status'] ?? '') === 'succeeded' ? 'selected' : '' ?>><?= __('status.succeeded') ?></option>
        <option value="failed" <?= ($filters['status'] ?? '') === 'failed' ? 'selected' : '' ?>><?= __('status.failed') ?></option>
        <option value="dead" <?= ($filters['status'] ?? '') === 'dead' ? 'selected' : '' ?>><?= __('status.dead') ?></option>
        <option value="cancelled" <?= ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>><?= __('status.cancelled') ?></option>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label visually-hidden"><?= __('common.job_type') ?></label>
      <select name="type" class="form-select">
        <option value=""><?= __('common.all_types') ?></option>
        <?php foreach ($types as $t): ?>
          <option value="<?= e($t) ?>" <?= ($filters['type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label visually-hidden"><?= __('common.router') ?></label>
      <select name="router_id" class="form-select">
        <option value=""><?= __('common.all_routers') ?></option>
        <?php foreach ($routers as $r): ?>
          <option value="<?= (int) $r['id'] ?>" <?= ($filters['router_id'] ?? '') == (int) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-grid">
      <button class="btn btn-primary"><?= __('common.filter') ?></button>
    </div>
    <div class="col-md-1 d-grid">
      <a class="btn btn-outline-secondary" href="<?= e(url('/direct/jobs')) ?>"><?= __('common.reset') ?></a>
    </div>
  </div>
</form>

<div class="card card-direct">
  <div class="table-responsive p-0">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th class="text-center">#</th>
          <th><?= __('common.router') ?></th>
          <th><?= __('common.job_type') ?></th>
          <th class="text-center"><?= __('common.status') ?></th>
          <th class="text-center"><?= __('net.attempts') ?></th>
          <th class="text-end"><?= __('common.created_at') ?></th>
          <th class="text-end"><?= __('net.finished_at') ?></th>
          <th class="text-end"><?= __('common.actions') ?></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $j): ?>
        <tr>
          <td class="text-center"><?= e($j['id'] ?? 0) ?></td>
          <td><?= e($j['router_name'] ?? '—') ?></td>
          <td><?= e($j['job_type'] ?? '') ?></td>
          <td class="text-center"><span class="badge text-bg-<?= ['succeeded' => 'success', 'failed' => 'danger', 'dead' => 'danger', 'queued' => 'info', 'leased' => 'warning', 'cancelled' => 'secondary'][$j['status'] ?? ''] ?? 'secondary' ?>"><?= e(__('status.' . ($j['status'] ?? ''))) ?></span></td>
          <td class="text-center"><?= e($j['attempts'] ?? 0) ?></td>
          <td class="text-end small"><?= e($j['created_at'] ?? '—') ?></td>
          <td class="text-end small"><?= e($j['finished_at'] ?? '—') ?></td>
          <td class="text-end">
            <?php if (in_array($j['status'] ?? '', ['failed', 'dead'], true)): ?>
              <button class="btn btn-sm btn-outline-success" onclick="retryJob(<?= (int) ($j['id'] ?? 0) ?>)"><i class="bi bi-arrow-repeat me-1"></i><?= __('common.retry') ?></button>
              <button class="btn btn-sm btn-outline-danger" onclick="cancelJob(<?= (int) ($j['id'] ?? 0) ?>)"><i class="bi bi-x-circle me-1"></i><?= __('common.cancel') ?></button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8" class="text-center text-muted py-3"><?= __('common.no_records') ?></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (!empty($jobs)): ?>
<div class="text-center mt-3">
  <?= \App\Core\View::partial('partials/pagination', ['result' => $jobs]) ?>
</div>
<?php endif; ?>

<script>
function retryJob(id) {
  if (!confirm('<?= __('net.confirm_retry') ?>')) return;
  fetch('<?= e(url('/direct/jobs/')) ?>' + id + '/retry', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  }).then(() => location.reload());
}
function cancelJob(id) {
  if (!confirm('<?= __('net.confirm_cancel') ?>')) return;
  fetch('<?= e(url('/direct/jobs/')) ?>' + id + '/cancel', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  }).then(() => location.reload());
}
document.getElementById('btnProcessJobs').addEventListener('click', function() {
  const btn = this;
  const orig = btn.textContent;
  btn.disabled = true;
  btn.innerHTML = '<i class="bi bi-arrow-repeat spin me-1"></i><?= __('net.processing') ?>';
  fetch('<?= e(url('/direct/jobs/process')) ?>', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content, 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(r => r.json())
  .then(d => {
    btn.disabled = false;
    btn.innerHTML = orig;
    alert('<?= __('net.processed_jobs', ['n' => 0]) ?>');
    location.reload();
  })
  .catch(() => {
    btn.disabled = false;
    btn.innerHTML = orig;
  });
});
</script>