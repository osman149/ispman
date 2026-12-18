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
$docTitle = 'AI MANAGEMENT REPORT';
$docNo = 'Generated ' . date('d M Y H:i', strtotime($r['generated_at']));
?><!doctype html><html><head><meta charset="utf-8"><?= \App\Core\View::partial('pdf/_style') ?></head><body>
<?= \App\Core\View::partial('pdf/_head', compact('company', 'docTitle', 'docNo')) ?>
<div class="container mt-3">
  <h3 style="font-size:13px;color:#0b2545;margin:0 0 6px">Executive Summary</h3>
  <ol style="margin:0 0 14px 16px;padding:0">
    <?php foreach ($r['narrative'] as $line): ?><li style="margin-bottom:4px"><?= e($line) ?></li><?php endforeach; ?>
  </ol>

  <table style="margin-bottom:14px">
    <thead><tr><th style="width:55%">Key Metric</th><th>Value</th></tr></thead>
    <tbody>
      <tr><td>Customers (active / total)</td><td><?= e(num($cu['active'])) ?> / <?= e(num($cu['total'])) ?></td></tr>
      <tr><td>New customers this month</td><td><?= e(num($cu['new_this_month'])) ?></td></tr>
      <tr><td>Collections today</td><td><?= e(money_plain($src['today'])) ?></td></tr>
      <tr><td>Collections this month</td><td><?= e(money_plain($src['month'])) ?> (<?= e(num($src['month_count'])) ?> payments)</td></tr>
      <tr><td>Collections last month</td><td><?= e(money_plain($src['last_month'])) ?></td></tr>
      <tr><td>Invoiced this month</td><td><?= e(money_plain($src['invoiced_month'])) ?></td></tr>
      <tr><td>Collection rate</td><td><?= e(num($src['collection_rate'])) ?>%</td></tr>
      <tr><td>Outstanding dues</td><td><?= e(money_plain($rc['outstanding'])) ?> across <?= e(num($rc['outstanding_count'])) ?> invoice(s)</td></tr>
      <tr><td>Overdue dues</td><td><?= e(money_plain($rc['overdue'])) ?> across <?= e(num($rc['overdue_count'])) ?> invoice(s)</td></tr>
      <tr><td>Open support tickets</td><td><?= e(num($tk['open'])) ?> (<?= e(num($tk['urgent'])) ?> urgent)</td></tr>
      <tr><td>Routers (online / offline / degraded / total)</td><td><?= e(num($rt['online'])) ?> / <?= e(num($rt['offline'])) ?> / <?= e(num($rt['degraded'])) ?> / <?= e(num($rt['total'])) ?></td></tr>
      <tr><td>Network anomalies</td><td><?= e(num($ac['total'])) ?> (<?= e(num($ac['high'])) ?> high)</td></tr>
      <tr><td>Low-stock inventory items</td><td><?= e(num($s['inventory']['low_stock'])) ?></td></tr>
    </tbody>
  </table>

  <h3 style="font-size:13px;color:#0b2545;margin:0 0 6px">Revenue Forecast</h3>
  <table style="margin-bottom:14px">
    <thead><tr><th>Month</th><th>Projected Collections</th></tr></thead>
    <tbody>
      <?php foreach ($fc['forecast_labels'] as $i => $label): ?>
        <tr><td><?= e($label) ?></td><td><?= e(money_plain($fc['forecast_values'][$i])) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div class="muted small" style="margin:-8px 0 14px">Next month: <?= e(money_plain($fc['next_forecast'])) ?> &middot; 12-month average: <?= e(money_plain($fc['avg_monthly'])) ?> &middot; Model confidence: <?= e(num($fc['confidence'])) ?>% &middot; Trend: <?= e($fc['trend']) ?> (<?= e(num($fc['trend_percent'])) ?>%)</div>

  <h3 style="font-size:13px;color:#0b2545;margin:0 0 6px">Churn Risk (<?= e(num($ch['high'])) ?> high, <?= e(num($ch['medium'])) ?> medium)</h3>
  <?php if ($ch['top']): ?>
    <table style="margin-bottom:14px">
      <thead><tr><th>Customer</th><th>Phone</th><th>Score</th><th>Risk</th><th>Outstanding</th><th>Days Overdue</th></tr></thead>
      <tbody>
        <?php foreach (array_slice($ch['top'], 0, 10) as $c): ?>
          <tr>
            <td><?= e($c['full_name']) ?></td>
            <td><?= e($c['phone']) ?></td>
            <td><?= e(num($c['score'])) ?></td>
            <td><?= e(ucfirst((string) $c['risk'])) ?></td>
            <td><?= e(money_plain($c['outstanding'])) ?></td>
            <td><?= e(num($c['days_overdue'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p>No customers are currently flagged as churn risks.</p>
  <?php endif; ?>

  <h3 style="font-size:13px;color:#0b2545;margin:0 0 6px">Network Anomalies (<?= e(num($ac['total'])) ?> total, <?= e(num($ac['high'])) ?> high)</h3>
  <?php if ($r['anomalies']): ?>
    <table>
      <thead><tr><th>Severity</th><th>Type</th><th>Detail</th><th>Router</th><th>When</th></tr></thead>
      <tbody>
        <?php foreach (array_slice($r['anomalies'], 0, 12) as $a): ?>
          <tr>
            <td><?= e(ucfirst((string) $a['severity'])) ?></td>
            <td><?= e($a['title']) ?></td>
            <td><?= e($a['message']) ?></td>
            <td><?= e($a['router'] ?? '-') ?></td>
            <td><?= e($a['when'] ? fmt_datetime($a['when']) : '-') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p>No network anomalies detected.</p>
  <?php endif; ?>

  <div class="foot">Generated automatically by BOL ISP Manager AI Intelligence. Revenue forecasts are statistical estimates based on the last 12 months of completed payments and are not guarantees. Amounts are in BDT.</div>
</div>
</body></html>
