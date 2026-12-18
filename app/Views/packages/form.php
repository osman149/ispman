<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.packages'), 'url' => '/packages'],
  ['label' => $title, 'url' => null],
]]) ?>
<?php $p = $package ?? []; $v = fn($f, $d = '') => old($old, $f, $p[$f] ?? $d); $editing = (bool) $package;
$field = function (string $name, string $label, string $type = 'text', string $extra = '', string $default = '') use ($v, $errors) {
    echo '<label class="form-label" for="' . $name . '">' . e($label) . '</label><input type="' . $type . '" class="form-control' . is_invalid($errors, $name) . '" id="' . $name . '" name="' . $name . '" value="' . $v($name, $default) . '" ' . $extra . '>' . err($errors, $name);
}; ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn btn-outline-secondary" href="<?= e(url('/packages')) ?>"><?= e(__('common.cancel')) ?></a></div>
<form method="post" action="<?= e($editing ? url('/packages/' . $p['id']) : url('/packages')) ?>" novalidate><?= csrf_field() ?>
<fieldset class="group"><div class="row g-3">
  <div class="col-md-3"><?php $field('code', __('packages.code') . ' *', 'text', 'required style="text-transform:uppercase"'); ?></div>
  <div class="col-md-5"><?php $field('name', __('common.name') . ' *', 'text', 'required'); ?></div>
  <div class="col-md-4"><label class="form-label" for="auth_type"><?= e(__('packages.type')) ?> *</label><select class="form-select" id="auth_type" name="auth_type"><?php foreach (['pppoe', 'hotspot'] as $t): ?><option value="<?= $t ?>"<?= selected($old['auth_type'] ?? $p['auth_type'] ?? 'pppoe', $t) ?>><?= e(strtoupper($t)) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><?php $field('download_kbps', __('packages.down') . ' *', 'number', 'min="64" required'); ?></div>
  <div class="col-md-3"><?php $field('upload_kbps', __('packages.up') . ' *', 'number', 'min="64" required'); ?></div>
  <div class="col-md-3"><?php $field('price', __('packages.price') . ' *', 'text', 'inputmode="decimal" required'); ?></div>
  <div class="col-md-3"><?php $field('reseller_price', __('packages.reseller_price'), 'text', 'inputmode="decimal"'); ?></div>
  <div class="col-md-4"><?php $field('mikrotik_profile', __('packages.profile') . ' *', 'text', 'required'); ?><div class="form-text"><?= e(__('packages.profile_hint')) ?></div></div>
  <div class="col-md-3"><?php $field('address_pool', __('packages.pool')); ?></div>
  <div class="col-md-2"><?php $field('shared_users', __('packages.shared') . ' *', 'number', 'min="1" max="50" required', '1'); ?></div>
  <div class="col-md-3" data-toggle-by="#auth_type" data-toggle-values="hotspot"><?php $field('validity_days', __('packages.validity') . ' *', 'number', 'min="1"'); ?></div>
  <div class="col-md-3"><?php $field('burst_download_kbps', __('packages.burst_down'), 'number'); ?></div>
  <div class="col-md-3"><?php $field('burst_upload_kbps', __('packages.burst_up'), 'number'); ?></div>
  <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"<?= checked($old ? ($old['is_active'] ?? 0) : ($p['is_active'] ?? 1)) ?>><label class="form-check-label" for="is_active"><?= e(__('status.active')) ?></label></div></div>
</div></fieldset><button class="btn btn-primary"><?= e(__('common.save')) ?></button></form>
