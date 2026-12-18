<div class="page-head">
  <h1><?= e(__('nav.resellers')) ?></h1>
  <?php if (can('resellers.manage')): ?><a class="btn btn-primary" href="<?= e(url('/resellers/create')) ?>"><i class="bi bi-plus-lg me-1"></i><?= e(__('resellers.add')) ?></a><?php endif; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.partners')) ?></div><div class="fs-3 fw-semibold"><?= e(num($totals['partners'])) ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.wallet_total')) ?></div><div class="fs-3 fw-semibold"><?= e(money($totals['wallets'])) ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('resellers.limit_total')) ?></div><div class="fs-3 fw-semibold"><?= e(money($totals['limits'])) ?></div></div></div></div>
</div>

<div class="card"><div class="card-body">
  <form method="get" action="<?= e(url('/resellers')) ?>" class="row g-3 mb-4">
    <div class="col-md-5"><input type="search" name="q" class="form-control" value="<?= e($q) ?>" placeholder="<?= e(__('common.search')) ?>"></div>
    <div class="col-md-3"><select name="active" class="form-select"><option value=""><?= e(__('common.all')) ?></option><option value="1"<?= selected($active, '1') ?>><?= e(__('common.active')) ?></option><option value="0"<?= selected($active, '0') ?>><?= e(__('common.disabled')) ?></option></select></div>
    <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary w-100"><?= e(__('common.filter')) ?></button></div>
  </form>

  <?php if ($items): ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead><tr><th><?= e(__('resellers.code')) ?></th><th><?= e(__('common.name')) ?></th><th><?= e(__('common.phone')) ?></th><th><?= e(__('resellers.commission')) ?></th><th><?= e(__('resellers.credit_limit')) ?></th><th><?= e(__('resellers.wallet_balance')) ?></th><th><?= e(__('common.status')) ?></th><th><?= e(__('common.actions')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($items as $r): ?>
          <tr>
            <td><code><?= e($r['reseller_code']) ?></code></td>
            <td class="fw-medium"><a href="<?= e(url('/resellers/' . $r['id'])) ?>"><?= e($r['name']) ?></a><div class="small text-muted"><?= e($r['email'] ?? '-') ?></div></td>
            <td><?= e($r['phone']) ?></td>
            <td><?= e(num($r['commission_percent'])) ?>%</td>
            <td><?= e(money($r['credit_limit'])) ?></td>
            <td class="fw-semibold"><?= e(money($r['wallet_balance'])) ?></td>
            <td><?= status_badge((int) $r['is_active'] === 1 ? 'active' : 'disabled') ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/resellers/' . $r['id'] . '/wallet')) ?>" title="<?= e(__('resellers.wallet')) ?>"><i class="bi bi-wallet2"></i></a>
              <?php if (can('resellers.manage')): ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/resellers/' . $r['id'] . '/edit')) ?>" title="<?= e(__('common.edit')) ?>"><i class="bi bi-pencil"></i></a>
                <form class="d-inline" method="post" action="<?= e(url('/resellers/' . $r['id'] . '/toggle')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary"><?= e((int) $r['is_active'] === 1 ? __('common.disable') : __('common.enable')) ?></button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php else: ?>
    <div class="text-center py-5"><i class="bi bi-diagram-2 text-muted" style="font-size:3rem"></i><h4 class="mt-3"><?= e(__('resellers.empty')) ?></h4></div>
  <?php endif; ?>
  <?= \App\Core\View::partial('partials/pagination', ['result' => ['rows' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => 25]]) ?>
</div></div>
