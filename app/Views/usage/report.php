<div class="page-head">
  <h1><?= e(__('usage.report')) ?></h1>
</div>
<form class="card card-body mb-3" method="get" action="<?= e(url('/usage/report')) ?>"><div class="row g-2">
  <div class="col-md-3"><label class="form-label small"><?= e(__('common.from')) ?></label><input type="date" class="form-control" name="from" value="<?= e($from) ?>"></div>
  <div class="col-md-3"><label class="form-label small"><?= e(__('common.to')) ?></label><input type="date" class="form-control" name="to" value="<?= e($to) ?>"></div>
  <div class="col-md-6 d-flex align-items-end"><button class="btn btn-primary w-100"><?= e(__('common.search')) ?></button></div>
</div></form>

<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('usage.total_down')) ?></div><div class="fs-3 fw-semibold"><?= e(num($total_in_gb)) ?> GB</div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('usage.total_up')) ?></div><div class="fs-3 fw-semibold"><?= e(num($total_out_gb)) ?> GB</div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('usage.total_usage')) ?></div><div class="fs-3 fw-semibold"><?= e(num($total_gb)) ?> GB</div></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><div class="small text-muted"><?= e(__('usage.connections')) ?></div><div class="fs-3 fw-semibold"><?= e(num(count($rows))) ?></div></div></div></div>
</div>

<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr>
  <th><?= e(__('common.customer')) ?></th><th><?= e(__('common.code')) ?></th><th><?= e(__('usage.conns')) ?></th>
  <th class="text-end"><?= e(__('usage.total_down')) ?></th><th class="text-end"><?= e(__('usage.total_up')) ?></th>
  <th class="text-end"><?= e(__('usage.total_usage')) ?></th>
</tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
  <tr>
    <td class="fw-medium"><?= e($r['full_name']) ?> <span class="small text-muted"><?= e($r['customer_code']) ?></span></td>
    <td class="small text-muted"><?= e($r['reseller_id'] ? '#' . $r['reseller_id'] : '-') ?></td>
    <td class="text-end"><?= e(num($r['conns'])) ?></td>
    <td class="text-end"><?= e(num(round(((int) $r['bytes_in'] ?? 0) / 1073741824, 2))) ?> GB</td>
    <td class="text-end"><?= e(num(round(((int) $r['bytes_out'] ?? 0) / 1073741824, 2))) ?> GB</td>
    <td class="text-end fw-semibold"><?= e(num($r['total_gb'])) ?> GB</td>
  </tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-5"><?= e(__('usage.no_data')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
