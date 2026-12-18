<div class="page-head">
  <h1><?= e(__('employees.tasks')) ?></h1>
  <?php if (can('employees.manage')): ?>
    <a class="btn btn-primary" href="<?= e(url('/employees/tasks/create')) ?>"><i class="bi bi-plus-lg me-1"></i><?= e(__('employees.new_task')) ?></a>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-body">
    <form method="get" action="<?= e(url('/employees/tasks')) ?>" class="row g-3 mb-4">
      <div class="col-md-3">
        <input type="search" name="q" class="form-control" value="<?= e($q) ?>" placeholder="<?= e(__('common.global_search')) ?>">
      </div>
      <div class="col-md-3">
        <select name="status" class="form-select">
          <option value=""><?= e(__('common.all')) ?></option>
          <option value="pending"<?= $status === 'pending' ? ' selected' : '' ?>><?= e(__('employees.status.pending')) ?></option>
          <option value="in_progress"<?= $status === 'in_progress' ? ' selected' : '' ?>><?= e(__('employees.status.in_progress')) ?></option>
          <option value="completed"<?= $status === 'completed' ? ' selected' : '' ?>><?= e(__('employees.status.completed')) ?></option>
          <option value="cancelled"<?= $status === 'cancelled' ? ' selected' : '' ?>><?= e(__('employees.status.cancelled')) ?></option>
        </select>
      </div>
      <div class="col-md-6 d-flex align-items-end">
        <button class="btn btn-primary w-100"><?= e(__('common.filter')) ?></button>
      </div>
    </form>

    <?php if ($tasks): ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th><?= e(__('common.ticket_no')) ?></th>
              <th><?= e(__('common.subject')) ?></th>
              <th><?= e(__('employees.assigned_to')) ?></th>
              <th><?= e(__('employees.category')) ?></th>
              <th><?= e(__('employees.priority')) ?></th>
              <th><?= e(__('employees.status')) ?></th>
              <th><?= e(__('employees.due_date')) ?></th>
              <th><?= e(__('common.actions')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tasks as $t): ?>
              <tr>
                <td><code><?= e($t['task_no']) ?></code></td>
                <td class="fw-medium"><a href="<?= e(url('/employees/tasks/' . $t['id'])) ?>" class="text-decoration-none"><?= e($t['title']) ?></a></td>
                <td><?= e($t['assignee_name']) ?></td>
                <td><span class="badge text-bg-secondary"><?= e(__('employees.category.' . $t['category'])) ?></span></td>
                <td><span class="badge text-bg-<?= $t['priority'] === 'urgent' ? 'danger' : ($t['priority'] === 'high' ? 'warning' : ($t['priority'] === 'low' ? 'info' : 'primary')) ?>"><?= e(__('employees.priority.' . $t['priority'])) ?></span></td>
                <td><span class="badge text-bg-<?= $t['status'] === 'completed' ? 'success' : ($t['status'] === 'pending' ? 'secondary' : ($t['status'] === 'in_progress' ? 'primary' : 'danger')) ?>"><?= e(__('employees.status.' . $t['status'])) ?></span></td>
                <td><?= e(fmt_date($t['due_date'])) ?></td>
                <td class="text-end text-nowrap">
                  <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/employees/tasks/' . $t['id'])) ?>" aria-label="<?= e(__('common.view')) ?>"><i class="bi bi-eye"></i></a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="text-center py-4 text-muted">
        <i class="bi bi-check2-square"></i><p class="mt-2 small"><?= e(__('employees.no_tasks')) ?></p>
      </div>
    <?php endif; ?>

    <?= \App\Core\View::partial('partials/pagination', ['result' => ['rows' => $tasks, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => 25]]) ?>
  </div>
</div>
