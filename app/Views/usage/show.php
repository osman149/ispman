<div class="page-head">
  <h1><?= e(__('usage.connection')) ?> — <code><?= e($c['username']) ?></code></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/customers/' . $c['customer_id'])) ?>"><?= e(__('common.back')) ?></a>
    <?php if (can('usage.manage')): ?>
      <form method="post" action="<?= e(url('/usage/' . $c['id'] . '/reconcile')) ?>" data-confirm="<?= e(__('usage.reconfirm')) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-primary"><?= e(__('usage.reconcile_now')) ?></button></form>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('common.customer')) ?></div><div class="fw-semibold"><?= e($c['full_name']) ?> <span class="text-muted small"><?= e($c['customer_code']) ?></span></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('nav.routers')) ?></div><div class="fw-semibold"><?= e($c['router_name'] ?? '-') ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('usage.cycle')) ?></div><div class="fw-semibold"><?= e($usage['cycle_start']) ?> — <?= e($usage['cycle_end'] ?? '—') ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('usage.auto_suspend')) ?></div><div class="fw-semibold"><?= e((int) $c['auto_suspend'] === 1 ? __('common.enabled') : __('common.disabled')) ?></div></div></div></div>
</div>

<div class="row g-3">
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('usage.used_mb')) ?></div><div class="fs-3 fw-semibold"><?= e(num($usage['used_mb'])) ?> MB</div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('usage.quota_mb')) ?></div><div class="fs-3 fw-semibold"><?= (int) $usage['quota_mb'] ? e(num($usage['quota_mb'])) . ' MB' : '<span class="text-muted">—</span>' ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('usage.usage_status')) ?></div><div class="fw-semibold">
    <?php if ((int) $usage['quota_exceeded'] === 1): ?><span class="badge text-bg-danger"><?= e(__('usage.exceeded')) ?></span>
    <?php else: ?><span class="badge text-bg-success"><?= e(__('usage.within_quota')) ?></span><?php endif; ?>
  </div></div></div></div>
</div>

<div class="card mb-3"><div class="card-header"><?= e(__('usage.session_history')) ?></div><div class="card-body p-0">
  <?php if ($history): ?>
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th><?= e(__('common.when')) ?></th><th><?= e(__('usage.ended')) ?></th><th class="text-end"><?= e(__('usage.bytes_in')) ?></th><th class="text-end"><?= e(__('usage.bytes_out')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($history as $h): ?>
          <tr>
            <td class="small text-muted"><?= e(fmt_datetime($h['started_at'])) ?></td>
            <td class="small text-muted"><?= e($h['ended_at'] ? fmt_datetime($h['ended_at']) : '—') ?></td>
            <td class="text-end"><?= e(num((int) $h['bytes_in'])) ?></td>
            <td class="text-end"><?= e(num((int) $h['bytes_out'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <div class="p-3 text-center text-muted"><?= e(__('usage.no_history')) ?></div>
  <?php endif; ?>
</div></div>
