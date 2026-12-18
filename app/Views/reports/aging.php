<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('reports.center'), 'url' => '/reports'],
  ['label' => __('reports.aging'), 'url' => null],
]]) ?>
<div class="page-head">
  <h1><?= e(__('reports.aging')) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/reports/aging?as_of=' . $asOf . '&export=csv')) ?>"><i class="bi bi-file-earmark-csv me-1"></i><?= e(__('reports.export_csv')) ?></a>
    <a class="btn btn-outline-danger" href="<?= e(url('/reports/aging?as_of=' . $asOf . '&export=pdf')) ?>" target="_blank"><i class="bi bi-file-earmark-pdf me-1"></i><?= e(__('reports.export_pdf')) ?></a>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <form method="get" action="<?= e(url('/reports/aging')) ?>" class="row g-3 mb-4">
      <div class="col-md-3">
        <label class="form-label"><?= e(__('reports.as_of')) ?></label>
        <input type="date" name="as_of" class="form-control" value="<?= e($asOf) ?>">
      </div>
      <div class="col-md-6 d-flex align-items-end">
        <button class="btn btn-primary w-100"><?= e(__('reports.generate')) ?></button>
      </div>
    </form>

    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <div class="card border-danger">
          <div class="card-body text-center">
            <div class="text-muted small"><?= e(__('reports.total_outstanding')) ?></div>
            <div class="h3 text-danger"><?= e(money_plain($totalOutstanding)) ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card border-warning">
          <div class="card-body text-center">
            <div class="text-muted small"><?= e(__('reports.total_collected')) ?></div>
            <div class="h3 text-warning"><?= e(money_plain($totalOverdue)) ?></div>
          </div>
        </div>
      </div>
    </div>

    <?php if ($rows): ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th><?= e(__('customers.code')) ?></th>
              <th><?= e(__('reports.customer')) ?></th>
              <th><?= e(__('common.phone')) ?></th>
              <th><?= e(__('reports.outstanding_balance')) ?></th>
              <th><?= e(__('reports.days_overdue')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= e($r['customer_code']) ?></td>
                <td class="fw-medium"><?= e($r['full_name']) ?></td>
                <td><?= e($r['phone']) ?></td>
                <td class="<?= (float) $r['overdue'] > 0 ? 'text-danger fw-medium' : 'text-success' ?>"><?= e(money_plain($r['outstanding'])) ?></td>
                <td><?= (float) $r['overdue'] > 0 ? '<span class="badge text-bg-danger">' . e(num((float) $r['overdue'])) . 'd</span>' : '—' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="text-center py-4 text-muted">
        <i class="bi bi-check-circle text-success"></i><p class="mt-2 small"><?= e(__('reports.no_data')) ?></p>
      </div>
    <?php endif; ?>
  </div>
</div>
