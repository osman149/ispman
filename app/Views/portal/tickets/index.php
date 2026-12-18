<div class="portal-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><?= e(__('portal.support_tickets')) ?></h5>
    <a href="<?= e(url('/portal/tickets/create')) ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus me-1"></i><?= e(__('portal.new_ticket')) ?></a>
  </div>
  <div class="card-body">
    <?php if ($tickets): ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th><?= e(__('common.ticket_no')) ?></th>
              <th><?= e(__('common.subject')) ?></th>
              <th><?= e(__('common.category')) ?></th>
              <th><?= e(__('common.priority')) ?></th>
              <th><?= e(__('common.status')) ?></th>
              <th><?= e(__('common.created')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tickets as $tk): ?>
              <tr>
                <td><code><?= e($tk['ticket_no']) ?></code></td>
                <td><?= e($tk['subject']) ?></td>
                <td><?= e(__('tickets.category.' . $tk['category'])) ?></td>
                <td><span class="badge text-bg-<?= $tk['priority'] === 'urgent' ? 'danger' : ($tk['priority'] === 'high' ? 'warning' : 'primary') ?>"><?= e(__('tickets.priority.' . $tk['priority'])) ?></span></td>
                <td><span class="badge text-bg-<?= $tk['status'] === 'resolved' ? 'success' : ($tk['status'] === 'open' ? 'primary' : 'secondary') ?>"><?= e(__('tickets.status.' . $tk['status'])) ?></span></td>
                <td><small class="text-muted"><?= e(fmt_datetime($tk['created_at'])) ?></small></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="text-center py-4 text-muted">
        <i class="bi bi-ticket"></i><p class="mt-2 small"><?= e(__('portal.no_tickets')) ?></p>
      </div>
    <?php endif; ?>
  </div>
</div>
