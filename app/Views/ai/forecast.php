<?php $charts = true; ?>
<div class="page-head">
  <h1><?= e(__('ai.forecast')) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai')) ?>"><i class="bi bi-grid me-1"></i><?= e(__('ai.title')) ?></a>
    <a class="btn btn-primary" href="<?= e(url('/ai/assistant')) ?>"><i class="bi bi-chat-dots me-1"></i><?= e(__('ai.ask_assistant')) ?></a>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.forecast_desc')) ?></p>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="kpi teal"><div class="v"><?= e(money($fc['next_forecast'])) ?></div><div class="l"><?= e(__('ai.next_month')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi blue"><div class="v"><?= e(money($fc['forecast_values'][count($fc['forecast_values']) - 1] ?? 0)) ?></div><div class="l"><?= e(__('ai.three_months')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi navy"><div class="v"><?= e(money($fc['avg_monthly'])) ?></div><div class="l"><?= e(__('ai.avg_monthly')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi amber"><div class="v"><?= e(num($fc['confidence'])) ?>%</div><div class="l"><?= e(__('ai.confidence')) ?> · <?= e(__('ai.trend.' . $fc['trend'])) ?> (<?= e(num($fc['trend_percent'])) ?>%)</div></div></div>
</div>

<div class="card mb-3">
  <div class="card-header"><?= e(__('ai.forecast')) ?></div>
  <div class="card-body">
    <canvas id="chForecast" height="100" aria-label="<?= e(__('ai.forecast')) ?>"></canvas>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header"><?= e(__('ai.chart_history')) ?></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th><?= e(__('ai.month')) ?></th><th class="text-end"><?= e(__('ai.actual')) ?></th></tr></thead>
            <tbody>
              <?php foreach ($fc['history_labels'] as $i => $label): ?>
                <tr><td><?= e($label) ?></td><td class="text-end"><?= e(money($fc['history_values'][$i])) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header"><?= e(__('ai.forecast_table')) ?></div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th><?= e(__('ai.month')) ?></th><th class="text-end"><?= e(__('ai.projected')) ?></th></tr></thead>
            <tbody>
              <?php foreach ($fc['forecast_labels'] as $i => $label): ?>
                <tr><td><?= e($label) ?></td><td class="text-end"><?= e(money($fc['forecast_values'][$i])) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="card-footer bg-transparent small text-muted"><?= e(__('ai.forecast_method')) ?></div>
    </div>
  </div>
</div>

<?php ob_start(); ?>
<script>
(function () {
  const el = document.getElementById('chForecast');
  if (!el || typeof Chart === 'undefined') return;
  new Chart(el, {
    type: 'line',
    data: {
      labels: <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
      datasets: [
        {
          label: <?= json_encode(__('ai.chart_history'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
          data: <?= json_encode($chartActual) ?>,
          borderColor: '#1766c2', backgroundColor: 'rgba(23,102,194,.1)', fill: true, tension: .3, spanGaps: true, pointRadius: 3
        },
        {
          label: <?= json_encode(__('ai.chart_projection'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
          data: <?= json_encode($chartProjected) ?>,
          borderColor: '#0f9d9a', backgroundColor: 'rgba(15,157,154,.1)', borderDash: [6, 4], fill: true, tension: .3, spanGaps: true, pointRadius: 3
        }
      ]
    },
    options: {
      plugins: { legend: { position: 'bottom' } },
      scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return Number(v).toLocaleString(); } } } }
    }
  });
})();
</script>
<?php $scripts = ob_get_clean(); ?>
