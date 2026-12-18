<?php
$s = $r['snapshot'];
$fc = $r['forecast'];
$ch = $r['churn'];
$ac = $r['anomaly_counts'];
$src = $s['revenue'];
$rc = $s['receivables'];
$cu = $s['customers'];
$tk = $s['tickets'];
$rt = $s['routers'];
$metrics = [
    __('ai.kpi.active_customers') => num($cu['active']) . ' / ' . num($cu['total']),
    __('dashboard.suspended')     => num($cu['suspended']),
    __('status.disconnected')     => num($cu['disconnected']),
    __('dashboard.awaiting')      => num($cu['pending_install']),
    __('dashboard.new_customers') => num($cu['new_this_month']),
    __('payments.total_collected') . ' — ' . fmt_date(date('Y-m-d')) => money($src['today']),
    __('dashboard.collected')    => money($src['month']),
    __('common.total') . ' ' . __('nav.payments') => num($src['month_count']),
    __('ai.next_month')          => money($fc['next_forecast']),
    __('ai.kpi.outstanding')     => money($rc['outstanding']) . ' (' . num($rc['outstanding_count']) . ')',
    __('dashboard.overdue_invoices') => money($rc['overdue']) . ' (' . num($rc['overdue_count']) . ')',
    __('ai.kpi.open_tickets')    => num($tk['open']) . ' (' . __('dashboard.urgent_tickets') . ': ' . num($tk['urgent']) . ')',
    __('ai.kpi.routers_online')  => num($rt['online']) . ' / ' . num($rt['total']),
    __('ai.kpi.anomalies')       => num($ac['total']) . ' (' . __('ai.severity.high') . ': ' . num($ac['high']) . ')',
    __('inventory.low_stock')    => num($s['inventory']['low_stock']),
];
?>
<div class="page-head">
  <h1><?= e(__('ai.reports')) ?></h1>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai')) ?>"><i class="bi bi-grid me-1"></i><?= e(__('ai.title')) ?></a>
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai/reports')) ?>"><i class="bi bi-arrow-clockwise me-1"></i><?= e(__('ai.refresh')) ?></a>
    <a class="btn btn-outline-danger" href="<?= e(url('/ai/reports/pdf')) ?>" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf me-1"></i><?= e(__('ai.download_pdf')) ?></a>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.reports_desc2')) ?> <span class="text-body-secondary"><?= e(__('ai.generated_at')) ?>: <?= e(fmt_datetime($r['generated_at'])) ?></span></p>

<div class="card mb-3">
  <div class="card-header"><i class="bi bi-clipboard-data me-1"></i><?= e(__('ai.executive_summary')) ?></div>
  <div class="card-body">
    <ol class="mb-0 ps-3">
      <?php foreach ($r['narrative'] as $line): ?>
        <li class="mb-2"><?= e($line) ?></li>
      <?php endforeach; ?>
    </ol>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-speedometer2 me-1"></i><?= e(__('ai.key_metrics')) ?></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th><?= e(__('ai.metric')) ?></th><th class="text-end"><?= e(__('ai.value')) ?></th></tr></thead>
            <tbody>
              <?php foreach ($metrics as $label => $value): ?>
                <tr><td><?= e($label) ?></td><td class="text-end"><?= e($value) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-graph-up-arrow me-1"></i><?= e(__('ai.revenue_forecast')) ?></span>
        <a class="small" href="<?= e(url('/ai/forecast')) ?>"><?= e(__('ai.view_details')) ?></a>
      </div>
      <div class="card-body">
        <div class="d-flex justify-content-between py-2 border-bottom"><span><?= e(__('ai.next_month')) ?></span><strong><?= e(money($fc['next_forecast'])) ?></strong></div>
        <div class="d-flex justify-content-between py-2 border-bottom"><span><?= e(__('ai.three_months')) ?></span><strong><?= e(money($fc['forecast_values'][count($fc['forecast_values']) - 1] ?? 0)) ?></strong></div>
        <div class="d-flex justify-content-between py-2 border-bottom"><span><?= e(__('ai.avg_monthly')) ?></span><strong><?= e(money($fc['avg_monthly'])) ?></strong></div>
        <div class="d-flex justify-content-between py-2"><span><?= e(__('ai.confidence')) ?></span><strong><?= e(num($fc['confidence'])) ?>% · <?= e(__('ai.trend.' . $fc['trend'])) ?></strong></div>
        <div class="small text-muted mt-2"><?= e(__('ai.forecast_method')) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-person-dash me-1"></i><?= e(__('ai.churn_risk')) ?> — <?= e(__('ai.risk.high')) ?>: <?= e(num($ch['high'])) ?>, <?= e(__('ai.risk.medium')) ?>: <?= e(num($ch['medium'])) ?></span>
        <a class="small" href="<?= e(url('/ai/churn')) ?>"><?= e(__('ai.view_details')) ?></a>
      </div>
      <div class="card-body p-0">
        <?php if ($ch['top']): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead><tr><th><?= e(__('ai.customer')) ?></th><th><?= e(__('ai.score')) ?></th><th><?= e(__('ai.risk')) ?></th><th class="text-end"><?= e(__('ai.outstanding_amt')) ?></th></tr></thead>
              <tbody>
                <?php foreach (array_slice($ch['top'], 0, 5) as $c): ?>
                  <tr>
                    <td><a href="<?= e(url('/customers/' . (int) $c['id'])) ?>"><?= e($c['full_name']) ?></a><div class="small text-muted"><?= e($c['phone']) ?></div></td>
                    <td><?= e(num($c['score'])) ?></td>
                    <td><span class="badge text-bg-<?= $c['risk'] === 'high' ? 'danger' : ($c['risk'] === 'medium' ? 'warning' : 'secondary') ?>"><?= e(__('ai.risk.' . $c['risk'])) ?></span></td>
                    <td class="text-end"><?= e(money($c['outstanding'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="p-4 text-center text-muted small"><?= e(__('ai.no_risks')) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-activity me-1"></i><?= e(__('ai.network_anomalies')) ?> — <?= e(__('ai.severity.high')) ?>: <?= e(num($ac['high'])) ?>, <?= e(__('ai.severity.medium')) ?>: <?= e(num($ac['medium'])) ?></span>
        <a class="small" href="<?= e(url('/ai/anomalies')) ?>"><?= e(__('ai.view_details')) ?></a>
      </div>
      <div class="card-body p-0">
        <?php if ($r['anomalies']): ?>
          <ul class="list-group list-group-flush">
            <?php foreach (array_slice($r['anomalies'], 0, 6) as $a): ?>
              <li class="list-group-item">
                <span class="badge text-bg-<?= $a['severity'] === 'high' ? 'danger' : ($a['severity'] === 'medium' ? 'warning' : 'secondary') ?> me-1"><?= e(__('ai.severity.' . $a['severity'])) ?></span>
                <strong class="small"><?= e($a['title']) ?></strong>
                <div class="small text-muted"><?= e($a['message']) ?></div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <div class="p-4 text-center text-muted small"><?= e(__('ai.no_anomalies')) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
