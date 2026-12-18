<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.settings'), 'url' => '/settings'],
  ['label' => __('settings.system'), 'url' => null],
]]) ?>
<div class="page-head"><h1><?= e(__('settings.system')) ?></h1><a class="btn btn-outline-secondary" href="<?= e(url('/settings')) ?>"><?= e(__('common.back')) ?></a></div>
<div class="row g-3"><div class="col-lg-8"><div class="card"><ul class="list-group list-group-flush">
<?php foreach ($checks as [$label, $ok, $detail]): ?><li class="list-group-item d-flex gap-3"><i class="bi <?= $ok ? 'bi-check-circle-fill check-ok' : 'bi-x-circle-fill check-bad' ?>"></i><div><div class="fw-medium"><?= e($label) ?></div><div class="small text-muted"><?= e($detail) ?></div></div></li><?php endforeach; ?></ul></div></div>
<div class="col-lg-4"><div class="card"><div class="card-header"><?= e(__('settings.migrations')) ?></div><ul class="list-group list-group-flush"><li class="list-group-item small text-muted">v<?= e($version) ?> · PHP <?= e($php) ?></li>
<?php $pend = count(array_filter($migrations, fn($m) => !$m['applied'])); if ($pend): ?><li class="list-group-item"><form method="post" action="<?= e(url('/settings/migrate')) ?>" data-confirm="<?= e(__('settings.migrate_confirm')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary"><?= e(__('settings.apply_migrations', ['n' => $pend])) ?></button></form></li><?php endif; ?>
<?php foreach ($migrations as $m): ?><li class="list-group-item d-flex justify-content-between small"><code><?= e($m['file']) ?></code><span class="<?= $m['applied'] ? 'check-ok' : 'check-warn' ?>"><?= e($m['applied'] ? __('settings.applied') : __('settings.pending')) ?></span></li><?php endforeach; ?></ul></div></div></div>
