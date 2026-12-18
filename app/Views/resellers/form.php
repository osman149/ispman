<?php $x = $r ?? []; $v = fn($f, $d = '') => old($old, $f, $x[$f] ?? $d); $editing = (bool) $r; ?>
<div class="page-head"><h1><?= e($title) ?></h1><a class="btn btn-outline-secondary" href="<?= e(url($editing ? '/resellers/' . $x['id'] : '/resellers')) ?>"><?= e(__('common.cancel')) ?></a></div>
<form method="post" action="<?= e(url($editing ? '/resellers/' . $x['id'] : '/resellers')) ?>" novalidate><?= csrf_field() ?>
<fieldset class="group"><div class="row g-3">
  <div class="col-md-4"><label class="form-label" for="reseller_code"><?= e(__('resellers.code')) ?></label>
    <?php if ($editing): ?><input class="form-control" id="reseller_code" value="<?= e($x['reseller_code']) ?>" disabled><div class="form-text"><?= e(__('resellers.code_fixed')) ?></div>
    <?php else: ?><input class="form-control<?= is_invalid($errors, 'reseller_code') ?>" id="reseller_code" name="reseller_code" value="<?= $v('reseller_code') ?>" maxlength="30" placeholder="<?= e(__('resellers.code_hint')) ?>"><?= err($errors, 'reseller_code') ?><?php endif; ?>
  </div>
  <div class="col-md-4"><label class="form-label" for="name"><?= e(__('resellers.name')) ?> *</label><input class="form-control<?= is_invalid($errors, 'name') ?>" id="name" name="name" value="<?= $v('name') ?>" required><?= err($errors, 'name') ?></div>
  <div class="col-md-4"><label class="form-label" for="phone"><?= e(__('common.phone')) ?> *</label><input class="form-control<?= is_invalid($errors, 'phone') ?>" id="phone" name="phone" value="<?= $v('phone') ?>" placeholder="01712345678" required><?= err($errors, 'phone') ?></div>
  <div class="col-md-6"><label class="form-label" for="email"><?= e(__('common.email')) ?></label><input type="email" class="form-control<?= is_invalid($errors, 'email') ?>" id="email" name="email" value="<?= $v('email') ?>"><?= err($errors, 'email') ?></div>
  <div class="col-md-6"><label class="form-label" for="address"><?= e(__('resellers.address')) ?></label><input class="form-control<?= is_invalid($errors, 'address') ?>" id="address" name="address" value="<?= $v('address') ?>" maxlength="255"><?= err($errors, 'address') ?></div>
  <div class="col-md-4"><label class="form-label" for="commission_percent"><?= e(__('resellers.commission')) ?> (%) *</label><input class="form-control<?= is_invalid($errors, 'commission_percent') ?>" id="commission_percent" name="commission_percent" inputmode="decimal" value="<?= $v('commission_percent', $defaultCommission ?? '0.00') ?>" required><?= err($errors, 'commission_percent') ?></div>
  <div class="col-md-4"><label class="form-label" for="credit_limit"><?= e(__('resellers.credit_limit')) ?> *</label><input class="form-control<?= is_invalid($errors, 'credit_limit') ?>" id="credit_limit" name="credit_limit" inputmode="decimal" value="<?= $v('credit_limit', '0.00') ?>" required><?= err($errors, 'credit_limit') ?></div>
  <div class="col-md-4"><label class="form-label" for="is_active"><?= e(__('common.status')) ?></label><select class="form-select" id="is_active" name="is_active"><option value="1"<?= selected($v('is_active', $editing ? $x['is_active'] : 1), 1) ?>><?= e(__('common.active')) ?></option><option value="0"<?= selected($v('is_active', $editing ? $x['is_active'] : 1), 0) ?>><?= e(__('common.disabled')) ?></option></select></div>
</div></fieldset>
<button class="btn btn-primary"><?= e(__('common.save')) ?></button></form>
