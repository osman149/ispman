<?php
use App\Core\{Lang, Request};
$title = $title ?? 'BOL ISP Manager';
$c = Session::get('portal_customer');
?><!doctype html>
<html lang="<?= e(Lang::locale()) ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> · BOL Customer Portal</title>
<link rel="icon" href="<?= e(asset('../favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/portal.css')) ?>">
</head>
<body class="portal-page">
<nav class="portal-topbar">
  <div class="container-xxl">
    <div class="d-flex align-items-center justify-content-between">
      <a class="portal-brand" href="<?= e(url('/portal/dashboard')) ?>">
        <img src="https://github.com/osman149/ispman/blob/main/public/assets/img/ispman.png" alt="" width="32" height="32">
        <span><b>BOL</b><small>Customer Portal</small></span>
      </a>
      <?php if ($c): ?>
        <div class="d-flex align-items-center gap-3">
          <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/portal/tickets/create')) ?>"><i class="bi bi-headset me-1"></i><?= e(__('portal.new_ticket')) ?></a>
          <a class="btn btn-sm btn-primary" href="<?= e(url('/portal/profile')) ?>"><i class="bi bi-person me-1"></i><?= e(e($c['full_name'] ?? '')) ?></a>
          <form method="post" action="<?= e(url('/portal/logout')) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-danger"><i class="bi bi-box-arrow-right me-1"></i><?= e(__('common.logout')) ?></button></form>
        </div>
      <?php else: ?>
        <a class="btn btn-sm btn-primary" href="<?= e(url('/portal/login')) ?>"><?= e(__('portal.sign_in')) ?></a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/portal/register')) ?>"><?= e(__('portal.register')) ?></a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main class="portal-main">
  <div class="container-xxl">
    <?php foreach (\App\Core\Session::pullFlash() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert"><?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endforeach; ?>
    <?= $content ?>
  </div>
</main>

<footer class="portal-footer">
  <div class="container-xxl">
    <div class="text-center py-3 text-muted small">
      &copy; <?= date('Y') ?> Baizid Online (BOL) &mdash; <?= e(__('portal.tagline')) ?>
    </div>
  </div>
</footer>

<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?= $scripts ?? '' ?>
</body>
</html>
