<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.customers'), 'url' => '/customers'],
  ['label' => $c['full_name'], 'url' => null],
]]) ?>
<?php $c = $customer; ?>
<div class="page-head">
  <div>
    <h1><?= e($c['full_name']) ?> <?= status_badge($c['status']) ?></h1>
    <?php if ($c['status'] === 'suspended' && !empty($c['suspension_reason'])): ?><div class="small text-warning-emphasis"><?= e(__($c['suspension_reason'] === 'nonpayment' ? 'customers.susp_nonpayment' : 'customers.susp_manual')) ?></div><?php endif; ?>
    <div class="text-muted"><?= e($c['customer_code']) ?> · <?= e(__('customers.mode.' . $c['billing_mode'])) ?></div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <?php if (can('customers.edit')): ?><a class="btn btn-outline-secondary" href="<?= e(url('/customers/' . $c['id'] . '/edit')) ?>"><i class="bi bi-pencil me-1"></i><?= e(__('common.edit')) ?></a>
      <?php foreach ([['suspended', 'customers.suspend', 'warning', $c['status'] === 'active'], ['active', $c['status'] === 'suspended' ? 'customers.reactivate' : 'status.active', 'success', in_array($c['status'], ['suspended', 'pending_install', 'prospect', 'disconnected'], true)], ['disconnected', 'customers.disconnect', 'danger', in_array($c['status'], ['active', 'suspended'], true)]] as [$st, $lbl, $cls, $show]): if (!$show) continue; ?>
        <form method="post" action="<?= e(url('/customers/' . $c['id'] . '/status')) ?>" data-confirm="<?= e(__($lbl) . '?') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= $st ?>"><button class="btn btn-outline-<?= $cls ?>"><?= e(__($lbl)) ?></button></form>
      <?php endforeach; endif; ?>
    <?php if (can('customers.delete')): ?><form method="post" action="<?= e(url('/customers/' . $c['id'] . '/delete')) ?>" data-confirm="<?= e(__('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="btn btn-outline-danger" aria-label="<?= e(__('common.delete')) ?>"><i class="bi bi-trash"></i></button></form><?php endif; ?>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="kpi teal"><div class="v"><?= e(money($wallet)) ?></div><div class="l"><?= e(__('customers.advance')) ?></div></div></div>
  <div class="col-md-4"><div class="kpi rose"><div class="v"><?= e(money($due)) ?></div><div class="l"><?= e(__('customers.due')) ?></div></div></div>
  <div class="col-md-4"><div class="kpi"><div class="v" style="font-size:1.15rem"><?= e(__('customers.mode.' . $c['billing_mode'])) ?></div><div class="l"><?= e(__('customers.billing_mode')) ?><?= $c['billing_mode'] === 'fixed_monthly' ? ' · ' . e(num($c['billing_day'])) : '' ?><?= $c['billing_mode'] === 'anniversary' ? ' · ' . e(fmt_date($c['anniversary_date'])) : '' ?></div></div></div>
</div>

