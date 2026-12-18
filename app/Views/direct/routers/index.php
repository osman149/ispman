<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('net.dashboard'), 'url' => '/direct/dashboard'],
  ['label' => __('routers.index'), 'url' => null],
]]) ?>
<?php $routers = $routers ?? []; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div>
    <h2 class="h4 mb-0"><i class="bi bi-router me-2"></i><?= __('routers.index') ?></h2>
    <p class="text-muted small mb-0"><?= __('routers.index_desc') ?></p>
  </div>
  <a class="btn btn-primary" href="<?= e(url('/direct/routers/create')) ?>"><i class="bi bi-plus-lg me-1"></i><?= __('routers.add') ?></a>
</div>

<div class="card card-direct">
  <div class="table-responsive p-0">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th><?= __('common.name') ?></th>
          <th><?= __('common.location') ?></th>
          <th class="text-center"><?= __('common.host') ?></th>
          <th class="text-center"><?= __('common.status') ?></th>
          <th class="text-center"><?= __('net.direct_api') ?></th>
          <th class="text-center"><?= __('net.integration_tested') ?></th>
          <th class="text-center"><?= __('net.active_connections') ?></th>
          <th class="text-end"><?= __('common.actions') ?></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($routers as $r): ?>
        <tr>
          <td><?= e($r['name']) ?></td>
          <td class="text-muted small"><?= e($r['location'] ?? '—') ?></td>
          <td class="text-center"><code class="small"><?= e($r['lan_host']) ?>:<?= e($r['api_port']) ?></code></td>
          <td class="text-center">
            <span class="badge text-bg-<?= $r['status'] === 'online' ? 'success' : ($r['status'] === 'offline' ? 'danger' : 'secondary') ?>">
              <?= e(__('status.' . $r['status'])) ?>
            </span>
          </td>
          <td class="text-center">
            <span class="badge text-bg-<?= (int) $r['direct_api_enabled'] ? 'success' : 'secondary' ?> status-badge">
              <?= (int) $r['direct_api_enabled'] ? __('common.enabled') : __('common.disabled') ?>
            </span>
          </td>
          <td class="text-center">
            <span class="badge text-bg-<?= $r['integration_tested_at'] ? 'success' : 'warning' ?> status-badge">
              <?= $r['integration_tested_at'] ? __('common.yes') : __('common.no') ?>
            </span>
          </td>
          <td class="text-center"><?= e($r['active_connections'] ?? 0) ?></td>
          <td class="text-end">
            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/direct/routers/' . $r['id'])) ?>"><i class="bi bi-eye"></i></a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/direct/routers/' . $r['id'] . '/edit')) ?>"><i class="bi bi-pencil"></i></a>
            <button class="btn btn-sm btn-outline-<?= (int) $r['is_active'] ? 'warning' : 'success' ?>" onclick="toggleRouter(<?= (int) $r['id'] ?>, <?= (int) $r['is_active'] ?>)"><i class="bi bi-<?= (int) $r['is_active'] ? 'pause' : 'play' ?>"></i></button>
            <button class="btn btn-sm btn-outline-info" onclick="testRouter(<?= (int) $r['id'] ?>)"><i class="bi bi-patch-check"></i></button>
            <button class="btn btn-sm btn-outline-danger" onclick="deleteRouter(<?= (int) $r['id'] ?>, '<?= e($r['name']) ?>')"><i class="bi bi-trash"></i></button>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($routers === []): ?>
        <tr><td colspan="8" class="text-center text-muted py-3"><?= __('common.no_records') ?></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function toggleRouter(id, isActive) {
  if (!confirm('<?= __('routers.confirm_toggle') ?>')) return;
  fetch('<?= e(url('/direct/routers/')) ?>' + id + '/toggle', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  }).then(() => location.reload());
}
function testRouter(id) {
  if (!confirm('<?= __('routers.confirm_test') ?>')) return;
  fetch('<?= e(url('/direct/routers/')) ?>' + id + '/test', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  }).then(() => location.reload());
}
function deleteRouter(id, name) {
  if (!confirm('<?= __('routers.confirm_delete', ['name' => name]) ?>')) return;
  fetch('<?= e(url('/direct/routers/')) ?>' + id + '/delete', {
    method: 'POST',
    headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content }
  }).then(() => location.reload());
}
</script>
