<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.payments'), 'url' => '/payments'],
]]) ?>
<div class="page-head"><h1><?= e(__('nav.payments')) ?></h1><?php if (can('payments.collect')): ?><a class="btn btn-primary" href="<?= e(url('/payments/create')) ?>"><i class="bi bi-cash-coin me-1"></i><?= e(__('payments.collect')) ?></a><?php endif; ?></div>
<div data-ajax-list>
  <form data-filter class="card card-body mb-3" action="<?= e(url('/payments')) ?>" method="get"><div class="row g-2">
    <div class="col-md-3"><input type="search" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="<?= e(__('payments.receipt')) ?> / <?= e(__('common.name')) ?> / <?= e(__('payments.txn')) ?>"></div>
    <div class="col-6 col-md-2"><select name="method" class="form-select"><option value=""><?= e(__('payments.method')) ?>: <?= e(__('common.all')) ?></option><?php foreach (\App\Services\PaymentService::METHODS as $m): ?><option value="<?= $m ?>"<?= selected($filters['method'] ?? '', $m) ?>><?= e(__('payments.method.' . $m)) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-2"><select name="status" class="form-select"><option value=""><?= e(__('common.status')) ?>: <?= e(__('common.all')) ?></option><?php foreach (['completed', 'reversed'] as $s): ?><option value="<?= $s ?>"<?= selected($filters['status'] ?? '', $s) ?>><?= e(__('inv.' . $s)) ?></option><?php endforeach; ?></select></div>
    <div class="col-6 col-md-2"><input type="date" name="from" class="form-control" value="<?= e($filters['from'] ?? '') ?>"></div><div class="col-6 col-md-2"><input type="date" name="to" class="form-control" value="<?= e($filters['to'] ?? '') ?>"></div>
    <div class="col-md-1"><button type="button" class="btn btn-link" data-reset><?= e(__('common.reset')) ?></button></div></div></form>
  <div class="card" data-list-target><?= \App\Core\View::partial('payments/_table', compact('result', 'filters', 'totals')) ?></div>
</div>
