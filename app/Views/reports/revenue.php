<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('reports.center'), 'url' => '/reports'],
  ['label' => __('reports.revenue'), 'url' => null],
]]) ?>
<div class="page-head">
  <h1><?= e(__('reports.revenue')) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/reports/revenue?from=' . $from . '&to=' . $to . '&export=csv')) ?>"><i class="bi bi-file-earmark-csv me-1"></i><?= e(__('reports.export_csv')) ?></a>
    <a class="btn btn-outline-danger" href="<?= e(url('/reports/revenue?from=' . $from . '&to=' . $to . '&export=pdf')) ?>" target="_blank"><i class="bi bi-file-earmark-pdf me-1"></i><?= e(__('reports.export_pdf')) ?></a>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <form method="get" action="<?= e(url('/reports/revenue')) ?>" class="row g-3 mb-4">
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

    <?php if ($rows): ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th><?= e(__('common.when')) ?></th>
              <th><?= e(__('reports.total_invoices')) ?></th>
              <th><?= e(__('reports.total_revenue')) ?></th>
              <th><?= e(__('reports.total_collected')) ?></th>
              <th><?= e(__('reports.total_outstanding')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= e(fmt_date($r['day'])) ?></td>
                <td><?= e(num($r['inv_count'])) ?></td>
                <td><?= e(money_plain($r['inv_total'])) ?></td>
                <td><?= e(money_plain($r['inv_paid'])) ?></td>
                <td><?= e(money_plain($r['inv_outstanding'])) ?></td>
              </tr>
            <?php endforeach; ?>
            <tr class="table-light fw-bold">
              <td><?= e(__('common.total')) ?></td>
              <td><?= e(num($totals['inv_count'])) ?></td>
              <td><?= e(money_plain($totals['inv_total'])) ?></td>
              <td><?= e(money_plain($totals['inv_paid'])) ?></td>
              <td><?= e(money_plain($totals['inv_outstanding'])) ?></td>
            </tr>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="text-center py-4 text-muted">
        <i class="bi bi-graph-down"></i><p class="mt-2 small"><?= e(__('reports.no_data')) ?></p>
      </div>
    <?php endif; ?>
  </div>
</div>
