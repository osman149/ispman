<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('net.dashboard'), 'url' => '/direct/dashboard'],
  ['label' => __('net.pppoe'), 'url' => null],
]]) ?>
<?php $connections = $connections ?? []; $filters = $filters ?? []; $routers = $routers ?? []; $rows = $connections['rows'] ?? []; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <h2 class="h4 mb-0"><i class="bi bi-people-fill me-2"></i><?= __('net.pppoe') ?></h2>
    <p class="text-muted small mb-0"><?= __('net.pppoe_desc') ?></p>
  </div>
  <a class="btn btn-primary" href="<?= e(url('/direct/pppoe/create')) ?>"><i class="bi bi-person-plus me-1"></i><?= __('net.add_pppoe') ?></a>
</div>

<form method="get" class="card card-direct p-3 mb-4">
  <div class="row g-3 align-items-end">
    <div class="col-md-3">
      <label class="form-label visually-hidden"><?= __('common.search') ?></label>
      <input type="text" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="<?= __('common.search') ?>">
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
    <div class="col-md-2">
      <label class="form-label visually-hidden"><?= __('common.status') ?></label>
      <select name="status" class="form-select">
        <option value=""><?= __('common.all_status') ?></option>
        <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>><?= __('status.active') ?></option>
        <option value="suspended" <?= ($filters['status'] ?? '') === 'suspended' ? 'selected' : '' ?>><?= __('status.suspended') ?></option>
        <option value="disabled" <?= ($filters['status'] ?? '') === 'disabled' ? 'selected' : '' ?>><?= __('status.disabled') ?></option>
        <option value="pending" <?= ($filters['status'] ?? '') === 'pending' ? 'selected' : '' ?>><?= __('status.pending') ?></option>
      </select>
    </div>
    <div class="col-md-2 d-grid">
      <button class="btn btn-primary"><?= __('common.filter') ?></button>
    </div>
    <div class="col-md-1 d-grid">
      <a class="btn btn-outline-secondary" href="<?= e(url('/direct/pppoe')) ?>"><?= __('common.reset') ?></a>
    </div>
  </div>
</form>

<div class="card card-direct">
  <div class="table-responsive p-0">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th><?= __('common.username') ?></th>
          <th><?= __('common.customer') ?></th>
          <th><?= __('common.router') ?></th>
          <th><?= __('common.package') ?></th>
          <th class="text-center"><?= __('common.status') ?></th>
          <th class="text-center"><?= __('net.provision') ?></th>
          <th class="text-center"><?= __('net.static_ip') ?></th>
          <th class="text-end"><?= __('common.actions') ?></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $c): ?>
        <tr>
          <td><?= e($c['username'] ?? '') ?></td>
          <td><?= e($c['full_name'] ?? '') ?></td>
          <td><?= e($c['router_name'] ?? '') ?></td>
          <td><?= e($c['package_name'] ?? '—') ?></td>
          <td class="text-center"><span class="badge text-bg-<?= ($c['status'] ?? '') === 'active' ? 'success' : (($c['status'] ?? '') === 'suspended' ? 'warning' : 'secondary') ?>"><?= e(__('status.' . ($c['status'] ?? ''))) ?></span></td>
          <td class="text-center"><span class="badge text-bg-<?= ($c['provision_state'] ?? '') === 'synced' ? 'success' : (($c['provision_state'] ?? '') === 'failed' ? 'danger' : 'warning') ?>"><?= e(__('net.prov_' . ($c['provision_state'] ?? ''))) ?></span></td>
          <td class="text-center"><?= e($c['static_ip'] ?? '—') ?></td>
          <td class="text-end">
            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/direct/pppoe/' . ($c['id'] ?? 0))) ?>"><i class="bi bi-eye"></i></a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/direct/pppoe/' . ($c['id'] ?? 0) . '/edit')) ?>"><i class="bi bi-pencil"></i></a>
            <button class="btn btn-sm btn-outline-<?= ($c['status'] ?? '') === 'active' ? 'warning' : 'success' ?>" onclick="toggleConn(<?= ($c['id'] ?? 0) ?>, '<?= e($c['username'] ?? '') ?>', <?= ($c['status'] ?? '') === 'active' ? 'false' : 'true' ?>)"><i class="bi bi-<?= ($c['status'] ?? '') === 'active' ? 'pause' : 'play' ?>"></i></button>
            <button class="btn btn-sm btn-outline-danger" onclick="deleteConn(<?= ($c['id'] ?? 0) ?>, '<?= e($c['username'] ?? '') ?>')"><i class="bi bi-trash"></i></button>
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

<?php if (!empty($connections)): ?>
<div class="text-center mt-3">
  <?= \App\Core\View::partial('partials/pagination', ['result' => $connections]) ?>
</div>
<?php endif; ?>

<script>
function toggleConn(id, user, enable) {
  if (!confirm('<?= __('net.confirm_toggle', ['user' => user]) ?>')) return;
  fetch('<?= e(url('/direct/pppoe/')) ?>' + id + '/status', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content, 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'enable=' + (enable ? '1' : '0')
  }).then(() => location.reload());
}
function deleteConn(id, user) {
  if (!confirm('<?= __('net.confirm_delete', ['user' => user]) ?>')) return;
  fetch('<?= e(url('/direct/pppoe/')) ?>' + id + '/delete', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  }).then(() => location.reload());
}
</script>
