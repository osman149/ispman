<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3">
    <div class="portal-kpi">
      <div>
        <div class="l"><?= e(__('dashboard.active')) ?></div>
        <div class="v text-success"><?= e(num($conn ? 1 : 0)) ?></div>
      </div>
      <div class="icon teal"><i class="bi bi-wifi"></i></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="portal-kpi">
      <div>
        <div class="l"><?= e(__('dashboard.monthly')) ?></div>
        <div class="v"><?= e($conn ? money($conn['package_price']) : money(0)) ?></div>
      </div>
      <div class="icon blue"><i class="bi bi-currency-bdt"></i></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="portal-kpi">
      <div>
        <div class="l"><?= e(__('dashboard.outstanding')) ?></div>
        <div class="v text-danger"><?= e(money($outstanding)) ?></div>
      </div>
      <div class="icon rose"><i class="bi bi-calendar-x"></i></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="portal-kpi">
      <div>
        <div class="l"><?= e(__('dashboard.advance_balance')) ?></div>
        <div class="v"><?= e($wallet ? money($wallet['advance_balance']) : money(0)) ?></div>
      </div>
      <div class="icon navy"><i class="bi bi-wallet"></i></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- Connection info -->
  <div class="col-lg-4">
    <div class="portal-card h-100">
      <div class="card-header"><?= e(__('portal.your_connection')) ?></div>
      <div class="card-body">
        <?php if ($conn): ?>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted small"><?= e(__('customers.package')) ?></span><span><?= e($conn['package_name']) ?></span></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted small"><?= e(__('customers.username')) ?></span><span><?= e($conn['username']) ?></span></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted small"><?= e(__('customers.router')) ?></span><span><?= e($conn['router_name'] ?? __('portal.not_assigned')) ?></span></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted small"><?= e(__('common.status')) ?></span><?= status_badge($conn['status']) ?></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted small"><?= e(__('common.speed')) ?></span><span><?= e(kbps_label((int) $conn['download_kbps'])) ?> / <?= e(kbps_label((int) $conn['upload_kbps'])) ?></span></div>
          <?php if ($conn['static_ip']): ?><div class="d-flex justify-content-between mb-0"><span class="text-muted small"><?= e(__('customers.static_ip')) ?></span><span><?= e($conn['static_ip']) ?></span></div><?php endif; ?>
        <?php else: ?>
          <p class="text-muted small text-center"><?= e(__('portal.no_connection_yet')) ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Recent invoices -->
  <div class="col-lg-4">
    <div class="portal-card h-100">
      <div class="card-header d-flex justify-content-between align-items-center"><?= e(__('portal.recent_invoices')) ?><a href="#" class="small text-decoration-none"><?= e(__('common.view_all')) ?></a></div>
      <div class="card-body p-0">
        <?php if ($invoices): ?>
          <div class="list-group list-group-flush">
            <?php foreach ($invoices as $inv): ?>
              <a href="#" class="list-group-item list-group-item-action py-2 text-decoration-none">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <div class="fw-medium"><?= e($inv['invoice_no']) ?></div>
                    <div class="small text-muted"><?= e(fmt_date($inv['issue_date'])) ?> &middot; Due <?= e(fmt_date($inv['due_date'])) ?></div>
                  </div>
                  <span class="inv-badge inv-<?= str_replace('_', '', $inv['status']) ?>"><?= e(__('inv.' . $inv['status'])) ?></span>
                </div>
                <div class="mt-1 d-flex justify-content-between">
                  <span class="text-muted small"><?= e(__('dashboard.total')) ?>: <?= e(money($inv['total'])) ?></span>
                  <span class="fw-medium"><?= e(money(due_of($inv))) ?></span>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="p-3 text-center text-muted small"><?= e(__('portal.no_invoices')) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Recent payments -->
  <div class="col-lg-4">
    <div class="portal-card h-100">
      <div class="card-header"><?= e(__('portal.recent_payments')) ?></div>
      <div class="card-body p-0">
        <?php if ($payments): ?>
          <div class="list-group list-group-flush">
            <?php foreach ($payments as $pay): ?>
              <div class="list-group-item py-2">
                <div class="d-flex justify-content-between">
                  <div><div class="fw-medium"><?= e($pay['receipt_no']) ?></div><div class="small text-muted"><?= e(fmt_datetime($pay['received_at'])) ?></div></div>
                  <div class="text-end"><div class="fw-medium text-success"><?= e(money($pay['amount'])) ?></div><div class="small text-muted"><?= e(__('payments.' . $pay['method'])) ?></div></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="p-3 text-center text-muted small"><?= e(__('portal.no_payments')) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Support tickets -->
<div class="row g-3">
  <div class="col-lg-8">
    <div class="portal-card h-100">
      <div class="card-header d-flex justify-content-between align-items-center"><?= e(__('portal.support_tickets')) ?>
        <a href="<?= e(url('/portal/tickets/create')) ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus me-1"></i><?= e(__('portal.new_ticket')) ?></a>
      </div>
      <div class="card-body">
        <?php if ($tickets): ?>
          <div class="list-group list-group-flush">
            <?php foreach ($tickets as $tk): ?>
              <div class="list-group-item py-2">
                <div class="d-flex justify-content-between align-items-start">
                  <div class="flex-grow-1">
                    <div class="fw-medium"><?= e($tk['ticket_no']) ?> &mdash; <?= e($tk['subject']) ?></div>
                    <div class="small text-muted"><?= e(__('tickets.category.' . $tk['category'])) ?> &middot; <?= e(__('tickets.priority.' . $tk['priority'])) ?></div>
                  </div>
                  <span class="ticket-badge<?= $tk['status'] === 'resolved' ? ' bg-success text-white' : ($tk['status'] === 'open' ? ' bg-primary text-white' : ' bg-secondary text-white') ?>"><?= e(__('tickets.status.' . $tk['status'])) ?></span>
                </div>
                <div class="mt-1"><small class="text-muted"><?= e(fmt_datetime($tk['created_at'])) ?></small></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="p-3 text-center text-muted small"><?= e(__('portal.no_tickets')) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="portal-card h-100">
      <div class="card-header"><?= e(__('portal.quick_actions')) ?></div>
      <div class="card-body">
        <a href="#" class="btn btn-outline-primary w-100 mb-2"><i class="bi bi-file-earmark-pdf me-1"></i><?= e(__('portal.download_latest_invoice')) ?></a>
        <a href="#" class="btn btn-outline-teal w-100 mb-2"><i class="bi bi-cash me-1"></i><?= e(__('portal.make_payment')) ?></a>
        <a href="#" class="btn btn-outline-secondary w-100 mb-2"><i class="bi bi-headset me-1"></i><?= e(__('portal.chat_support')) ?></a>
        <a href="<?= e(url('/portal/profile')) ?>" class="btn btn-outline-secondary w-100"><i class="bi bi-person-gear me-1"></i><?= e(__('portal.manage_profile')) ?></a>
      </div>
    </div>
  </div>
</div>
