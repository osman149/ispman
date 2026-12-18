<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.packages'), 'url' => '/packages'],
]]) ?>
<div class="page-head"><h1><?= e(__('nav.packages')) ?></h1><?php if (can('packages.manage')): ?><a class="btn btn-primary" href="<?= e(url('/packages/create')) ?>"><i class="bi bi-plus-lg me-1"></i><?= e(__('packages.add')) ?></a><?php endif; ?></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th><?= e(__('packages.code')) ?></th><th><?= e(__('common.name')) ?></th><th><?= e(__('packages.type')) ?></th><th><?= e(__('packages.speed')) ?></th><th class="text-end"><?= e(__('packages.price')) ?></th><th><?= e(__('packages.profile')) ?></th><th class="text-end"><?= e(__('packages.subscribers')) ?></th><th><?= e(__('common.status')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($packages as $p): ?><tr class="<?= $p['is_active'] ? '' : 'text-muted' ?>"><td><code><?= e($p['code']) ?></code></td><td class="fw-medium"><?= e($p['name']) ?></td><td><?= e(strtoupper($p['auth_type'])) ?></td>
<td><?= e(kbps_label((int) $p['download_kbps'])) ?> / <?= e(kbps_label((int) $p['upload_kbps'])) ?></td><td class="text-end"><?= e(money($p['price'])) ?></td><td><code><?= e($p['mikrotik_profile']) ?></code></td><td class="text-end"><?= e(num($p['subscribers'])) ?></td>
<td><?= status_badge($p['is_active'] ? 'active' : 'disabled') ?></td>
<td class="text-end text-nowrap"><?php if (can('packages.manage')): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/packages/' . $p['id'] . '/edit')) ?>" aria-label="<?= e(__('common.edit')) ?>"><i class="bi bi-pencil"></i></a>
<form class="d-inline" method="post" action="<?= e(url('/packages/' . $p['id'] . '/toggle')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary"><?= e($p['is_active'] ? __('common.disable') : __('common.enable')) ?></button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$packages): ?><tr><td colspan="9" class="text-center text-muted py-5"><?= e(__('packages.empty')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
