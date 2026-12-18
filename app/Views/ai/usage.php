<div class="page-head">
  <h1><?= e(__('ai.usage_logs')) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai')) ?>"><i class="bi bi-grid me-1"></i><?= e(__('ai.title')) ?></a>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.usage_desc')) ?></p>

<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="bi bi-bar-chart me-1"></i><?= e(__('ai.usage_stats')) ?></h5>
    <div class="small text-muted"><?= e(__('ai.total_requests', ['count' => $totals['c'] ?? 0])) ?> &middot; <?= e(__('ai.total_latency', ['ms' => $totals['t'] ?? 0])) ?></div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th><?= e(__('common.when')) ?></th>
            <th><?= e(__('ai.provider')) ?></th>
            <th><?= e(__('ai.model')) ?></th>
            <th><?= e(__('ai.endpoint')) ?></th>
            <th><?= e(__('common.status')) ?></th>
            <th class="text-end"><?= e(__('ai.latency_ms')) ?></th>
            <th><?= e(__('ai.user')) ?></th>
            <th><?= e(__('ai.request_snippet')) ?></th>
            <th><?= e(__('ai.response_snippet')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($logs): ?>
            <?php foreach ($logs as $l): ?>
              <tr>
                <td class="small text-muted"><?= e(fmt_datetime($l['created_at'])) ?></td>
                <td><?= e($l['provider']) ?></td>
                <td><?= e($l['model']) ?></td>
                <td class="small"><?= e($l['endpoint']) ?></td>
                <td>
                  <span class="badge text-bg-<?= $l['status'] === 'success' ? 'success' : ($l['status'] === 'error' ? 'danger' : 'warning') ?>">
                    <?= e(__('ai.status.' . $l['status'])) ?>
                  </span>
                </td>
                <td class="text-end"><?= e((int) $l['latency_ms']) ?> ms</td>
                <td><?= e($l['user_name'] ?? '—') ?></td>
                <td class="small text-truncate" style="max-width: 200px;"><?= e($l['request_snippet'] ?? '') ?></td>
                <td class="small text-truncate" style="max-width: 200px;"><?= e($l['response_snippet'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td class="text-center text-muted" colspan="9"><?= e(__('ai.no_usage')) ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>