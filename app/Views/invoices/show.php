<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.invoices'), 'url' => '/invoices'],
  ['label' => $i['invoice_no'], 'url' => null],
]]) ?>
<?php $i = $invoice; $due = due_of($i); $open = in_array($i['status'], ['issued', 'partially_paid', 'overdue'], true); ?>
<div class="page-head"><div><h1><?= e($i['invoice_no']) ?> <?= inv_badge($i['status']) ?></h1><div class="text-muted"><a href="<?= e(url('/customers/' . $i['customer_id'])) ?>"><?= e($customer['full_name']) ?></a> · <?= e($customer['customer_code']) ?></div></div>
  <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-secondary" target="_blank" href="<?= e(url('/invoices/' . $i['id'] . '/pdf')) ?>"><i class="bi bi-file-earmark-pdf me-1"></i><?= e(__('invoices.pdf')) ?></a>
    <?php if ($open && can('payments.collect')): ?><a class="btn btn-teal" href="<?= e(url('/payments/create?customer_id=' . $i['customer_id'] . '&invoice_id=' . $i['id'])) ?>"><i class="bi bi-cash-coin me-1"></i><?= e(__('customers.collect')) ?></a><?php endif; ?>
    <?php if ($i['status'] !== 'void' && can('adjustments.create')): ?><a class="btn btn-outline-secondary" href="<?= e(url('/adjustments/create?type=credit_note&customer_id=' . $i['customer_id'] . '&invoice_id=' . $i['id'])) ?>"><?= e(__('customers.credit_note')) ?></a><?php endif; ?></div></div>
<div class="row g-3 mb-3">
  <div class="col-sm-6 col-lg-3"><div class="kpi"><div class="v"><?= e(money($i['total'])) ?></div><div class="l"><?= e(__('invoices.total')) ?></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="kpi teal"><div class="v"><?= e(money($i['amount_paid'])) ?></div><div class="l"><?= e(__('invoices.paid')) ?></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="kpi amber"><div class="v"><?= e(money($i['amount_credited'])) ?></div><div class="l"><?= e(__('invoices.credited')) ?></div></div></div>
  <div class="col-sm-6 col-lg-3"><div class="kpi rose"><div class="v"><?= $i['status'] === 'void' ? '—' : e(money($due)) ?></div><div class="l"><?= e(__('invoices.balance')) ?></div></div></div></div>
<div class="row g-3"><div class="col-lg-8"><div class="card mb-3"><div class="card-header d-flex justify-content-between"><span><?= e(__('invoices.items')) ?></span><small class="text-muted fw-normal"><?= e(fmt_date($i['period_start'])) ?> – <?= e(fmt_date($i['period_end'])) ?></small></div>
  <div class="table-responsive"><table class="table mb-0"><thead><tr><th><?= e(__('invoices.description')) ?></th><th class="text-end"><?= e(__('invoices.qty')) ?></th><th class="text-end"><?= e(__('invoices.unit')) ?></th><th class="text-end"><?= e(__('invoices.amount')) ?></th></tr></thead><tbody>
  <?php foreach ($items as $it): ?><tr><td><?= e($it['description']) ?></td><td class="text-end"><?= e(num(rtrim(rtrim($it['quantity'], '0'), '.'))) ?></td><td class="text-end"><?= e(money($it['unit_price'])) ?></td><td class="text-end"><?= e(money($it['amount'])) ?></td></tr><?php endforeach; ?></tbody>
  <tfoot class="table-light"><tr><td colspan="3" class="text-end"><?= e(__('invoices.subtotal')) ?></td><td class="text-end"><?= e(money($i['subtotal'])) ?></td></tr>
  <?php if ((float) $i['discount_total'] > 0): ?><tr><td colspan="3" class="text-end"><?= e(__('invoices.discount')) ?></td><td class="text-end">− <?= e(money($i['discount_total'])) ?></td></tr><?php endif; ?>
  <?php if ((float) $i['tax_total'] > 0): ?><tr><td colspan="3" class="text-end"><?= e(__('invoices.tax')) ?></td><td class="text-end"><?= e(money($i['tax_total'])) ?></td></tr><?php endif; ?>
  <tr><th colspan="3" class="text-end"><?= e(__('invoices.total')) ?></th><th class="text-end"><?= e(money($i['total'])) ?></th></tr></tfoot></table></div></div>
  <?php if ($payments || $advances || $credits): ?><div class="card"><div class="card-header"><?= e(__('invoices.payments')) ?></div><ul class="list-group list-group-flush">
    <?php foreach ($payments as $p): ?><li class="list-group-item d-flex justify-content-between"><span><a href="<?= e(url('/payments/' . $p['id'])) ?>"><?= e($p['receipt_no']) ?></a> · <?= e(__('payments.method.' . $p['method'])) ?> · <?= e(fmt_datetime($p['received_at'])) ?> <?= $p['status'] === 'reversed' ? inv_badge('reversed') : '' ?></span><strong><?= e(money($p['amount'])) ?></strong></li><?php endforeach; ?>
    <?php foreach ($advances as $a): ?><li class="list-group-item d-flex justify-content-between"><span><?= e(__('invoices.advance_used')) ?> · <?= e(fmt_datetime($a['created_at'])) ?></span><strong><?= e(money($a['amount'])) ?></strong></li><?php endforeach; ?>
    <?php foreach ($credits as $a): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($a['adjustment_no']) ?> · <?= e($a['reason']) ?></span><strong>− <?= e(money($a['amount'])) ?></strong></li><?php endforeach; ?></ul></div><?php endif; ?></div>
  <div class="col-lg-4"><div class="card mb-3"><dl class="row mb-0 p-3 g-2"><dt class="col-5 text-muted fw-normal"><?= e(__('invoices.issue_date')) ?></dt><dd class="col-7"><?= e(fmt_date($i['issue_date'])) ?></dd>
    <dt class="col-5 text-muted fw-normal"><?= e(__('invoices.due_date')) ?></dt><dd class="col-7"><?= e(fmt_date($i['due_date'])) ?></dd>
    <dt class="col-5 text-muted fw-normal"><?= e(__('customers.billing_mode')) ?></dt><dd class="col-7"><?= e(__('customers.mode.' . $i['billing_mode'])) ?></dd>
    <dt class="col-5 text-muted fw-normal"><?= e(__('customers.due')) ?> *</dt><dd class="col-7"><?= e(money($i['previous_due_snapshot'])) ?></dd></dl><div class="px-3 pb-3 small text-muted">* <?= e(__('customers.due')) ?> before this invoice</div></div>
  <?php if (can('invoices.void') && !in_array($i['status'], ['void'], true)): ?><div class="card border-danger-subtle"><div class="card-body"><form method="post" action="<?= e(url('/invoices/' . $i['id'] . '/void')) ?>" data-confirm="<?= e(__('invoices.void') . '?') ?>"><?= csrf_field() ?>
    <label class="form-label" for="reason"><?= e(__('invoices.void_reason')) ?></label><input class="form-control mb-2" id="reason" name="reason" required><div class="form-text mb-2"><?= e(__('invoices.void_note')) ?></div><button class="btn btn-outline-danger btn-sm"><?= e(__('invoices.void')) ?></button></form></div></div><?php endif; ?></div></div>
