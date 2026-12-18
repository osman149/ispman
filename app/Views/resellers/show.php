<div class="page-head"><h1><?= e($r['name']) ?> <small class="text-muted"><code><?= e($r['reseller_code']) ?></code></small></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/resellers')) ?>"><?= e(__('common.back')) ?></a>
    <?php if (can('resellers.manage')): ?><a class="btn btn-primary" href="<?= e(url('/resellers/' . $r['id'] . '/edit')) ?>"><?= e(__('common.edit')) ?></a><?php endif; ?>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.wallet_balance')) ?></div><div class="fs-3 fw-semibold"><?= e(money($r['wallet_balance'])) ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.credit_limit')) ?></div><div class="fs-3 fw-semibold"><?= e(money($r['credit_limit'])) ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.customers')) ?></div><div class="fs-3 fw-semibold"><?= e(num($summary['customers'])) ?></div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.outstanding')) ?></div><div class="fs-3 fw-semibold"><?= e(money($summary['outstanding'])) ?></div></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7"><div class="card"><div class="card-header d-flex justify-content-between align-items-center">
      <span><?= e(__('resellers.recent_movements')) ?></span>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/resellers/' . $r['id'] . '/wallet')) ?>"><?= e(__('common.view_all')) ?></a>
    </div><div class="card-body p-0"><?= \App\Core\View::partial('resellers/_movements', ['rows' => $movements, 'total' => count($movements), 'page' => 1, 'pages' => 1]) ?></div></div></div>
  <div class="col-lg-5">
    <div class="card mb-3"><div class="card-header"><?= e(__('resellers.details')) ?></div><div class="card-body"><dl class="row mb-0">
      <dt class="col-5"><?= e(__('common.phone')) ?></dt><dd class="col-7"><?= e($r['phone']) ?></dd>
      <dt class="col-5"><?= e(__('common.email')) ?></dt><dd class="col-7"><?= e($r['email'] ?? '-') ?></dd>
      <dt class="col-5"><?= e(__('resellers.address')) ?></dt><dd class="col-7"><?= e($r['address'] ?? '-') ?></dd>
      <dt class="col-5"><?= e(__('resellers.commission')) ?></dt><dd class="col-7"><?= e(num($r['commission_percent'])) ?>%</dd>
      <dt class="col-5"><?= e(__('common.status')) ?></dt><dd class="col-7"><?= status_badge((int) $r['is_active'] === 1 ? 'active' : 'disabled') ?></dd>
      <dt class="col-5"><?= e(__('resellers.payments')) ?></dt><dd class="col-7"><?= e(money($summary['payments'])) ?></dd>
    </dl></div></div>
    <div class="card"><div class="card-header"><?= e(__('resellers.users')) ?></div><div class="card-body">
      <?php if ($users): ?><ul class="list-unstyled mb-0"><?php foreach ($users as $user): ?><li><i class="bi bi-person me-2"></i><?= e($user['name']) ?> <small class="text-muted"><?= e($user['username']) ?></small></li><?php endforeach; ?></ul>
      <?php else: ?><div class="text-muted small"><?= e(__('resellers.no_users')) ?></div><?php endif; ?>
    </div></div>
  </div>
</div>
