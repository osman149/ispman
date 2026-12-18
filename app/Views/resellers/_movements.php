<?php /** @var array $rows @var int $total @var int $page @var int $pages */ ?>
<?php if ($rows): ?>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th><?= e(__('common.when')) ?></th><th><?= e(__('resellers.movement')) ?></th><th><?= e(__('payments.reference')) ?></th><th class="text-end"><?= e(__('resellers.amount')) ?></th><th class="text-end"><?= e(__('resellers.wallet_balance')) ?></th><th><?= e(__('common.who')) ?></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $m): ?>
        <?php $credit = $m['direction'] === 'credit'; ?>
        <tr>
          <td class="small text-muted"><?= e($m['created_at']) ?></td>
          <td><span class="badge text-bg-<?= $credit ? 'success' : 'warning' ?>"><?= e(__('resellers.reason.' . $m['reason'])) ?></span></td>
          <td class="small"><?= e($m['ref_type'] ? $m['ref_type'] . ' #' . $m['ref_id'] : '-') ?></td>
          <td class="text-end fw-semibold text-<?= $credit ? 'success' : 'danger' ?>"><?= $credit ? '+' : '−' ?><?= e(money($m['amount'])) ?></td>
          <td class="text-end"><?= e(money($m['balance_after'])) ?></td>
          <td class="small text-muted">#<?= e($m['created_by'] ?? '-') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
<?php else: ?>
  <div class="text-center py-4 text-muted"><?= e(__('resellers.no_movements')) ?></div>
<?php endif; ?>
<?= \App\Core\View::partial('partials/pagination', ['result' => ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => 25]]) ?>
