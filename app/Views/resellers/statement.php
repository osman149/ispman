<div class="page-head"><h1><?= e($title) ?></h1><a class="btn btn-outline-secondary" href="<?= e(url('/resellers/' . $r['id'] . '/wallet')) ?>"><?= e(__('common.back')) ?></a></div>
<div class="card mb-3"><div class="card-body"><dl class="row mb-0">
  <dt class="col-md-3"><?= e(__('resellers.partner')) ?></dt><dd class="col-md-3"><?= e($r['name']) ?> <code><?= e($r['reseller_code']) ?></code></dd>
  <dt class="col-md-3"><?= e(__('resellers.wallet_balance')) ?></dt><dd class="col-md-3 fw-semibold"><?= e(money($r['wallet_balance'])) ?></dd>
  <dt class="col-md-3"><?= e(__('resellers.payments')) ?></dt><dd class="col-md-3"><?= e(money($summary['payments'])) ?></dd>
  <dt class="col-md-3"><?= e(__('resellers.outstanding')) ?></dt><dd class="col-md-3"><?= e(money($summary['outstanding'])) ?></dd>
</dl></div></div>
<div class="card"><div class="card-header"><?= e(__('resellers.movements')) ?></div><div class="card-body p-0">
  <?= \App\Core\View::partial('resellers/_movements', ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages]) ?>
</div></div>
