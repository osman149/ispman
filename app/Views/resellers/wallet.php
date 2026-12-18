<div class="page-head"><h1><?= e($title) ?></h1><div class="d-flex gap-2">
  <a class="btn btn-outline-secondary" href="<?= e(url('/resellers/' . $r['id'])) ?>"><?= e(__('common.back')) ?></a>
  <a class="btn btn-outline-secondary" href="<?= e(url('/resellers/' . $r['id'] . '/statement')) ?>"><?= e(__('resellers.statement')) ?></a>
</div></div>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.wallet_balance')) ?></div><div class="fs-3 fw-semibold"><?= e(money($r['wallet_balance'])) ?></div></div></div></div>
  <div class="col-md-8"><div class="card h-100"><div class="card-body small text-muted"><?= e(__('resellers.wallet_help')) ?></div></div></div>
</div>

<?php if (can('resellers.manage')): ?>
<div class="row g-3 mb-3">
  <div class="col-lg-4"><div class="card"><div class="card-header"><?= e(__('resellers.topup')) ?></div><div class="card-body">
    <form method="post" action="<?= e(url('/resellers/' . $r['id'] . '/wallet/topup')) ?>" novalidate><?= csrf_field() ?>
      <div class="mb-2"><label class="form-label" for="top_amount"><?= e(__('resellers.amount')) ?> *</label><input class="form-control" id="top_amount" name="amount" inputmode="decimal" required></div>
      <div class="mb-2"><label class="form-label" for="top_method"><?= e(__('payments.method')) ?></label><select class="form-select" id="top_method" name="method"><option value="cash"><?= e(__('payments.method.cash')) ?></option><option value="bank"><?= e(__('payments.method.bank')) ?></option><option value="bkash"><?= e(__('payments.method.bkash')) ?></option><option value="nagad"><?= e(__('payments.method.nagad')) ?></option><option value="rocket"><?= e(__('payments.method.rocket')) ?></option></select></div>
      <div class="mb-3"><label class="form-label" for="top_ref"><?= e(__('payments.reference')) ?></label><input class="form-control" id="top_ref" name="reference" maxlength="100"></div>
      <button class="btn btn-primary w-100"><?= e(__('resellers.topup')) ?></button></form>
  </div></div></div>
  <div class="col-lg-4"><div class="card"><div class="card-header"><?= e(__('resellers.commission')) ?></div><div class="card-body">
    <form method="post" action="<?= e(url('/resellers/' . $r['id'] . '/wallet/commission')) ?>" novalidate><?= csrf_field() ?>
      <div class="mb-2"><label class="form-label" for="com_amount"><?= e(__('resellers.amount')) ?> *</label><input class="form-control" id="com_amount" name="amount" inputmode="decimal" required></div>
      <div class="mb-3"><label class="form-label" for="com_ref"><?= e(__('payments.reference')) ?></label><input class="form-control" id="com_ref" name="reference" maxlength="100"></div>
      <button class="btn btn-primary w-100"><?= e(__('resellers.commission_pay')) ?></button></form>
  </div></div></div>
  <div class="col-lg-4"><div class="card"><div class="card-header"><?= e(__('resellers.adjust')) ?></div><div class="card-body">
    <form method="post" action="<?= e(url('/resellers/' . $r['id'] . '/wallet/adjust')) ?>" novalidate><?= csrf_field() ?>
      <div class="mb-2"><label class="form-label" for="adj_direction"><?= e(__('resellers.direction')) ?></label><select class="form-select" id="adj_direction" name="direction"><option value="credit"><?= e(__('resellers.credit')) ?></option><option value="debit"><?= e(__('resellers.debit')) ?></option></select></div>
      <div class="mb-2"><label class="form-label" for="adj_amount"><?= e(__('resellers.amount')) ?> *</label><input class="form-control" id="adj_amount" name="amount" inputmode="decimal" required></div>
      <div class="mb-3"><label class="form-label" for="adj_reason"><?= e(__('common.reason')) ?> *</label><input class="form-control" id="adj_reason" name="reason" maxlength="255" required></div>
      <button class="btn btn-primary w-100"><?= e(__('resellers.adjust')) ?></button></form>
  </div></div></div>
</div>
<?php endif; ?>

<div class="card"><div class="card-header"><?= e(__('resellers.movements')) ?></div><div class="card-body p-0">
  <?= \App\Core\View::partial('resellers/_movements', ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages]) ?>
</div></div>
