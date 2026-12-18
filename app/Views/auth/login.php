<?php $flashes = \App\Core\Session::pullFlash(); ?>
<div class="auth-wrap">
  <section class="auth-art">
    <svg class="wave" viewBox="0 0 600 800" preserveAspectRatio="none" aria-hidden="true"><path d="M0 560C120 520 180 600 300 560S480 480 600 520V800H0Z" fill="#13315c"/><path d="M0 640C140 600 200 690 330 640S500 580 600 610V800H0Z" fill="#0f9d9a" opacity=".55"/></svg>
    <img src="https://github.com/osman149/ispman/blob/main/public/assets/img/ispman.png" alt="BOL" width="56" height="56" class="mb-4" style="position:relative">
    <h2>Baizid Online</h2><p><?= e(__('auth.tagline')) ?></p>
  </section>
  <section class="auth-form"><div class="box">
    <h1 class="h3 mb-1"><?= e(__('auth.title')) ?></h1><p class="text-muted mb-4"><?= e(__('app.name')) ?></p>
    <?= \App\Core\View::partial('partials/flash', ['flashes' => $flashes]) ?>
    <form method="post" action="<?= e(url('/login')) ?>" autocomplete="on"><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label" for="username"><?= e(__('auth.username')) ?></label><input class="form-control" id="username" name="username" value="<?= old($old, 'username') ?>" required autofocus autocomplete="username"></div>
      <div class="mb-4"><label class="form-label" for="password"><?= e(__('auth.password')) ?></label><input type="password" class="form-control" id="password" name="password" required autocomplete="current-password"></div>
      <button class="btn btn-primary w-100"><?= e(__('auth.submit')) ?></button>
    </form>
    <div class="mt-4 text-center small"><?php foreach (\App\Core\Config::get('locales') as $c => $l): ?><a class="mx-2" href="<?= e(url('/lang/' . $c)) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
  </div></section>
</div>
