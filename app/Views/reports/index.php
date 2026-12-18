<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('reports.center'), 'url' => null],
]]) ?>
<div class="page-head">
  <h1><?= e(__('reports.center')) ?></h1>
</div>

<div class="row g-4">
  <div class="col-md-6 col-lg-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted small"><?= e(__('reports.revenue')) ?></div>
        <a href="<?= e(url('/reports/revenue')) ?>" class="stretched-link"></a>
      </div>
      <div class="card-footer d-flex justify-content-between align-items-center">
        <span><i class="bi bi-currency-bdt me-1"></i><?= e(__('common.revenue')) ?></span>
        <i class="bi bi-chevron-right text-muted"></i>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-lg-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted small"><?= e(__('reports.collections')) ?></div>
        <a href="<?= e(url('/reports/collections')) ?>" class="stretched-link"></a>
      </div>
      <div class="card-footer d-flex justify-content-between align-items-center">
        <span><i class="bi bi-cash-coin me-1"></i><?= e(__('payments.collected')) ?></span>
        <i class="bi bi-chevron-right text-muted"></i>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-lg-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted small"><?= e(__('reports.outstanding')) ?></div>
        <a href="<?= e(url('/reports/outstanding')) ?>" class="stretched-link"></a>
      </div>
      <div class="card-footer d-flex justify-content-between align-items-center">
        <span><i class="bi bi-arrow-repeat me-1"></i><?= e(__('common.outstanding')) ?></span>
        <i class="bi bi-chevron-right text-muted"></i>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-lg-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted small"><?= e(__('reports.aging')) ?></div>
        <a href="<?= e(url('/reports/aging')) ?>" class="stretched-link"></a>
      </div>
      <div class="card-footer d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-1"></i><?= e(__('reports.aging')) ?></span>
        <i class="bi bi-chevron-right text-muted"></i>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mt-4">
  <div class="col-md-6 col-lg-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="text-muted small"><?= e(__('reports.packages')) ?></div>
        <a href="<?= e(url('/reports/packages')) ?>" class="stretched-link"></a>
      </div>
      <div class="card-footer d-flex justify-content-between align-items-center">
        <span><i class="bi bi-box-seam me-1"></i><?= e(__('common.packages')) ?></span>
        <i class="bi bi-chevron-right text-muted"></i>
      </div>
    </div>
  </div>
</div>
