<?php
$c = $customer ?? []; $k = $conn ?? [];
$v = fn($f, $d = '') => old($old, $f, $c[$f] ?? $d);
$cv = fn($f, $d = '') => old($old, $f, $k[$f] ?? $d);
$editing = (bool) $customer;
$action = $editing ? url('/customers/' . $c['id']) : url('/customers');
$mode = $old['billing_mode'] ?? $c['billing_mode'] ?? 'calendar';
?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn btn-outline-secondary" href="<?= e($editing ? url('/customers/' . $c['id']) : url('/customers')) ?>"><?= e(__('common.cancel')) ?></a></div>
<?php if (!$packages || !$routers): ?>
  <div class="alert alert-warning"><?= e(__('customers.need_setup')) ?>
    <?php if (!$packages && can('packages.manage')): ?><a href="<?= e(url('/packages/create')) ?>"><?= e(__('packages.add')) ?></a><?php endif; ?>
    <?php if (!$routers && can('routers.manage')): ?> · <a href="<?= e(url('/routers/create')) ?>"><?= e(__('routers.add')) ?></a><?php endif; ?></div>
<?php endif; ?>
<form method="post" action="<?= e($action) ?>" novalidate><?= csrf_field() ?>
<fieldset class="group"><legend><?= e(__('customers.name')) ?></legend><div class="row g-3">
  <div class="col-md-6"><label class="form-label" for="full_name"><?= e(__('customers.name')) ?> *</label><input class="form-control<?= is_invalid($errors, 'full_name') ?>" id="full_name" name="full_name" value="<?= $v('full_name') ?>" required><?= err($errors, 'full_name') ?></div>
  <div class="col-md-6"><label class="form-label" for="father_name"><?= e(__('customers.father')) ?></label><input class="form-control" id="father_name" name="father_name" value="<?= $v('father_name') ?>"></div>
  <div class="col-md-4"><label class="form-label" for="phone"><?= e(__('common.phone')) ?> *</label><input class="form-control<?= is_invalid($errors, 'phone') ?>" id="phone" name="phone" inputmode="tel" value="<?= $v('phone') ?>" placeholder="01XXXXXXXXX" required><?= err($errors, 'phone') ?></div>
  <div class="col-md-4"><label class="form-label" for="alt_phone"><?= e(__('customers.alt_phone')) ?></label><input class="form-control<?= is_invalid($errors, 'alt_phone') ?>" id="alt_phone" name="alt_phone" value="<?= $v('alt_phone') ?>"><?= err($errors, 'alt_phone') ?></div>
  <div class="col-md-4"><label class="form-label" for="email"><?= e(__('common.email')) ?></label><input type="email" class="form-control<?= is_invalid($errors, 'email') ?>" id="email" name="email" value="<?= $v('email') ?>"><?= err($errors, 'email') ?></div>
  <div class="col-md-4"><label class="form-label" for="nid_number"><?= e(__('customers.nid')) ?></label><input class="form-control<?= is_invalid($errors, 'nid_number') ?>" id="nid_number" name="nid_number" inputmode="numeric" value="<?= $v('nid_number') ?>"><?= err($errors, 'nid_number') ?></div>
  <div class="col-md-8"><label class="form-label" for="address"><?= e(__('customers.address')) ?> *</label><input class="form-control<?= is_invalid($errors, 'address') ?>" id="address" name="address" value="<?= $v('address') ?>" required><?= err($errors, 'address') ?></div>
  <div class="col-md-4"><label class="form-label" for="area_id"><?= e(__('customers.area')) ?></label><select class="form-select" id="area_id" name="area_id"><option value="">—</option>
    <?php foreach ($areas as $a): ?><option value="<?= $a['id'] ?>"<?= selected($old['area_id'] ?? $c['area_id'] ?? '', $a['id']) ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label class="form-label" for="status"><?= e(__('common.status')) ?> *</label><select class="form-select" id="status" name="status">
    <?php foreach (['prospect', 'pending_install', 'active', 'suspended', 'disconnected'] as $s): ?><option value="<?= $s ?>"<?= selected($old['status'] ?? $c['status'] ?? 'pending_install', $s) ?>><?= e(__('status.' . $s)) ?></option><?php endforeach; ?></select><?= err($errors, 'status') ?></div>
  <div class="col-md-4"><label class="form-label" for="registered_at"><?= e(__('customers.registered')) ?> *</label><input type="date" class="form-control<?= is_invalid($errors, 'registered_at') ?>" id="registered_at" name="registered_at" value="<?= $v('registered_at', date('Y-m-d')) ?>"><?= err($errors, 'registered_at') ?></div>
</div></fieldset>

