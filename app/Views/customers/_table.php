<?php
$sortLink = function (string $key, string $label) use ($filters) {
    $dir = ($filters['sort'] ?? '') === $key && ($filters['dir'] ?? 'desc') === 'asc' ? 'desc' : 'asc';
    $icon = ($filters['sort'] ?? '') === $key ? ($filters['dir'] === 'asc' ? ' <i class="bi bi-caret-up-fill"></i>' : ' <i class="bi bi-caret-down-fill"></i>') : '';
    return '<a href="#" class="text-reset text-decoration-none" data-sort="' . $key . '" data-dir="' . $dir . '">' . e($label) . $icon . '</a>';
};
?>
<div class="table-responsive"><table class="table table-hover align-middle mb-0">
  <thead><tr><th><?= $sortLink('code', __('customers.code')) ?></th><th><?= $sortLink('name', __('common.name')) ?></th><th><?= e(__('common.phone')) ?></th><th><?= e(__('customers.area')) ?></th><th><?= e(__('customers.package')) ?></th><th><?= e(__('customers.username')) ?></th><th><?= $sortLink('status', __('common.status')) ?></th><th></th></tr></thead>
  <tbody>
  <?php foreach ($result['rows'] as $r): ?>
    <tr><td class="text-nowrap"><?= e($r['customer_code']) ?></td>
      <td><a class="rowlink" href="<?= e(url('/customers/' . $r['id'])) ?>"><?= e($r['full_name']) ?></a></td>
      <td class="text-nowrap"><?= e(num($r['phone'])) ?></td><td><?= e($r['area_name'] ?? '—') ?></td>
      <td><?= e($r['package_name'] ?? '—') ?></td><td><code><?= e($r['username'] ?? '—') ?></code></td>
      <td><?= status_badge($r['status']) ?></td>
      <td class="text-end"><?php if (can('customers.edit')): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/customers/' . $r['id'] . '/edit')) ?>" aria-label="<?= e(__('common.edit')) ?>"><i class="bi bi-pencil"></i></a><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$result['rows']): ?><tr><td colspan="8" class="text-center text-muted py-5"><?= e(($filters['q'] ?? '') . ($filters['status'] ?? '') !== '' ? __('common.no_results') : __('customers.empty')) ?></td></tr><?php endif; ?>
  </tbody></table></div>
<?= \App\Core\View::partial('partials/pagination', ['result' => $result]) ?>
