<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.payments'), 'url' => '/payments'],
  ['label' => 'receipt #' . e($p['receipt_no']), 'url' => null],
]]) ?>
<?php $p = $payment; ?>
<div class="page-head"><div><h1><?= e(__('payments.receipt')) ?> <?= e($p['receipt_no']) ?> <?= inv_badge($p['status']) ?></h1><div class="text-muted"><a href="<?= e(url('/customers/' . $p['customer_id'])) ?>"><?= e($customer['full_name']) ?></a> · <?= e($customer['customer_code']) ?></div></div>
  <div class="d-flex gap-2"><a class="btn btn-outline-secondary" target="_blank" href="<?= e(url('/payments/' . $p['id'] . '/pdf')) ?>"><i class="bi bi-file-earmark-pdf me-1"></i><?= e(__('invoices.pdf')) ?></a><a class="btn btn-teal" href="<?= e(url('/payments/create?customer_id=' . $p['customer_id'])) ?>"><?= e(__('payments.collect')) ?></a></div></div>
<div class="row g-3"><div class="col-lg-5"><div class="card"><dl class="row mb-0 p-3 g-2">
  <dt class="col-5 text-muted fw-normal"><?= e(__('payments.amount')) ?></dt><dd class="col-7 h5 mb-0"><?= e(money($p['amount'])) ?></dd>
  <dt class="col-5 text-muted fw-normal"><?= e(__('payments.method')) ?></dt><dd class="col-7"><?= e(__('payments.method.' . $p['method'])) ?></dd>
  <dt class="col-5 text-muted fw-normal"><?= e(__('payments.received')) ?></dt><dd class="col-7"><?= e(fmt_datetime($p['received_at'])) ?></dd>
  <?php if ($p['gateway_txn_id']): ?><dt class="col-5 text-muted fw-normal"><?= e(__('payments.txn')) ?></dt><dd class="col-7"><code><?= e($p['gateway_txn_id']) ?></code></dd><?php endif; ?>
  <?php if ($p['reference']): ?><dt class="col-5 text-muted fw-normal"><?= e(__('payments.reference')) ?></dt><dd class="col-7"><?= e($p['reference']) ?></dd><?php endif; ?>
  <dt class="col-5 text-muted fw-normal"><?= e(__('payments.collected_by')) ?></dt><dd class="col-7"><?= e($collector ?: '—') ?></dd>
  <?php if ($p['notes']): ?><dt class="col-5 text-muted fw-normal"><?= e(__('common.notes')) ?></dt><dd class="col-7"><?= e($p['notes']) ?></dd><?php endif; ?></dl></div>
  <?php if ($p['status'] === 'completed' && can('payments.reverse')): ?><div class="card border-danger-subtle mt-3"><div class="card-body"><form method="post" action="<?= e(url('/payments/' . $p['id'] . '/reverse')) ?>" data-confirm="<?= e(__('payments.reverse') . '?') ?>"><?= csrf_field() ?>
    <label class="form-label" for="reason"><?= e(__('payments.reverse_reason')) ?></label><input class="form-control mb-2" id="reason" name="reason" required><button class="btn btn-outline-danger btn-sm"><?= e(__('payments.reverse')) ?></button></form></div></div><?php endif; ?></div>
  <div class="col-lg-7"><div class="card"><div class="card-header"><?= e(__('payments.alloc_title')) ?></div><table class="table mb-0"><tbody>
  <?php foreach ($allocations as $a): ?><tr class="<?= (float) $a['amount'] < 0 ? 'text-muted' : '' ?>"><td><?= $a['allocation_type'] === 'invoice' ? '<a href="' . e(url('/invoices/' . $a['invoice_id'])) . '">' . e($a['invoice_no']) . '</a>' : e(__('payments.to_advance')) ?><?= (float) $a['amount'] < 0 ? ' <small>(' . e(__('inv.reversed')) . ')</small>' : '' ?></td><td class="text-end"><?= e(money($a['amount'])) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
