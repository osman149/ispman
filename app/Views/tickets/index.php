<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.tickets'), 'url' => null],
]]) ?>
<div class="page-head">
  <h1><?= e(__('nav.tickets')) ?></h1>
  <?php if (can('tickets.manage')): ?>
    <a class="btn btn-primary" href="<?= e(url('/tickets/create')) ?>"><i class="bi bi-headset me-1"></i><?= e(__('tickets.new_ticket')) ?></a>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-body">
    <form method="get" action="<?= e(url('/tickets')) ?>" class="row g-3 mb-4">
      <div class="col-md-3">
        <input type="search" name="q" class="form-control" value="<?= e($q) ?>" placeholder="<?= e(__('common.global_search')) ?>">
      </div>
      <div class="col-md-2">
        <select name="status" class="form-select">
          <option value=""><?= e(__('common.all')) ?></option>
          <option value="open"<?= $status === 'open' ? ' selected' : '' ?>><?= e(__('tickets.status.open')) ?></option>
          <option value="in_progress"<?= $status === 'in_progress' ? ' selected' : '' ?>><?= e(__('tickets.status.in_progress')) ?></option>
          <option value="waiting_customer"<?= $status === 'waiting_customer' ? ' selected' : '' ?>><?= e(__('tickets.status.waiting_customer')) ?></option>
          <option value="resolved"<?= $status === 'resolved' ? ' selected' : '' ?>><?= e(__('tickets.status.resolved')) ?></option>
          <option value="closed"<?= $status === 'closed' ? ' selected' : '' ?>><?= e(__('tickets.status.closed')) ?></option>
        </select>
      </div>
      <div class="col-md-2">
        <select name="priority" class="form-select">
          <option value=""><?= e(__('common.all')) ?></option>
          <option value="low"<?= $priority === 'low' ? ' selected' : '' ?>><?= e(__('tickets.priority.low')) ?></option>
          <option value="normal"<?= $priority === 'normal' ? ' selected' : '' ?>><?= e(__('tickets.priority.normal')) ?></option>
          <option value="high"<?= $priority === 'high' ? ' selected' : '' ?>><?= e(__('tickets.priority.high')) ?></option>
          <option value="urgent"<?= $priority === 'urgent' ? ' selected' : '' ?>><?= e(__('tickets.priority.urgent')) ?></option>
        </select>
      </div>
      <div class="col-md-3">
        <select name="assigned" class="form-select">
          <option value=""><?= e(__('common.all')) ?></option>
          <?php foreach ($staff as $s): ?><option value="<?= e($s['id']) ?>"<?= $assigned == $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-primary w-100"><?= e(__('common.filter')) ?></button>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th><?= e(__('common.ticket_no')) ?></th>
            <th><?= e(__('common.subject')) ?></th>
            <th><?= e(__('customers.name')) ?></th>
            <th><?= e(__('common.phone')) ?></th>
            <th><?= e(__('common.category')) ?></th>
            <th><?= e(__('common.priority')) ?></th>
            <th><?= e(__('common.status')) ?></th>
            <th><?= e(__('common.who')) ?></th>
            <th><?= e(__('common.created')) ?></th>
            <th><?= e(__('common.actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tickets as $tk): ?>
            <tr>
              <td><code><?= e($tk['ticket_no']) ?></code></td>
              <td><a href="<?= e(url('/tickets/' . $tk['id'])) ?>" class="text-decoration-none fw-medium"><?= e($tk['subject']) ?></a></td>
              <td><?= e($tk['customer_name']) ?></td>
              <td><?= e($tk['customer_phone']) ?></td>
              <td><span class="badge text-bg-secondary"><?= e(__('tickets.category.' . $tk['category'])) ?></span></td>
              <td><span class="badge text-bg-<?= $tk['priority'] === 'urgent' ? 'danger' : ($tk['priority'] === 'high' ? 'warning' : ($tk['priority'] === 'low' ? 'info' : 'primary')) ?>"><?= e(__('tickets.priority.' . $tk['priority'])) ?></span></td>
              <td><span class="badge text-bg-<?= $tk['status'] === 'resolved' ? 'success' : ($tk['status'] === 'open' ? 'primary' : ($tk['status'] === 'closed' ? 'secondary' : 'warning')) ?>"><?= e(__('tickets.status.' . $tk['status'])) ?></span></td>
              <td><?= e($tk['assigned_name'] ?? __('common.none')) ?></td>
              <td><small class="text-muted"><?= e(fmt_datetime($tk['created_at'])) ?></small></td>
              <td>
                <a href="<?= e(url('/tickets/' . $tk['id'])) ?>" class="btn btn-sm btn-outline-primary"><?= e(__('common.view')) ?></a>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$tickets): ?>
            <tr><td colspan="10" class="text-center py-3 text-muted"><?= e(__('common.no_results')) ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?= \App\Core\View::partial('partials/pagination', ['result' => ['rows' => $tickets, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => 25]]) ?>
  </div>
</div>
