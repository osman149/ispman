<?php $docTitle = 'ACCOUNT STATEMENT'; $docNo = date('d M Y', strtotime($from)) . ' - ' . date('d M Y', strtotime($to)); ?><!doctype html><html><head><meta charset="utf-8"><?= \App\Core\View::partial('pdf/_style') ?></head><body>
<?= \App\Core\View::partial('pdf/_head', compact('company', 'docTitle', 'docNo')) ?>
<div class="box"><strong><?= e($customer['full_name']) ?></strong> · <?= e($customer['customer_code']) ?> · <?= e($customer['phone']) ?><br><?= e($customer['address']) ?></div><br>
<table><thead><tr><th>Date</th><th>Entry</th><th>Description</th><th class="right">Charges</th><th class="right">Payments / credits</th><th class="right">Balance</th></tr></thead><tbody>
<tr><td colspan="5"><strong>Opening balance</strong></td><td class="right"><?= e(money_plain($stmt['opening'])) ?></td></tr>
<?php foreach ($stmt['rows'] as $r): ?><tr><td><?= e(date('d M Y', strtotime($r['entry_date']))) ?></td><td class="small"><?= e($r['entry_no']) ?></td><td><?= e($r['description']) ?></td><td class="right"><?= (float) $r['debit'] ? e(money_plain($r['debit'])) : '' ?></td><td class="right"><?= (float) $r['credit'] ? e(money_plain($r['credit'])) : '' ?></td><td class="right"><?= e(money_plain($r['balance'])) ?></td></tr><?php endforeach; ?>
<tr class="grand"><td colspan="5"><strong>Closing balance</strong></td><td class="right"><strong><?= e(money_plain($stmt['closing'])) ?></strong></td></tr></tbody></table>
<p>Advance balance available: <strong><?= e(money_plain($advance)) ?></strong></p><div class="foot"><?= e($company['footer']) ?></div></body></html>
