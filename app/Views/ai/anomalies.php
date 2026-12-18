<div class="page-head">
  <h1><?= e(__('ai.anomalies')) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai')) ?>"><i class="bi bi-grid me-1"></i><?= e(__('ai.title')) ?></a>
    <a class="btn btn-primary" href="<?= e(url('/ai/assistant')) ?>"><i class="bi bi-chat-dots me-1"></i><?= e(__('ai.ask_assistant')) ?></a>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.anomalies_desc')) ?></p>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-4"><div class="kpi rose"><div class="v"><?= e(num($counts['high'])) ?></div><div class="l"><?= e(__('ai.severity.high')) ?></div></div></div>
  <div class="col-6 col-xl-4"><div class="kpi amber"><div class="v"><?= e(num($counts['medium'])) ?></div><div class="l"><?= e(__('ai.severity.medium')) ?></div></div></div>
  <div class="col-6 col-xl-4"><div class="kpi slate"><div class="v"><?= e(num($counts['low'])) ?></div><div class="l"><?= e(__('ai.severity.low')) ?></div></div></div>
</div>

<div class="card">
  <div class="card-header"><?= e(__('ai.anomalies')) ?></div>
  <div class="card-body p-0">
    <?php if ($rows): ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th><?= e(__('ai.severity')) ?></th>
              <th><?= e(__('ai.type')) ?></th>
              <th><?= e(__('ai.detail')) ?></th>
              <th><?= e(__('ai.router')) ?></th>
              <th><?= e(__('ai.when')) ?></th>
              <th class="text-end"><?= e(__('ai.view_details')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $a): ?>
              <tr>
                <td><span class="badge text-bg-<?= $a['severity'] === 'high' ? 'danger' : ($a['severity'] === 'medium' ? 'warning' : 'secondary') ?>"><?= e(__('ai.severity.' . $a['severity'])) ?></span></td>
                <td><span class="fw-medium"><?= e($a['title']) ?></span></td>
                <td><?= e($a['message']) ?></td>
                <td><?= e($a['router'] ?? '—') ?></td>
                <td class="small text-muted text-nowrap"><?= e($a['when'] ? fmt_datetime($a['when']) : '—') ?></td>
                <td class="text-end">
                  <?php if (!empty($a['link'])): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(url($a['link'])) ?>" aria-label="<?= e(__('ai.view_details')) ?>"><i class="bi bi-box-arrow-up-right"></i></a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="p-5 text-center text-muted">
        <i class="bi bi-shield-check fs-2"></i>
        <p class="small mb-0 mt-2"><?= e(__('ai.no_anomalies')) ?></p>
      </div>
    <?php endif; ?>
  </div>
</div>
