<?php $flashes = \App\Core\Session::pullFlash(); $steps = [1 => 'install.step1', 2 => 'install.step2', 3 => 'install.step3']; ?>
<div class="container py-5" style="max-width:760px">
  <div class="d-flex align-items-center gap-3 mb-4"><img src="https://github.com/osman149/ispman/blob/main/public/assets/img/ispman.png" width="48" height="48" alt=""><div><h1 class="h4 mb-0"><?= e(__('install.title')) ?></h1><div class="text-muted small">v<?= e(\App\Core\Config::get('version')) ?></div></div>
    <div class="ms-auto small"><?php foreach (\App\Core\Config::get('locales') as $c => $l): ?><a class="ms-2" href="<?= e(url('/lang/' . $c)) ?>"><?= e($l) ?></a><?php endforeach; ?></div></div>
  <div class="wizard-steps"><?php foreach ($steps as $n => $k): ?><span class="<?= $n < $step ? 'done' : ($n === $step ? 'on' : '') ?>"><?= $n ?>. <?= e(__($k)) ?></span><?php endforeach; ?></div>
  <?= \App\Core\View::partial('partials/flash', ['flashes' => $flashes]) ?>
  <?php if ($step === 1): ?>
    <div class="card"><ul class="list-group list-group-flush"><?php foreach ($checks as [$label, $ok, $detail, $blocking]): ?><li class="list-group-item d-flex gap-3"><i class="bi <?= $ok ? 'bi-check-circle-fill check-ok' : ($blocking ? 'bi-x-circle-fill check-bad' : 'bi-exclamation-triangle-fill check-warn') ?>"></i><div class="flex-grow-1"><?= e($label) ?></div><small class="text-muted"><?= e($detail) ?><?= !$ok && $blocking ? ' · Required' : '' ?></small></li><?php endforeach; ?></ul></div>
    <div class="mt-3"><?php if ($canContinue): ?><a class="btn btn-primary" href="<?= e(url('/install/database')) ?>"><?= e(__('install.continue')) ?></a><?php else: ?><div class="alert alert-danger"><?= e(__('install.fix_blocking')) ?></div><a class="btn btn-outline-secondary" href="<?= e(url('/install')) ?>">Re-check</a><?php endif; ?></div>
  <?php elseif ($step === 2): ?>
    <form method="post" action="<?= e(url('/install/database')) ?>" class="card card-body"><?= csrf_field() ?><div class="row g-3">
      <div class="col-md-8"><label class="form-label"><?= e(__('install.host')) ?></label><input class="form-control" name="host" value="<?= e($db['host']) ?>" required></div><div class="col-md-4"><label class="form-label">Port</label><input class="form-control" name="port" value="<?= e($db['port']) ?>"></div>
      <div class="col-12"><label class="form-label"><?= e(__('install.dbname')) ?></label><input class="form-control" name="name" value="<?= e($db['name']) ?>" required></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('install.dbuser')) ?></label><input class="form-control" name="user" value="<?= e($db['user']) ?>" required autocomplete="off"></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('install.dbpass')) ?></label><input type="password" class="form-control" name="pass" autocomplete="new-password"></div></div>
      <div class="mt-3"><button class="btn btn-primary"><?= e(__('install.continue')) ?></button></div></form>
  <?php else: ?>
    <form method="post" action="<?= e(url('/install/account')) ?>" class="card card-body" novalidate><?= csrf_field() ?><div class="row g-3">
      <div class="col-12"><label class="form-label"><?= e(__('install.company')) ?></label><input class="form-control<?= is_invalid($errors, 'company_name') ?>" name="company_name" value="<?= old($old, 'company_name', 'Baizid Online (BOL)') ?>"><?= err($errors, 'company_name') ?></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('install.admin_name')) ?></label><input class="form-control<?= is_invalid($errors, 'admin_name') ?>" name="admin_name" value="<?= old($old, 'admin_name') ?>"><?= err($errors, 'admin_name') ?></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('install.admin_user')) ?></label><input class="form-control<?= is_invalid($errors, 'admin_username') ?>" name="admin_username" value="<?= old($old, 'admin_username', 'admin') ?>" autocomplete="off"><?= err($errors, 'admin_username') ?></div>
      <div class="col-12"><label class="form-label"><?= e(__('install.admin_email')) ?></label><input type="email" class="form-control<?= is_invalid($errors, 'admin_email') ?>" name="admin_email" value="<?= old($old, 'admin_email') ?>"><?= err($errors, 'admin_email') ?></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('install.admin_pass')) ?></label><input type="password" class="form-control<?= is_invalid($errors, 'password') ?>" name="password" autocomplete="new-password"><?= err($errors, 'password') ?></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('install.admin_pass_confirm')) ?></label><input type="password" class="form-control" name="password_confirmation" autocomplete="new-password"></div>
      <div class="col-md-6"><label class="form-label"><?= e(__('install.default_locale')) ?></label><select class="form-select" name="locale"><?php foreach (\App\Core\Config::get('locales') as $c => $l): ?><option value="<?= $c ?>"<?= selected(\App\Core\Lang::locale(), $c) ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="demo" name="demo" value="1"<?= checked($old['demo'] ?? 0) ?>><label class="form-check-label" for="demo"><?= e(__('install.demo')) ?></label></div></div></div>
      <div class="mt-3"><button class="btn btn-primary"><?= e(__('install.run')) ?></button></div></form>
  <?php endif; ?>
</div>
