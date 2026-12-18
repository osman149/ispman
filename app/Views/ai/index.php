<div class="page-head">
  <h1><?= e(__('nav.ai')) ?></h1>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-primary" href="<?= e(url('/ai/assistant')) ?>"><i class="bi bi-chat-dots me-1"></i><?= e(__('ai.ask_assistant')) ?></a>
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai/reports')) ?>"><i class="bi bi-file-earmark-text me-1"></i><?= e(__('ai.reports')) ?></a>
    <?php if (can('ai.manage')): ?><a class="btn btn-outline-secondary" href="<?= e(url('/ai/settings')) ?>"><i class="bi bi-gear me-1"></i><?= e(__('ai.settings')) ?></a><?php endif; ?>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.subtitle')) ?></p>

<!-- Intelligence KPIs -->
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="kpi blue"><div class="v"><?= e(money($snapshot['revenue']['month'])) ?></div><div class="l"><?= e(__('ai.kpi.revenue_month')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi rose"><div class="v"><?= e(money($snapshot['receivables']['outstanding'])) ?></div><div class="l"><?= e(__('ai.kpi.outstanding')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi teal"><div class="v"><?= e(num($snapshot['customers']['active'])) ?></div><div class="l"><?= e(__('ai.kpi.active_customers')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi slate"><div class="v"><?= e(num($snapshot['tickets']['open'])) ?></div><div class="l"><?= e(__('ai.kpi.open_tickets')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi teal"><div class="v"><?= e(money($forecast['next_forecast'])) ?></div><div class="l"><?= e(__('ai.kpi.forecast_next')) ?> · <?= e(__('ai.trend.' . $forecast['trend'])) ?> (<?= e(num($forecast['trend_percent'])) ?>%)</div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi amber"><div class="v"><?= e(num($churnCounts['high'])) ?></div><div class="l"><?= e(__('ai.kpi.churn_high')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi rose"><div class="v"><?= e(num($anomalyCounts['total'])) ?></div><div class="l"><?= e(__('ai.kpi.anomalies')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi navy"><div class="v"><?= e(num($snapshot['routers']['online'])) ?> / <?= e(num($snapshot['routers']['total'])) ?></div><div class="l"><?= e(__('ai.kpi.routers_online')) ?></div></div></div>
</div>

<!-- Module cards -->
<div class="row g-3 mb-3">
  <div class="col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-2"><span class="badge text-bg-primary rounded-pill"><i class="bi bi-chat-dots"></i></span><h2 class="h6 mb-0"><?= e(__('ai.assistant')) ?></h2></div>
        <p class="text-muted small mb-0"><?= e(__('ai.assistant_desc')) ?></p>
      </div>
      <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= e($cfg['enabled'] && $cfg['api_key'] !== '' ? (\App\Services\AiService::PROVIDERS[$cfg['provider']] ?? $cfg['provider']) : __('ai.provider_disabled')) ?></small>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/ai/assistant')) ?>"><?= e(__('ai.open')) ?> <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-2"><span class="badge text-bg-success rounded-pill"><i class="bi bi-graph-up-arrow"></i></span><h2 class="h6 mb-0"><?= e(__('ai.forecast')) ?></h2></div>
        <p class="text-muted small mb-0"><?= e(__('ai.forecast_desc')) ?></p>
      </div>
      <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= e(__('ai.confidence')) ?>: <?= e(num($forecast['confidence'])) ?>%</small>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/ai/forecast')) ?>"><?= e(__('ai.open')) ?> <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-2"><span class="badge text-bg-warning rounded-pill"><i class="bi bi-person-dash"></i></span><h2 class="h6 mb-0"><?= e(__('ai.churn')) ?></h2></div>
        <p class="text-muted small mb-0"><?= e(__('ai.churn_desc')) ?></p>
      </div>
      <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= e(__('ai.risk.high')) ?>: <?= e(num($churnCounts['high'])) ?> · <?= e(__('ai.risk.medium')) ?>: <?= e(num($churnCounts['medium'])) ?></small>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/ai/churn')) ?>"><?= e(__('ai.open')) ?> <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-2"><span class="badge text-bg-danger rounded-pill"><i class="bi bi-activity"></i></span><h2 class="h6 mb-0"><?= e(__('ai.anomalies')) ?></h2></div>
        <p class="text-muted small mb-0"><?= e(__('ai.anomalies_desc')) ?></p>
      </div>
      <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= e(__('ai.severity.high')) ?>: <?= e(num($anomalyCounts['high'])) ?> · <?= e(__('ai.severity.medium')) ?>: <?= e(num($anomalyCounts['medium'])) ?></small>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/ai/anomalies')) ?>"><?= e(__('ai.open')) ?> <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-2"><span class="badge text-bg-secondary rounded-pill"><i class="bi bi-file-earmark-bar-graph"></i></span><h2 class="h6 mb-0"><?= e(__('ai.reports')) ?></h2></div>
        <p class="text-muted small mb-0"><?= e(__('ai.reports_desc')) ?></p>
      </div>
      <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= e(__('ai.generated_at')) ?>: <?= e(fmt_datetime(date('Y-m-d H:i:s'))) ?></small>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/ai/reports')) ?>"><?= e(__('ai.open')) ?> <i class="bi bi-arrow-right"></i></a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-2"><span class="badge text-bg-dark rounded-pill"><i class="bi bi-cpu"></i></span><h2 class="h6 mb-0"><?= e(__('ai.provider_status')) ?></h2></div>
        <p class="text-muted small mb-0"><?= e(__('ai.local_mode')) ?></p>
      </div>
      <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <?php if ($cfg['enabled'] && $cfg['api_key'] !== ''): ?>
          <span class="badge text-bg-success"><?= e(__('ai.provider_enabled')) ?>: <?= e(\App\Services\AiService::PROVIDERS[$cfg['provider']] ?? $cfg['provider']) ?></span>
        <?php else: ?>
          <span class="badge text-bg-secondary"><?= e(__('ai.provider_disabled')) ?></span>
        <?php endif; ?>
        <?php if (can('ai.manage')): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/ai/settings')) ?>"><?= e(__('ai.configure')) ?></a><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><?= e(__('ai.churn_top')) ?></span>
        <a class="small" href="<?= e(url('/ai/churn')) ?>"><?= e(__('ai.view_all')) ?></a>
      </div>
      <div class="card-body p-0">
        <?php if ($churnTop): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead><tr><th><?= e(__('ai.customer')) ?></th><th><?= e(__('ai.score')) ?></th><th><?= e(__('ai.risk')) ?></th><th class="text-end"><?= e(__('ai.outstanding_amt')) ?></th></tr></thead>
              <tbody>
                <?php foreach ($churnTop as $c): ?>
                  <tr>
                    <td><a href="<?= e(url('/customers/' . (int) $c['id'])) ?>" class="fw-medium"><?= e($c['full_name']) ?></a><div class="small text-muted"><?= e($c['phone']) ?></div></td>
                    <td><?= e(num($c['score'])) ?></td>
                    <td><span class="badge text-bg-<?= $c['risk'] === 'high' ? 'danger' : ($c['risk'] === 'medium' ? 'warning' : 'secondary') ?>"><?= e(__('ai.risk.' . $c['risk'])) ?></span></td>
                    <td class="text-end"><?= e(money($c['outstanding'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="p-4 text-center text-muted"><i class="bi bi-emoji-smile"></i><p class="small mb-0 mt-2"><?= e(__('ai.no_risks')) ?></p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><?= e(__('ai.anomaly_latest')) ?></span>
        <a class="small" href="<?= e(url('/ai/anomalies')) ?>"><?= e(__('ai.view_all')) ?></a>
      </div>
      <div class="card-body p-0">
        <?php if ($anomalies): ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($anomalies as $a): ?>
              <li class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <span class="badge text-bg-<?= $a['severity'] === 'high' ? 'danger' : ($a['severity'] === 'medium' ? 'warning' : 'secondary') ?> me-1"><?= e(__('ai.severity.' . $a['severity'])) ?></span>
                    <strong class="small"><?= e($a['title']) ?></strong>
                    <div class="small text-muted"><?= e($a['message']) ?></div>
                  </div>
                  <a class="btn btn-sm btn-outline-secondary" href="<?= e(url($a['link'])) ?>" aria-label="<?= e(__('ai.view_details')) ?>"><i class="bi bi-box-arrow-up-right"></i></a>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <div class="p-4 text-center text-muted"><i class="bi bi-shield-check"></i><p class="small mb-0 mt-2"><?= e(__('ai.no_anomalies')) ?></p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
