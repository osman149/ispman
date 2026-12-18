<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('net.dashboard'), 'url' => '/direct/dashboard'],
  ['label' => __('net.hotspot'), 'url' => '/direct/hotspot'],
  ['label' => $connection['username'] ?? '', 'url' => null],
]]) ?>
<?php $connection = $connection ?? []; $sessions = $sessions ?? []; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <h2 class="h4 mb-0"><?= e($connection['username'] ?? '') ?></h2>
    <p class="text-muted small mb-0"><?= __('net.hotspot_user') ?> · <?= e($connection['full_name'] ?? '') ?></p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/direct/hotspot/' . ($connection['id'] ?? 0) . '/edit')) ?>"><i class="bi bi-pencil me-1"></i><?= __('common.edit') ?></a>
    <button class="btn btn-sm btn-outline-danger" onclick="deleteConn(<?= ($connection['id'] ?? 0) ?>, '<?= e($connection['username'] ?? '') ?>')"><i class="bi bi-trash me-1"></i><?= __('common.delete') ?></button>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6">
    <div class="card card-direct h-100">
      <div class="card-header"><span class="h6 mb-0"><?= __('common.identity') ?></span></div>
      <div class="card-body">
        <table class="table table-borderless table-sm">
          <tr><th style="width:40%"><?= __('common.username') ?></th><td><?= e($connection['username'] ?? '') ?></td></tr>
          <tr><th><?= __('common.customer') ?></th><td><?= e($connection['full_name'] ?? '') ?> (<?= e($connection['customer_code'] ?? '') ?>)</td></tr>
          <tr><th><?= __('common.router') ?></th><td><?= e($connection['router_name'] ?? '') ?></td></tr>
          <tr><th><?= __('common.package') ?></th><td><?= e($connection['package_name'] ?? '—') ?></td></tr>
          <tr><th><?= __('net.profile') ?></th><td><?= e($connection['mikrotik_profile'] ?? 'default') ?></td></tr>
          <tr><th><?= __('net.provision') ?></th><td><span class="badge text-bg-<?= ($connection['provision_state'] ?? '') === 'synced' ? 'success' : (($connection['provision_state'] ?? '') === 'failed' ? 'danger' : 'warning') ?>"><?= e(__('net.prov_' . ($connection['provision_state'] ?? ''))) ?></span></td></tr>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card card-direct h-100">
      <div class="card-header"><span class="h6 mb-0"><?= __('common.status') ?></span></div>
      <div class="card-body">
        <table class="table table-borderless table-sm">
          <tr><th style="width:40%"><?= __('common.status') ?></th><td><span class="badge text-bg-<?= ($connection['status'] ?? '') === 'active' ? 'success' : (($connection['status'] ?? '') === 'suspended' ? 'warning' : 'secondary') ?>"><?= e(__('status.' . ($connection['status'] ?? ''))) ?></span></td></tr>
          <tr><th><?= __('common.created_at') ?></th><td><?= e($connection['created_at'] ?? '—') ?></td></tr>
        </table>
        <div class="d-grid gap-2 mt-3">
          <button class="btn btn-sm btn-outline-<?= ($connection['status'] ?? '') === 'active' ? 'warning' : 'success' ?>" onclick="toggleConn(<?= ($connection['id'] ?? 0) ?>, '<?= e($connection['username'] ?? '') ?>', <?= ($connection['status'] ?? '') === 'active' ? 'false' : 'true' ?>)"><?= ($connection['status'] ?? '') === 'active' ? __('net.suspend') : __('net.reactivate') ?></button>
          <a class="btn btn-sm btn-outline-info" href="<?= e(url('/direct/hotspot/sessions/kick/' . ($connection['id'] ?? 0))) ?>"><i class="bi bi-power me-1"></i><?= __('net.disconnect') ?></a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card card-direct">
  <div class="card-header"><span class="h5 mb-0"><i class="bi bi-wifi me-2"></i><?= __('net.active_sessions') ?></span></div>
  <div class="table-responsive p-0">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th><?= __('common.ip_address') ?></th><th><?= __('net.mac_address') ?></th><th class="text-end"><?= __('net.uptime') ?></th><th class="text-end"><?= __('net.bytes_in') ?></th><th class="text-end"><?= __('net.bytes_out') ?></th></tr>
      </thead>
      <tbody>
      <?php foreach ($sessions as $s): ?>
        <tr>
          <td><?= e($s['ip_address'] ?? '—') ?></td>
          <td><?= e($s['mac_address'] ?? '—') ?></td>
          <td class="text-end"><?= e(fmt_uptime((int) ($s['uptime_seconds'] ?? 0))) ?></td>
          <td class="text-end"><?= e(num((int) ($s['bytes_in'] ?? 0))) ?></td>
          <td class="text-end"><?= e(num((int) ($s['bytes_out'] ?? 0))) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($sessions)): ?>
        <tr><td colspan="5" class="text-center text-muted py-3"><?= __('common.no_active_sessions') ?></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function toggleConn(id, user, enable) {
  if (!confirm('<?= __('net.confirm_toggle', ['user' => user]) ?>')) return;
  fetch('<?= e(url('/direct/hotspot/')) ?>' + id + '/status', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content, 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'enable=' + (enable ? '1' : '0')
  }).then(() => location.reload());
}
function deleteConn(id, user) {
  if (!confirm('<?= __('net.confirm_delete', ['user' => user]) ?>')) return;
  fetch('<?= e(url('/direct/hotspot/')) ?>' + id + '/delete', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  }).then(() => location.reload());
}
</script>
