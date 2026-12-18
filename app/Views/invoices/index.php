<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.invoices'), 'url' => '/invoices'],
]]) ?>
<div class="page-head"><h1><?= e(__('nav.invoices')) ?></h1><?php if (can('invoices.create')): ?><a class="btn btn-primary" href="<?= e(url('/invoices/create')) ?>"><i class="bi bi-plus-lg me-1"></i><?= e(__('invoices.new')) ?></a><?php endif; ?></div>
<div data-ajax-list>
  <form data-filter class="card card-body mb-3" action="<?= e(url('/invoices')) ?>" method="get"><div class="row g-2">
    <div class="col-md-3"><input type="search" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="<?= e(__('invoices.number')) ?> / <?= e(__('common.name')) ?> / <?= e(__('common.phone')) ?>"></div>
    <div class="col-6 col-md-2"><select name="status" class="form-select"><option value=""><?= e(__('common.status')) ?>: <?= e(__('common.all')) ?></option><option value="open"<?= selected($filters['status'] ?? '', 'open') ?>><?= e(__('inv.open')) ?></option>
      <?php foreach (['issued', 'partially_paid', 'overdue', 'paid', 'void'] as $s): ?><option value="<?= $s ?>"<?= selected($filters['status'] ?? '', $s) ?>><?= e(__('inv.' . $s)) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-2"><select name="mode" class="form-select"><option value=""><?= e(__('customers.billing')) ?>: <?= e(__('common.all')) ?></option><?php foreach (['fixed_monthly', 'calendar', 'anniversary'] as $m): ?><option value="<?= $m ?>"<?= selected($filters['mode'] ?? '', $m) ?>><?= e(__('customers.mode.' . $m)) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-2"><input type="date" name="from" class="form-control" value="<?= e($filters['from'] ?? '') ?>" aria-label="<?= e(__('audit.from')) ?>"></div>
    <div class="col-6 col-md-2"><input type="date" name="to" class="form-control" value="<?= e($filters['to'] ?? '') ?>" aria-label="<?= e(__('audit.to')) ?>"></div>
    <div class="col-md-1"><button type="button" class="btn btn-link" data-reset><?= e(__('common.reset')) ?></button></div></div>
    <?php if (!empty($filters['customer_id'])): ?><input type="hidden" name="customer_id" value="<?= e($filters['customer_id']) ?>"><?php endif; ?></form>
  <div class="card" data-list-target><?= \App\Core\View::partial('invoices/_table', compact('result', 'filters', 'totals')) ?></div>
</div>
