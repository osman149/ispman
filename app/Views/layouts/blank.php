<?php use App\Core\Lang; ?><!doctype html>
<html lang="<?= e(Lang::locale()) ?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title ?? '') ?> · <?= e(__('app.name')) ?></title>
<link rel="icon" href="<?= e(asset('../favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>"><link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons.min.css')) ?>"><link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head><body>
<?= $content ?>
<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script><script src="<?= e(asset('js/app.js')) ?>"></script>
</body></html>
