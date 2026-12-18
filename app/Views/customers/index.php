<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.customers'), 'url' => '/customers'],
]]) ?>
<div class="page-head">
  <h1><?= e(__('nav.customers')) ?></h1>
  <div class="d-flex gap-2">
    <?php if (can('customers.export')): ?><a class="btn btn-outline-secondary" id="exportBtn" href="<?= e(url('/customers/export') . '?' . http_build_query($filters)) ?>"><i class="bi bi-download me-1"></i><?= e(__('common.export')) ?></a><?php endif; ?>
    <?php if (can('customers.create')): ?><a class="btn btn-primary" href="<?= e(url('/customers/create')) ?>"><i class="bi bi-person-plus me-1"></i><?= e(__('customers.add')) ?></a><?php endif; ?>
  </div>
</div>
<div data-ajax-list>
  <form data-filter class="card card-body mb-3" action="<?= e(url('/customers')) ?>" method="get">
    <input type="hidden" name="sort" value="<?= e($filters['sort'] ?? '') ?>"><input type="hidden" name="dir" value="<?= e($filters['dir'] ?? '') ?>">
    <div class="row g-2">
      <div class="col-md-4"><input type="search" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="<?= e(__('customers.code')) ?> / <?= e(__('common.name')) ?> / <?= e(__('common.phone')) ?> / <?= e(__('customers.username')) ?>"></div>
      <div class="col-6 col-md-2"><select name="status" class="form-select"><option value=""><?= e(__('common.status')) ?>: <?= e(__('common.all')) ?></option>
        <?php foreach (['active','suspended','pending_install','prospect','disconnected'] as $s): ?><option value="<?= $s ?>"<?= selected($filters['status'] ?? '', $s) ?>><?= e(__('status.' . $s)) ?></option><?php endforeach; ?></select></div>
      <div class="col-6 col-md-2"><select name="area_id" class="form-select"><option value=""><?= e(__('customers.area')) ?>: <?= e(__('common.all')) ?></option>
        <?php foreach ($areas as $a): ?><option value="<?= $a['id'] ?>"<?= selected($filters['area_id'] ?? '', $a['id']) ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-6 col-md-2"><select name="package_id" class="form-select"><option value=""><?= e(__('customers.package')) ?>: <?= e(__('common.all')) ?></option>
        <?php foreach ($packages as $p): ?><option value="<?= $p['id'] ?>"<?= selected($filters['package_id'] ?? '', $p['id']) ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-6 col-md-2"><select name="billing_mode" class="form-select"><option value=""><?= e(__('customers.billing')) ?>: <?= e(__('common.all')) ?></option>
        <?php foreach (['fixed_monthly','calendar','anniversary'] as $m): ?><option value="<?= $m ?>"<?= selected($filters['billing_mode'] ?? '', $m) ?>><?= e(__('customers.mode.' . $m)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="mt-2"><button class="btn btn-sm btn-primary"><?= e(__('common.filter')) ?></button> <button type="button" class="btn btn-sm btn-link" data-reset><?= e(__('common.reset')) ?></button></div>
  </form>
  <div class="card" data-list-target><?= \App\Core\View::partial('customers/_table', compact('result', 'filters')) ?></div>
</div>
