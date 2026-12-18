<?php
use App\Core\{Auth, Lang, Session};
$title = $title ?? 'BOL ISP Manager';
$active = $active ?? 'direct';
?><!doctype html>
<html lang="<?= e(Lang::locale()) ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> · BOL ISP Manager</title>
<link rel="icon" href="<?= e(asset('../favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<style>
  .nav-direct { background: #0f1c2e; }
  .nav-direct .nav-link { color: #cbd5e1; }
  .nav-direct .nav-link:hover, .nav-direct .nav-link.active { color: #ffffff; background: rgba(255,255,255,0.05); }
  .brand-direct { color: #ffffff; font-weight: 700; letter-spacing: 0.5px; }
  .card-direct { border: none; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
  .status-badge { font-size: 0.75rem; }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark nav-direct">
  <div class="container-xxl">
    <a class="navbar-brand brand-direct" href="<?= e(url('/direct/dashboard')) ?>"><i class="bi bi-router me-2"></i>BOL Network</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#directNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="directNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link <?= $active==='dashboard'?'active':'' ?>" href="<?= e(url('/direct/dashboard')) ?>"><i class="bi bi-speedometer2 me-1"></i><?= e(__('net.dashboard')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= $active==='routers'?'active':'' ?>" href="<?= e(url('/direct/routers')) ?>"><i class="bi bi-router me-1"></i><?= e(__('routers.index')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= $active==='pppoe'?'active':'' ?>" href="<?= e(url('/direct/pppoe')) ?>"><i class="bi bi-people-fill me-1"></i><?= e(__('net.pppoe')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= $active==='hotspot'?'active':'' ?>" href="<?= e(url('/direct/hotspot')) ?>"><i class="bi bi-wifi me-1"></i><?= e(__('net.hotspot')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= $active==='jobs'?'active':'' ?>" href="<?= e(url('/direct/jobs')) ?>"><i class="bi bi-list-task me-1"></i><?= e(__('net.job_queue')) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= $active==='reconcile'?'active':'' ?>" href="<?= e(url('/direct/reconcile')) ?>"><i class="bi bi-arrow-repeat me-1"></i><?= e(__('net.reconciliation')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('/direct/diagnostic')) ?>"><i class="bi bi-patch-check me-1"></i><?= e(__('net.diagnostic')) ?></a></li>
      </ul>
      <div class="d-flex align-items-center">
        <span class="navbar-text me-3 small text-light"><i class="bi bi-person me-1"></i><?= e(Auth::user()['name'] ?? 'Admin') ?></span>
        <a class="btn btn-sm btn-outline-light" href="<?= e(url('/logout')) ?>"><?= e(__('common.logout')) ?></a>
      </div>
    </div>
  </div>
</nav>

<main class="py-4">
  <div class="container-xxl">
    <?php foreach (\App\Core\Session::pullFlash() as $f): ?>
      <div class="alert alert-<?= e($f['type']) === 'danger' ? 'danger' : ($f['type'] === 'warning' ? 'warning' : 'success') ?> alert-dismissible fade show" role="alert"><?= e($f['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
    <?php endforeach; ?>
    <?= $content ?>
  </div>
</main>

<footer class="border-top mt-5 py-4 text-muted small">
  <div class="container-xxl text-center">
    &copy; <?= date('Y') ?> Baizid Online (BOL) · Direct API-SSL (No Network Agent)
  </div>
</footer>

<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?= $scripts ?? '' ?>
</body></html>