<!-- Profile tabs -->
<div class="card">
  <div class="card-header">
    <ul class="nav nav-tabs card-header-tabs" id="customerTabs" role="tablist">
      <li class="nav-item" role="presentation"><button class="nav-link active" id="tab-overview" data-bs-toggle="tab" data-bs-target="#tab-overview-panel" type="button" role="tab"><?= e(__('customers.tab_overview')) ?></button></li>
      <li class="nav-item" role="presentation"><button class="nav-link" id="tab-personal" data-bs-toggle="tab" data-bs-target="#tab-personal-panel" type="button" role="tab"><?= e(__('customers.tab_personal')) ?></button></li>
      <li class="nav-item" role="presentation"><button class="nav-link" id="tab-connection" data-bs-toggle="tab" data-bs-target="#tab-connection-panel" type="button" role="tab"><?= e(__('customers.tab_connection')) ?></button></li>
      <li class="nav-item" role="presentation"><button class="nav-link" id="tab-billing" data-bs-toggle="tab" data-bs-target="#tab-billing-panel" type="button" role="tab"><?= e(__('customers.tab_billing')) ?></button></li>
      <li class="nav-item" role="presentation"><button class="nav-link" id="tab-payments" data-bs-toggle="tab" data-bs-target="#tab-payments-panel" type="button" role="tab"><?= e(__('customers.tab_payments')) ?></button></li>
      <li class="nav-item" role="presentation"><button class="nav-link" id="tab-network" data-bs-toggle="tab" data-bs-target="#tab-network-panel" type="button" role="tab"><?= e(__('customers.tab_network')) ?></button></li>
      <li class="nav-item" role="presentation"><button class="nav-link" id="tab-tickets" data-bs-toggle="tab" data-bs-target="#tab-tickets-panel" type="button" role="tab"><?= e(__('customers.tab_tickets')) ?></button></li>
      <li class="nav-item" role="presentation"><button class="nav-link" id="tab-activity" data-bs-toggle="tab" data-bs-target="#tab-activity-panel" type="button" role="tab"><?= e(__('customers.tab_activity')) ?></button></li>
    </ul>
  </div>
  <div class="card-body p-0 tab-content">
    <!-- Overview -->
    <div class="tab-pane fade show active" id="tab-overview-panel" role="tabpanel">
      <div class="row g-3">
        <div class="col-lg-5">
          <div class="card mb-3"><div class="card-header"><?= e(__('nav.customers')) ?></div>
            <dl class="row mb-0 p-3 g-2">
              <dt class="col-5 text-muted fw-normal"><?= e(__('common.phone')) ?></dt><dd class="col-7"><?= e(num($c['phone'])) ?></dd>
              <?php if ($c['alt_phone']): ?><dt class="col-5 text-muted fw-normal"><?= e(__('customers.alt_phone')) ?></dt><dd class="col-7"><?= e(num($c['alt_phone'])) ?></dd><?php endif; ?>
              <?php if ($c['email']): ?><dt class="col-5 text-muted fw-normal"><?= e(__('common.email')) ?></dt><dd class="col-7"><?= e($c['email']) ?></dd><?php endif; ?>
              <?php if ($c['father_name']): ?><dt class="col-5 text-muted fw-normal"><?= e(__('customers.father')) ?></dt><dd class="col-7"><?= e($c['father_name']) ?></dd><?php endif; ?>
              <?php if ($c['nid_number']): ?><dt class="col-5 text-muted fw-normal"><?= e(__('customers.nid')) ?></dt><dd class="col-7"><?= e(num($c['nid_number'])) ?></dd><?php endif; ?>
              <dt class="col-5 text-muted fw-normal"><?= e(__('customers.address')) ?></dt><dd class="col-7"><?= e($c['address']) ?></dd>
              <dt class="col-5 text-muted fw-normal"><?= e(__('customers.area')) ?></dt><dd class="col-7"><?= e($c['area_name'] ?? '—') ?></dd>
              <dt class="col-5 text-muted fw-normal"><?= e(__('customers.registered')) ?></dt><dd class="col-7"><?= e(fmt_date($c['registered_at'])) ?></dd>
              <dt class="col-5 text-muted fw-normal"><?= e(__('customers.grace_days')) ?></dt><dd class="col-7"><?= e(num($c['grace_days'])) ?><?= $c['auto_suspend'] ? '' : ' · ' . e(__('common.no')) ?></dd>
              <?php if ($c['notes']): ?><dt class="col-5 text-muted fw-normal"><?= e(__('common.notes')) ?></dt><dd class="col-7"><?= nl2br(e($c['notes'])) ?></dd><?php endif; ?>
            </dl>
          </div>
        </div>
        <div class="col-lg-7">
          <div class="card"><div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2"><span><?= e(__('customers.billing_summary')) ?></span><span class="d-flex flex-wrap gap-1">
            <?php if (can('payments.collect')): ?><a class="btn btn-sm btn-teal" href="<?= e(url('/payments/create?customer_id=' . $c['id'])) ?>"><i class="bi bi-cash-coin me-1"></i><?= e(__('customers.collect')) ?></a><?php endif; ?>
            <?php if (can('invoices.create')): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/invoices/create?customer_id=' . $c['id'])) ?>"><?= e(__('customers.new_charge')) ?></a><?php endif; ?>
            <?php if (can('adjustments.create')): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/adjustments/create?type=credit_note&customer_id=' . $c['id'])) ?>"><?= e(__('customers.credit_note')) ?></a><?php endif; ?>
            <?php if (can('refunds.request')): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/refunds/create?customer_id=' . $c['id'])) ?>"><?= e(__('customers.refund')) ?></a><?php endif; ?>
            <?php if (can('invoices.view')): ?><a class="btn btn-sm btn-outline-primary" href="<?= e(url('/customers/' . $c['id'] . '/statement')) ?>"><i class="bi bi-file-text me-1"></i><?= e(__('customers.statement')) ?></a><?php endif; ?></span></div>
            <?php if ($invoices): ?><table class="table table-sm mb-0"><thead><tr><th><?= e(__('customers.recent_invoices')) ?></th><th><?= e(__('invoices.due_date')) ?></th><th class="text-end"><?= e(__('invoices.total')) ?></th><th class="text-end"><?= e(__('invoices.balance')) ?></th><th></th></tr></thead><tbody>
            <?php foreach ($invoices as $iv): ?><tr><td><a href="<?= e(url('/invoices/' . $iv['id'])) ?>"><?= e($iv['invoice_no']) ?></a></td><td><?= e(fmt_date($iv['due_date'])) ?></td><td class="text-end"><?= e(money($iv['total'])) ?></td><td class="text-end"><?= $iv['status'] === 'void' ? '—' : e(money(due_of($iv))) ?></td><td><?= inv_badge($iv['status']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
            <?php if ($payments): ?><table class="table table-sm mb-0 border-top"><thead><tr><th><?= e(__('customers.recent_payments')) ?></th><th><?= e(__('payments.method')) ?></th><th class="text-end"><?= e(__('payments.amount')) ?></th><th></th></tr></thead><tbody>
            <?php foreach ($payments as $pm): ?><tr><td><a href="<?= e(url('/payments/' . $pm['id'])) ?>"><?= e($pm['receipt_no']) ?></a> <span class="text-muted small"><?= e(fmt_date($pm['received_at'])) ?></span></td><td><?= e(__('payments.method.' . $pm['method'])) ?></td><td class="text-end"><?= e(money($pm['amount'])) ?></td><td><?= inv_badge($pm['status']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
            <?php if (!$invoices && !$payments): ?><div class="p-3 text-muted small">—</div><?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Personal Information -->
    <div class="tab-pane fade" id="tab-personal-panel" role="tabpanel">
      <div class="row g-3">
        <div class="col-md-6">
          <fieldset class="group"><legend><?= e(__('customers.personal_info')) ?></legend>
            <dl class="row mb-0 g-2 p-3">
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('common.name')) ?></dt><dd class="col-sm-8"><?= e($c['full_name']) ?></dd>
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.father')) ?></dt><dd class="col-sm-8"><?= e($c['father_name'] ?? '—') ?></dd>
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('common.phone')) ?></dt><dd class="col-sm-8"><?= e(num($c['phone'])) ?></dd>
              <?php if ($c['alt_phone']): ?><dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.alt_phone')) ?></dt><dd class="col-sm-8"><?= e(num($c['alt_phone'])) ?></dd><?php endif; ?>
              <?php if ($c['email']): ?><dt class="col-sm-4 text-muted fw-normal"><?= e(__('common.email')) ?></dt><dd class="col-sm-8"><?= e($c['email']) ?></dd><?php endif; ?>
              <?php if ($c['nid_number']): ?><dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.nid')) ?></dt><dd class="col-sm-8"><?= e(num($c['nid_number'])) ?></dd><?php endif; ?>
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.address')) ?></dt><dd class="col-sm-8"><?= e($c['address']) ?></dd>
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.area')) ?></dt><dd class="col-sm-8"><?= e($c['area_name'] ?? '—') ?></dd>
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.registered')) ?></dt><dd class="col-sm-8"><?= e(fmt_date($c['registered_at'])) ?></dd>
            </dl>
          </fieldset>
        </div>
        <div class="col-md-6">
          <fieldset class="group"><legend><?= e(__('customers.billing_info')) ?></legend>
            <dl class="row mb-0 g-2 p-3">
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.package')) ?></dt><dd class="col-sm-8"><?= e($c['package_name'] ?? '—') ?></dd>
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.monthly')) ?></dt><dd class="col-sm-8"><?= e(money($c['monthly_price'] ?? 0)) ?></dd>
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.billing_mode')) ?></dt><dd class="col-sm-8"><?= e(__('customers.mode.' . $c['billing_mode'])) ?></dd>
              <?php if ($c['billing_day']): ?><dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.billing_day')) ?></dt><dd class="col-sm-8"><?= e(num($c['billing_day'])) ?></dd><?php endif; ?>
              <?php if ($c['anniversary_date']): ?><dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.anniversary_date')) ?></dt><dd class="col-sm-8"><?= e(fmt_date($c['anniversary_date'])) ?></dd><?php endif; ?>
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.advance')) ?></dt><dd class="col-sm-8"><?= e(money($wallet)) ?></dd>
              <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.due')) ?></dt><dd class="col-sm-8"><?= e(money($due)) ?></dd>
            </dl>
          </fieldset>
        </div>
      </div>
    </div>

    <!-- Connection Details -->
    <div class="tab-pane fade" id="tab-connection-panel" role="tabpanel">
      <?php foreach ($connections as $cn): ?>
      <div class="card mb-3"><div class="card-header d-flex justify-content-between align-items-center"><span><?= e($cn['package_name']) ?></span><?= status_badge($cn['status']) ?></div>
        <div class="p-3">
          <dl class="row mb-0 g-2">
            <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.router')) ?></dt><dd class="col-sm-8"><?= e($cn['router_name']) ?> (<?= e(strtoupper($cn['auth_type'])) ?>)</dd>
            <dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.username')) ?></dt><dd class="col-sm-8"><code><?= e($cn['username']) ?></code></dd>
            <?php if ($cn['static_ip']): ?><dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.static_ip')) ?></dt><dd class="col-sm-8"><?= e($cn['static_ip']) ?></dd><?php endif; ?>
            <?php if ($cn['mac_address']): ?><dt class="col-sm-4 text-muted fw-normal"><?= e(__('customers.mac')) ?></dt><dd class="col-sm-8"><?= e($cn['mac_address']) ?></dd><?php endif; ?>
            <dt class="col-sm-4 text-muted fw-normal"><?= e(__('common.download')) ?></dt><dd class="col-sm-8"><?= e(kbps_label((int) $cn['download_kbps'])) ?></dd>
            <dt class="col-sm-4 text-muted fw-normal"><?= e(__('common.upload')) ?></dt><dd class="col-sm-8"><?= e(kbps_label((int) $cn['upload_kbps'])) ?></dd>
            <dt class="col-sm-4 text-muted fw-normal"><?= e(__('common.price')) ?></dt><dd class="col-sm-8"><?= e(money($cn['price'])) ?></dd>
          </dl>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Billing History -->
    <div class="tab-pane fade" id="tab-billing-panel" role="tabpanel">
      <?php if ($invoices): ?>
      <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th><?= e(__('customers.recent_invoices')) ?></th><th><?= e(__('invoices.period')) ?></th><th class="text-end"><?= e(__('invoices.total')) ?></th><th class="text-end"><?= e(__('invoices.paid')) ?></th><th class="text-end"><?= e(__('invoices.balance')) ?></th><th><?= e(__('common.status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $iv): ?><tr>
          <td><a href="<?= e(url('/invoices/' . $iv['id'])) ?>"><?= e($iv['invoice_no']) ?></a></td>
          <td><?= e(fmt_date($iv['billing_period_start'] ?? $iv['due_date'])) ?> – <?= e(fmt_date($iv['billing_period_end'] ?? $iv['due_date'])) ?></td>
          <td class="text-end"><?= e(money($iv['total'])) ?></td>
          <td class="text-end"><?= e(money($iv['amount_paid'] ?? 0)) ?></td>
          <td class="text-end"><?= $iv['status'] === 'void' ? '—' : e(money(due_of($iv))) ?></td>
          <td><?= inv_badge($iv['status']) ?></td>
        </tr><?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?><div class="p-3 text-muted text-center">No invoices yet.</div><?php endif; ?>
    </div>

    <!-- Payment History -->
    <div class="tab-pane fade" id="tab-payments-panel" role="tabpanel">
      <?php if ($payments): ?>
      <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th><?= e(__('customers.recent_payments')) ?></th><th><?= e(__('payments.method')) ?></th><th class="text-end"><?= e(__('payments.amount')) ?></th><th><?= e(__('common.date')) ?></th><th><?= e(__('common.status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($payments as $pm): ?><tr>
          <td><a href="<?= e(url('/payments/' . $pm['id'])) ?>"><?= e($pm['receipt_no']) ?></a></td>
          <td><?= e(__('payments.method.' . $pm['method'])) ?></td>
          <td class="text-end"><?= e(money($pm['amount'])) ?></td>
          <td><?= e(fmt_date($pm['received_at'])) ?></td>
          <td><?= inv_badge($pm['status']) ?></td>
        </tr><?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?><div class="p-3 text-muted text-center">No payments yet.</div><?php endif; ?>
    </div>

    <!-- Network Information -->
    <div class="tab-pane fade" id="tab-network-panel" role="tabpanel">
      <?php foreach ($connections as $cn): $live = $sessions[$cn['id']] ?? null; ?>
      <div class="card mb-3"><div class="card-header d-flex justify-content-between align-items-center"><?= e($cn['package_name']) ?> <span class="badge text-bg-<?= $live ? 'success' : 'secondary' ?>"><?= $live ? e(__('net.online')) : e(__('net.offline')) ?></span></div>
        <div class="p-3">
          <div class="d-flex justify-content-between flex-wrap gap-2">
            <div><strong><?= e(__('customers.router')) ?>:</strong> <?= e($cn['router_name']) ?></div>
            <div><strong><?= e(__('customers.username')) ?>:</strong> <code><?= e($cn['username']) ?></code></div>
            <?php if ($cn['static_ip']): ?><div><strong><?= e(__('customers.static_ip')) ?>:</strong> <?= e($cn['static_ip']) ?></div><?php endif; ?>
            <?php if ($cn['mac_address']): ?><div><strong><?= e(__('customers.mac')) ?>:</strong> <?= e($cn['mac_address']) ?></div><?php endif; ?>
          </div>
          <div class="row g-2 mt-2 small">
            <div class="col-12"><span class="text-muted"><?= e(__('net.live')) ?>:</span>
              <?= $live ? '<span class="badge text-bg-success">' . e(__('net.online')) . '</span> <code>' . e($live['ip_address']) . '</code> <span class="text-muted small">' . e(fmt_uptime((int) $live['uptime_seconds'])) . '</span>' : '<span class="badge text-bg-secondary">' . e(__('net.offline')) . '</span>' ?>
              <?php if (can('network.operate')): ?><form class="d-inline ms-2" method="post" action="<?= e(url('/customers/' . $c['id'] . '/sync')) ?>"><?= csrf_field() ?><button class="btn btn-link btn-sm py-0"><i class="bi bi-arrow-repeat"></i> <?= e(__('net.sync_now')) ?></button></form><?php endif; ?>
            </div>
            <div class="col-12"><span class="text-muted"><?= e(__('customers.password')) ?>:</span> <code id="pw<?= $cn['id'] ?>">••••••••••</code>
              <button type="button" class="btn btn-link btn-sm py-0" data-reveal="<?= e(url('/customers/' . $c['id'] . '/connections/' . $cn['id'] . '/reveal')) ?>" data-target="pw<?= $cn['id'] ?>" data-label-show="<?= e(__('customers.reveal')) ?>" data-label-hide="<?= e(__('customers.hide')) ?>"><?= e(__('customers.reveal')) ?></button>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Support Tickets -->
    <div class="tab-pane fade" id="tab-tickets-panel" role="tabpanel">
      <?php if ($tickets): ?>
      <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th><?= e(__('tickets.subject')) ?></th><th><?= e(__('common.status')) ?></th><th><?= e(__('common.priority')) ?></th><th><?= e(__('common.when')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($tickets as $t): ?><tr>
          <td><a href="<?= e(url('/tickets/' . $t['id'])) ?>"><?= e($t['subject']) ?></a></td>
          <td><?= status_badge($t['status']) ?></td>
          <td><?= e(__('tickets.priority.' . $t['priority'])) ?></td>
          <td><?= e(fmt_date($t['created_at'])) ?></td>
        </tr><?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?><div class="p-3 text-muted text-center">No support tickets.</div><?php endif; ?>
    </div>

    <!-- Activity Timeline -->
    <div class="tab-pane fade" id="tab-activity-panel" role="tabpanel">
      <?php if ($history): ?>
      <ul class="list-group list-group-flush">
        <?php foreach ($history as $h): ?><li class="list-group-item d-flex justify-content-between"><span><code><?= e($h['action']) ?></code> · <?= e($h['name'] ?? '—') ?></span><small class="text-muted"><?= e(fmt_datetime(substr($h['created_at'], 0, 19))) ?></small></li><?php endforeach; ?>
      </ul>
      <?php else: ?><div class="p-3 text-muted text-center">No activity recorded.</div><?php endif; ?>
    </div>
  </div>
</div>
