<?php $docTitle = 'COLLECTIONS REPORT'; $docNo = date('d M Y', strtotime($from)) . ' - ' . date('d M Y', strtotime($to)); ?><!doctype html><html><head><meta charset="utf-8"><?= \App\Core\View::partial('pdf/_style') ?></head><body>
<?= \App\Core\View::partial('pdf/_head', compact('company', 'docTitle', 'docNo')) ?>
<div class="container mt-3">
  <div class="row mb-3">
    <div class="col-md-6"><strong><?= e(__('payments.collected')) ?>:</strong> <?= e(num($totals['pay_count'])) ?></div>
    <div class="col-md-6"><strong><?= e(__('reports.total_collected')) ?>:</strong> <?= e(money_plain($totals['pay_total'])) ?></div>
  </div>
  <?php if ($rows): ?>
  <table class="table table-bordered">
    <thead>
      <tr><th><?= e(__('common.when')) ?></th><th><?= e(__('payments.collected')) ?></th><th><?= e(__('reports.total_collected')) ?></th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr><td><?= e(fmt_date($r['day'])) ?></td><td><?= e(num($r['pay_count'])) ?></td><td><?= e(money_plain($r['pay_total'])) ?></td></tr>
      <?php endforeach; ?>
      <tr class="fw-bold"><td><?= e(__('common.total')) ?></td><td><?= e(num($totals['pay_count'])) ?></td><td><?= e(money_plain($totals['pay_total'])) ?></td></tr>
    </tbody>
  </table>
  <?php else: ?>
    <p><?= e(__('reports.no_data')) ?></p>
  <?php endif; ?>
</div>
</body></html>
