<div class="page-head"><h1><?= e(__('resellers.my_wallet')) ?></h1></div>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.wallet_balance')) ?></div><div class="fs-3 fw-semibold"><?= e(money($r['wallet_balance'])) ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.customers')) ?></div><div class="fs-3 fw-semibold"><?= e(num($summary['customers'])) ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.outstanding')) ?></div><div class="fs-3 fw-semibold"><?= e(money($summary['outstanding'])) ?></div></div></div></div>
</div>
<div class="alert alert-info small"><?= e(__('resellers.readonly_hint')) ?></div>
<div class="card"><div class="card-header"><?= e(__('resellers.movements')) ?></div><div class="card-body p-0">
  <?= \App\Core\View::partial('resellers/_movements', ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages]) ?>
</div></div>
