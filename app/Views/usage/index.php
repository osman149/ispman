<div class="page-head">
  <h1><?= e(__('nav.usage')) ?></h1>
</div>
<form class="card card-body mb-3" method="get" action="<?= e(url('/usage')) ?>"><div class="row g-2">
  <div class="col-md-5"><input type="search" class="form-control" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="<?= e(__('common.global_search')) ?> / IP / MAC"></div>
  <div class="col-md-3"><select name="router_id" class="form-select"><option value=""><?= e(__('nav.routers')) ?>: <?= e(__('common.all')) ?></option><?php foreach ($routers as $r): ?><option value="<?= $r['id'] ?>"<?= selected($filters['router_id'] ?? '', $r['id']) ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><select name="exceeded" class="form-select"><option value=""><?= e(__('common.all')) ?></option><option value="1"<?= selected($filters['exceeded'] ?? '', '1') ?>><?= e(__('usage.quota_exceeded')) ?></option><option value="0"<?= selected($filters['exceeded'] ?? '', '0') ?>><?= e(__('usage.within_quota')) ?></option></select></div>
  <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100"><?= e(__('common.search')) ?></button></div>
</div></form>

<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr>
  <th><?= e(__('common.customer')) ?></th><th><?= e(__('customers.username')) ?></th><th><?= e(__('nav.routers')) ?></th>
  <th class="text-end"><?= e(__('usage.used_mb')) ?></th><th class="text-end"><?= e(__('usage.quota_mb')) ?></th>
  <th><?= e(__('usage.usage_status')) ?></th><th><?= e(__('common.actions')) ?></th>
</tr></thead>
<tbody>
<?php foreach ($result['rows'] as $i): ?>
  <?php $usedMb = (int) round(((int) ($i['bytes_in'] ?? 0) + (int) ($i['bytes_out'] ?? 0)) / 1048576); ?>
  <?php $quota = (int) ($i['data_quota_mb'] ?? 0); $exceeded = $quota > 0 && $usedMb >= $quota; ?>
  <tr>
    <td class="fw-medium"><a href="<?= e(url('/customers/' . $i['customer_id'])) ?>"><?= e($i['full_name']) ?></a> <span class="small text-muted text-truncate d-inline-block" style="max-width:120px"><?= e($i['customer_code']) ?></span></td>
    <td><code><?= e($i['username']) ?></code> <span class="badge text-bg-light border"><?= e(strtoupper($i['auth_type'])) ?></span></td>
    <td><?= e($i['router_name'] ?? '-') ?></td>
    <td class="text-end"><?= e(num($usedMb)) ?> MB</td>
    <td class="text-end"><?= $quota ? e(num($quota)) . ' MB' : '<span class="text-muted">—</span>' ?></td>
    <td>
      <?php if ($exceeded): ?><span class="badge text-bg-danger"><?= e(__('usage.exceeded')) ?></span>
      <?php elseif ($quota > 0): ?><span class="badge text-bg-<?= $usedMb >= (int) round($quota * 0.9) ? 'warning' : 'success' ?>"><?= e(__('usage.within_quota')) ?></span>
      <?php else: ?><span class="badge text-bg-secondary"><?= e(__('usage.no_quota')) ?></span><?php endif; ?>
    </td>
    <td class="text-end text-nowrap">
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/usage/' . $i['id'])) ?>"><?= e(__('common.view')) ?></a>
      <?php if (can('usage.manage') && $exceeded): ?>
        <form method="post" action="<?= e(url('/usage/' . $i['id'] . '/reconcile')) ?>" data-confirm="<?= e(__('usage.reconfirm')) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary"><?= e(__('usage.reconcile')) ?></button></form>
      <?php endif; ?>
    </td>
  </tr>
<?php endforeach; ?>
<?php if (!$result['rows']): ?><tr><td colspan="7" class="text-center text-muted py-5"><?= e(__('usage.no_connections')) ?></td></tr><?php endif; ?>
</tbody></table></div><?= \App\Core\View::partial('partials/pagination', ['result' => $result]) ?></div>
