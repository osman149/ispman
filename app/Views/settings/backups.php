<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.settings'), 'url' => '/settings'],
  ['label' => __('settings.backups'), 'url' => null],
]]) ?>
<div class="page-head"><h1><?= e(__('settings.backups')) ?></h1><form method="post" action="<?= e(url('/settings/backups')) ?>"><?= csrf_field() ?><button class="btn btn-primary"><i class="bi bi-database-down me-1"></i><?= e(__('settings.backup_now')) ?></button></form></div>
<div class="alert alert-info"><?= e(__('settings.backup_cron')) ?><br><code>/usr/local/bin/php <?= e(BASE_PATH) ?>/bin/backup.php</code></div>
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th><?= e(__('common.created')) ?></th><th>File</th><th><?= e(__('settings.size')) ?></th><th>SHA-256</th><th></th></tr></thead><tbody>
<?php foreach ($backups as $b): ?><tr><td class="text-nowrap"><?= e(fmt_datetime($b['created_at'])) ?></td><td><code><?= e($b['file_name']) ?></code> <span class="badge text-bg-secondary"><?= e($b['trigger_type']) ?></span></td><td><?= e(num(number_format($b['size_bytes'] / 1024, 1))) ?> KB</td><td><small class="text-muted"><?= e(substr($b['sha256'], 0, 16)) ?>…</small></td>
<td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/settings/backups/' . $b['file_name'])) ?>"><i class="bi bi-download me-1"></i><?= e(__('settings.download')) ?></a></td></tr><?php endforeach; ?>
<?php if (!$backups): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= e(__('settings.no_backups')) ?></td></tr><?php endif; ?></tbody></table></div></div>
