<?php $docTitle = 'CUSTOMER AGING REPORT'; $docNo = 'As of ' . date('d M Y', strtotime($asOf)); ?><!doctype html><html><head><meta charset="utf-8"><?= \App\Core\View::partial('pdf/_style') ?></head><body>
<?= \App\Core\View::partial('pdf/_head', compact('company', 'docTitle', 'docNo')) ?>
<div class="container mt-3">
  <div class="row mb-3">
    <div class="col-md-6"><strong><?= e(__('reports.total_outstanding')) ?>:</strong> <?= e(money_plain($totalOutstanding)) ?></div>
    <div class="col-md-6"><strong>Overdue:</strong> <?= e(money_plain($totalOverdue)) ?></div>
  </div>
  <?php if ($rows): ?>
  <table class="table table-bordered">
    <thead>
      <tr><th><?= e(__('customers.code')) ?></th><th><?= e(__('reports.customer')) ?></th><th><?= e(__('common.phone')) ?></th><th><?= e(__('reports.outstanding_balance')) ?></th><th><?= e(__('reports.days_overdue')) ?></th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr><td><?= e($r['customer_code']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['phone']) ?></td><td><?= e(money_plain($r['outstanding'])) ?></td><td><?= e(num((float) $r['overdue'])) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
    <p><?= e(__('reports.no_data')) ?></p>
  <?php endif; ?>
</div>
</body></html>
