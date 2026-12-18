<div class="d-flex align-items-center justify-content-center" style="min-height:100vh"><div class="text-center p-4" style="max-width:460px">
  <div class="display-1 fw-semibold" style="color:var(--bol-blue)"><?= e($code) ?></div>
  <h1 class="h4"><?= e($title) ?></h1><?php if ($message): ?><p class="text-muted"><?= e($message) ?></p><?php endif; ?>
  <a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(__('errors.home')) ?></a>
</div></div>
