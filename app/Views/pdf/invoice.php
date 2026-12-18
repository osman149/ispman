<?php $i = $invoice; $due = due_of($i); $docTitle = 'INVOICE'; $docNo = $i['invoice_no']; ?><!doctype html><html><head><meta charset="utf-8"><?= \App\Core\View::partial('pdf/_style') ?></head><body>
<?= \App\Core\View::partial('pdf/_head', compact('company', 'docTitle', 'docNo')) ?>
<table><tr><td class="box" style="width:55%"><div class="small muted">BILL TO</div><strong><?= e($customer['full_name']) ?></strong><br><?= e($customer['customer_code']) ?> · <?= e($customer['phone']) ?><br><?= e($customer['address']) ?></td>
<td style="border:0;width:3%"></td><td class="box"><table><tr><td style="border:0;padding:1px" class="muted">Issue date</td><td style="border:0;padding:1px" class="right"><?= e(date('d M Y', strtotime($i['issue_date']))) ?></td></tr><tr><td style="border:0;padding:1px" class="muted">Due date</td><td style="border:0;padding:1px" class="right"><strong><?= e(date('d M Y', strtotime($i['due_date']))) ?></strong></td></tr>
<tr><td style="border:0;padding:1px" class="muted">Period</td><td style="border:0;padding:1px" class="right"><?= e(date('d M', strtotime($i['period_start']))) ?> – <?= e(date('d M Y', strtotime($i['period_end']))) ?></td></tr></table></td></tr></table><br>
<table><thead><tr><th>Description</th><th class="right">Qty</th><th class="right">Unit price</th><th class="right">Amount</th></tr></thead><tbody>
<?php foreach ($items as $it): ?><tr><td><?= e($it['description']) ?></td><td class="right"><?= e(rtrim(rtrim($it['quantity'], '0'), '.')) ?></td><td class="right"><?= e(money_plain($it['unit_price'])) ?></td><td class="right"><?= e(money_plain($it['amount'])) ?></td></tr><?php endforeach; ?></tbody></table>
<table style="margin-top:8px"><tr><td style="border:0;width:55%;vertical-align:bottom"><?php if ($i['status'] === 'paid'): ?><span class="stamp paid">PAID</span><?php elseif ($i['status'] === 'void'): ?><span class="stamp void">VOID</span><?php elseif ($i['status'] === 'overdue'): ?><span class="stamp due">OVERDUE</span><?php endif; ?></td>
<td style="border:0"><table class="tot"><tr><td>Subtotal</td><td class="right"><?= e(money_plain($i['subtotal'])) ?></td></tr>
<?php if ((float) $i['discount_total'] > 0): ?><tr><td>Discount</td><td class="right">- <?= e(money_plain($i['discount_total'])) ?></td></tr><?php endif; ?>
<?php if ((float) $i['tax_total'] > 0): ?><tr><td>Tax</td><td class="right"><?= e(money_plain($i['tax_total'])) ?></td></tr><?php endif; ?>
<tr class="grand"><td>Total</td><td class="right"><?= e(money_plain($i['total'])) ?></td></tr>
<?php if ((float) $i['amount_paid'] > 0): ?><tr><td>Paid</td><td class="right">- <?= e(money_plain($i['amount_paid'])) ?></td></tr><?php endif; ?>
<?php if ((float) $i['amount_credited'] > 0): ?><tr><td>Credited</td><td class="right">- <?= e(money_plain($i['amount_credited'])) ?></td></tr><?php endif; ?>
<?php if ($i['status'] !== 'void'): ?><tr class="grand"><td>Balance due</td><td class="right"><?= e(money_plain($due)) ?></td></tr><?php endif; ?></table></td></tr></table>
<?php if ((float) $i['previous_due_snapshot'] > 0 && $i['status'] !== 'void'): ?><p class="small muted">Previous balance before this invoice: <?= e(money_plain($i['previous_due_snapshot'])) ?></p><?php endif; ?>
<?php if ($company['instructions']): ?><div class="box small" style="margin-top:12px"><strong>How to pay</strong><br><?= nl2br(e($company['instructions'])) ?></div><?php endif; ?>
<div class="foot"><?= e($company['footer']) ?></div></body></html>
