<div class="page-head"><h1><?= e($title) ?></h1><a class="btn btn-outline-secondary" href="<?= e(url('/refunds')) ?>"><?= e(__('common.cancel')) ?></a></div>
<div class="alert alert-info"><?= e(__('refunds.help')) ?></div>
<form method="post" action="<?= e(url('/refunds')) ?>" novalidate><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
<fieldset class="group"><legend><?= e(__('common.customer')) ?></legend><?= \App\Core\View::partial('partials/customer_picker', ['customer' => $customer, 'errors' => $errors]) ?>
<?php if ($customer): ?><div class="kpi teal mt-3" style="max-width:320px"><div class="v"><?= e(money($available)) ?></div><div class="l"><?= e(__('refunds.available')) ?></div></div><?php endif; ?></fieldset>
<fieldset class="group"><div class="row g-3"><div class="col-md-4"><label class="form-label" for="amount"><?= e(__('payments.amount')) ?> (BDT) *</label><input class="form-control" id="amount" name="amount" inputmode="decimal" value="<?= old($old, 'amount') ?>" required></div>
<div class="col-md-4"><label class="form-label" for="method"><?= e(__('payments.method')) ?></label><select class="form-select" id="method" name="method"><?php foreach (\App\Services\PaymentService::METHODS as $m): ?><option value="<?= $m ?>"<?= selected($old['method'] ?? 'cash', $m) ?>><?= e(__('payments.method.' . $m)) ?></option><?php endforeach; ?></select></div>
<div class="col-12"><label class="form-label" for="reason"><?= e(__('adj.reason')) ?> *</label><input class="form-control" id="reason" name="reason" maxlength="255" value="<?= old($old, 'reason') ?>" required></div></div></fieldset>
<button class="btn btn-primary"><?= e(__('common.submit')) ?></button></form>
<?php ob_start(); ?><script>document.querySelector('[data-customer-picker]').addEventListener('customer:selected',e=>{const u=new URL(location.href);u.searchParams.set('customer_id',e.detail.id);location.href=u;});</script><?php $scripts = ob_get_clean(); ?>