<fieldset class="group"><legend><?= e(__('customers.billing')) ?></legend><div class="row g-3">
  <div class="col-md-4"><label class="form-label" for="billing_mode"><?= e(__('customers.billing_mode')) ?> *</label><select class="form-select" id="billing_mode" name="billing_mode">
    <?php foreach (['fixed_monthly', 'calendar', 'anniversary'] as $m): ?><option value="<?= $m ?>"<?= selected($mode, $m) ?>><?= e(__('customers.mode.' . $m)) ?></option><?php endforeach; ?></select>
    <?php foreach (['fixed_monthly', 'calendar', 'anniversary'] as $m): ?><div class="form-text" data-toggle-by="#billing_mode" data-toggle-values="<?= $m ?>"><?= e(__('customers.mode_hint.' . $m)) ?></div><?php endforeach; ?></div>
  <div class="col-md-4" data-toggle-by="#billing_mode" data-toggle-values="fixed_monthly"><label class="form-label" for="billing_day"><?= e(__('customers.billing_day')) ?></label><input type="number" min="1" max="28" class="form-control<?= is_invalid($errors, 'billing_day') ?>" id="billing_day" name="billing_day" value="<?= $v('billing_day') ?>"><?= err($errors, 'billing_day') ?></div>
  <div class="col-md-4" data-toggle-by="#billing_mode" data-toggle-values="anniversary"><label class="form-label" for="anniversary_date"><?= e(__('customers.anniversary_date')) ?></label><input type="date" class="form-control" id="anniversary_date" name="anniversary_date" value="<?= $v('anniversary_date') ?>"></div>
  <div class="col-md-4"><label class="form-label" for="grace_days"><?= e(__('customers.grace_days')) ?></label><input type="number" min="0" max="60" class="form-control<?= is_invalid($errors, 'grace_days') ?>" id="grace_days" name="grace_days" value="<?= $v('grace_days', (string) \App\Services\SettingsService::get('billing.default_grace_days', 5)) ?>"><?= err($errors, 'grace_days') ?></div>
  <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="auto_suspend" name="auto_suspend" value="1"<?= checked($editing ? ($old['auto_suspend'] ?? $c['auto_suspend']) : ($old ? ($old['auto_suspend'] ?? 0) : 1)) ?>><label class="form-check-label" for="auto_suspend"><?= e(__('customers.auto_suspend')) ?></label></div></div>
</div></fieldset>

<fieldset class="group"><legend><?= e(__('customers.connection')) ?></legend><div class="row g-3">
  <div class="col-md-4"><label class="form-label" for="package_id"><?= e(__('customers.package')) ?> *</label><select class="form-select<?= is_invalid($errors, 'package_id') ?>" id="package_id" name="package_id" required><option value="">—</option>
    <?php foreach ($packages as $p): ?><option value="<?= $p['id'] ?>"<?= selected($old['package_id'] ?? $k['package_id'] ?? '', $p['id']) ?>><?= e($p['name']) ?> — <?= e(kbps_label((int) $p['download_kbps'])) ?> — <?= e(money($p['price'])) ?></option><?php endforeach; ?></select><?= err($errors, 'package_id') ?></div>
  <div class="col-md-4"><label class="form-label" for="router_id"><?= e(__('customers.router')) ?> *</label><select class="form-select<?= is_invalid($errors, 'router_id') ?>" id="router_id" name="router_id" required><option value="">—</option>
    <?php foreach ($routers as $r): ?><option value="<?= $r['id'] ?>"<?= selected($old['router_id'] ?? $k['router_id'] ?? '', $r['id']) ?>><?= e($r['name']) ?></option><?php endforeach; ?></select><?= err($errors, 'router_id') ?></div>
  <div class="col-md-4"></div>
  <div class="col-md-4"><label class="form-label" for="username"><?= e(__('customers.username')) ?></label><input class="form-control<?= is_invalid($errors, 'username') ?>" id="username" name="username" autocomplete="off" value="<?= $cv('username') ?>"><div class="form-text"><?= e(__('customers.username_hint')) ?></div><?= err($errors, 'username') ?></div>
  <div class="col-md-4"><label class="form-label" for="password"><?= e(__('customers.password')) ?></label><input type="text" class="form-control<?= is_invalid($errors, 'password') ?>" id="password" name="password" autocomplete="new-password"><div class="form-text"><?= e($editing ? __('customers.password_hint_edit') : __('customers.password_hint_new')) ?></div><?= err($errors, 'password') ?></div>
  <div class="col-md-2"><label class="form-label" for="static_ip"><?= e(__('customers.static_ip')) ?></label><input class="form-control<?= is_invalid($errors, 'static_ip') ?>" id="static_ip" name="static_ip" value="<?= $cv('static_ip') ?>"><?= err($errors, 'static_ip') ?></div>
  <div class="col-md-2"><label class="form-label" for="mac_address"><?= e(__('customers.mac')) ?></label><input class="form-control<?= is_invalid($errors, 'mac_address') ?>" id="mac_address" name="mac_address" value="<?= $cv('mac_address') ?>"><?= err($errors, 'mac_address') ?></div>
  <div class="col-12"><div class="form-text"><i class="bi bi-info-circle"></i> <?= e(__('customers.sync_note')) ?></div></div>
</div></fieldset>
<fieldset class="group"><legend><?= e(__('common.notes')) ?></legend><textarea class="form-control" name="notes" rows="3"><?= e($old['notes'] ?? $c['notes'] ?? '') ?></textarea></fieldset>
<button class="btn btn-primary"><?= e(__('common.save')) ?></button>
</form>
