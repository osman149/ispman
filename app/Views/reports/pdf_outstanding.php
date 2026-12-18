<?php $docTitle = 'OUTSTANDING / OVERDUE REPORT'; $docNo = 'As of ' . date('d M Y', strtotime($asOf)); ?><!doctype html><html><head><meta charset="utf-8"><?= \App\Core\View::partial('pdf/_style') ?></head><body>
<?= \App\Core\View::partial('pdf/_head', compact('company', 'docTitle', 'docNo')) ?>
<div class="container mt-3">
  <div class="row mb-3">
    <div class="col-md-6"><strong><?= e(__('reports.total_outstanding')) ?>:</strong> <?= e(money_plain($totalOutstanding)) ?></div>
  </div>
  <?php if ($rows): ?>
  <table class="table table-bordered">
    <thead>
      <tr><th><?= e(__('common.ticket_no')) ?></th><th><?= e(__('reports.customer')) ?></th><th><?= e(__('common.phone')) ?></th><th><?= e(__('common.when')) ?></th><th><?= e(__('reports.price')) ?></th><th><?= e(__('payments.collected')) ?></th><th><?= e(__('reports.outstanding_balance')) ?></th><th><?= e(__('reports.days_overdue')) ?></th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr><td><?= e($r['invoice_no']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['phone']) ?></td><td><?= e(fmt_date($r['due_date'])) ?></td><td><?= e(money_plain($r['total'])) ?></td><td><?= e(money_plain($r['amount_paid'])) ?></td><td><?= e(money_plain($r['outstanding'])) ?></td><td><?= e($r['days_overdue']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
    <p><?= e(__('reports.no_data')) ?></p>
  <?php endif; ?>
</div>
</body></html>
