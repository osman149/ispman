<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('reports.center'), 'url' => '/reports'],
  ['label' => __('reports.packages'), 'url' => null],
]]) ?>
<div class="page-head">
  <h1><?= e(__('reports.packages')) ?></h1>
  <form method="get" action="<?= e(url('/reports/packages')) ?>" class="row g-3 mb-4">
    <div class="col-md-3">
      <label class="form-label"><?= e(__('reports.from')) ?></label>
      <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label"><?= e(__('reports.to')) ?></label>
      <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
    </div>
    <div class="col-md-6 d-flex align-items-end">
      <button class="btn btn-primary w-100"><?= e(__('reports.generate')) ?></button>
    </div>
  </form>

  <div class="card">
    <div class="card-body">
      <?php if ($rows): ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th><?= e(__('reports.package')) ?></th>
                <th><?= e(__('reports.price')) ?></th>
                <th><?= e(__('reports.subscribers')) ?></th>
                <th><?= e(__('reports.outstanding_balance')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td class="fw-medium"><?= e($r['name']) ?></td>
                  <td><?= e(money_plain($r['price'])) ?></td>
                  <td><?= e(num($r['subscriber_count'])) ?></td>
                  <td><?= e(money_plain($r['outstanding'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="text-center py-4 text-muted">
          <i class="bi bi-box-seam"></i><p class="mt-2 small"><?= e(__('reports.no_data')) ?></p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
