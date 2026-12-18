<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.areas'), 'url' => null],
]]) ?>
<div class="page-head"><h1><?= e(__('nav.areas')) ?></h1></div>
<div class="row g-3"><div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th><?= e(__('common.name')) ?></th><th><?= e(__('areas.district')) ?></th><th class="text-end"><?= e(__('nav.customers')) ?></th><th><?= e(__('common.status')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($areas as $a): ?><tr><td class="fw-medium"><?= e($a['name']) ?><div class="small text-muted"><?= e($a['name_bn']) ?></div></td><td><?= e($a['district']) ?></td><td class="text-end"><?= e(num($a['customers'])) ?></td><td><?= status_badge($a['is_active'] ? 'active' : 'disabled') ?></td>
<td class="text-end"><form method="post" action="<?= e(url('/areas/' . $a['id'] . '/toggle')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary"><?= e($a['is_active'] ? __('common.disable') : __('common.enable')) ?></button></form></td></tr><?php endforeach; ?>
<?php if (!$areas): ?><tr><td colspan="5" class="text-center text-muted py-4">—</td></tr><?php endif; ?></tbody></table></div></div></div>
<div class="col-lg-4"><div class="card"><div class="card-header"><?= e(__('areas.add')) ?></div><form class="card-body" method="post" action="<?= e(url('/areas')) ?>"><?= csrf_field() ?>
<div class="mb-3"><label class="form-label" for="name"><?= e(__('common.name')) ?> *</label><input class="form-control<?= is_invalid($errors, 'name') ?>" id="name" name="name" value="<?= old($old, 'name') ?>" required><?= err($errors, 'name') ?></div>
<div class="mb-3"><label class="form-label" for="name_bn"><?= e(__('areas.name_bn')) ?></label><input class="form-control" id="name_bn" name="name_bn" value="<?= old($old, 'name_bn') ?>"></div>
<div class="mb-3"><label class="form-label" for="district"><?= e(__('areas.district')) ?></label><input class="form-control" id="district" name="district" value="<?= old($old, 'district', 'Chattogram') ?>"></div>
<button class="btn btn-primary"><?= e(__('common.save')) ?></button></form></div></div></div>
