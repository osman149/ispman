<div class="page-head">
  <h1><?= e(__('employees.task')) ?> #<?= e($task['task_no']) ?></h1>
  <a class="btn btn-outline-secondary" href="<?= e(url('/employees/tasks')) ?>"><?= e(__('common.back')) ?></a>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= e(__('employees.task_details')) ?></div>
      <div class="card-body">
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('common.subject')) ?></span><?= e($task['title']) ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('employees.assigned_to')) ?></span><?= e($task['assignee_name']) ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('employees.assigned_by')) ?></span><?= e($task['assigner_name'] ?? __('common.none')) ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('employees.category')) ?></span><span class="badge text-bg-secondary"><?= e(__('employees.category.' . $task['category'])) ?></span></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('employees.priority')) ?></span><span class="badge text-bg-<?= $task['priority'] === 'urgent' ? 'danger' : ($task['priority'] === 'high' ? 'warning' : ($task['priority'] === 'low' ? 'info' : 'primary')) ?>"><?= e(__('employees.priority.' . $task['priority'])) ?></span></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('employees.status')) ?></span><span class="badge text-bg-<?= $task['status'] === 'completed' ? 'success' : ($task['status'] === 'pending' ? 'secondary' : ($task['status'] === 'in_progress' ? 'primary' : 'danger')) ?>"><?= e(__('employees.status.' . $task['status'])) ?></span></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('employees.due_date')) ?></span><?= e(fmt_date($task['due_date'])) ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('common.created')) ?></span><?= e(fmt_datetime($task['created_at'])) ?></div>
        <?php if ($task['completed_at']): ?><div class="d-flex justify-content-between mb-0"><span class="text-muted"><?= e(__('employees.completed_at')) ?></span><?= e(fmt_datetime($task['completed_at'])) ?></div><?php endif; ?>
        <?php if (!empty($task['description'])): ?><div class="mt-3"><label class="form-label text-muted small"><?= e(__('common.notes')) ?></label><div><?= nl2br(e($task['description'])) ?></div></div><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header"><?= e(__('employees.task_comments')) ?></div>
      <div class="card-body" style="max-height:400px;overflow-y:auto">
        <?php if ($updates): ?>
          <div class="list-group list-group-flush">
            <?php foreach ($updates as $u): ?>
              <div class="list-group-item p-3">
                <div class="d-flex justify-content-between align-items-start">
                  <div><div class="fw-medium"><?= e($u['updater_name']) ?></div><div class="small text-muted"><?= e(fmt_datetime($u['created_at'])) ?></div></div>
                  <span class="badge text-bg-<?= $u['update_type'] === 'completion' ? 'success' : ($u['update_type'] === 'status_change' ? 'primary' : 'secondary') ?>"><?= e(__('employees.' . $u['update_type'])) ?></span>
                </div>
                <?php if ($u['body']): ?><div class="mt-2"><?= nl2br(e($u['body'])) ?></div><?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="text-center py-4 text-muted">
            <i class="bi bi-chat"></i><p class="mt-2 small"><?= e(__('common.no_results')) ?></p>
          </div>
        <?php endif; ?>
      </div>
      <?php if (can('employees.manage')): ?>
      <div class="card-footer">
        <form method="post" action="<?= e(url('/employees/tasks/' . $task['id'])) ?>"><?= csrf_field() ?>
          <div class="row g-2 align-items-end">
            <div class="col-4">
              <label class="form-label small"><?= e(__('employees.status')) ?></label>
              <select name="status" class="form-select form-select-sm">
                <option value=""><?= e(__('common.keep_current')) ?></option>
                <option value="pending"><?= e(__('employees.status.pending')) ?></option>
                <option value="in_progress"><?= e(__('employees.status.in_progress')) ?></option>
                <option value="completed"><?= e(__('employees.status.completed')) ?></option>
                <option value="cancelled"><?= e(__('employees.status.cancelled')) ?></option>
              </select>
            </div>
            <div class="col-5">
              <label class="form-label small"><?= e(__('employees.add_comment')) ?></label>
              <input type="text" name="comment" class="form-control form-control-sm" placeholder="<?= e(__('employees.add_comment')) ?>">
            </div>
            <div class="col-3">
              <button class="btn btn-primary btn-sm w-100"><?= e(__('common.save')) ?></button>
            </div>
          </div>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
