<div class="page-head">
  <h1><?= e(__('employees.attendance', ['name' => $emp['full_name']])) ?></h1>
  <a class="btn btn-outline-secondary" href="<?= e(url('/employees')) ?>"><?= e(__('common.back')) ?></a>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= e(__('employees.employee_details')) ?></div>
      <div class="card-body">
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('employees.employee_id')) ?></span><strong><?= e($emp['employee_id']) ?></strong></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('common.name')) ?></span><?= e($emp['full_name']) ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('employees.designation')) ?></span><?= e($emp['designation'] ?? '-') ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('employees.department')) ?></span><?= e($emp['department'] ?? '-') ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('common.phone')) ?></span><?= e($emp['phone'] ?? '-') ?></div>
        <div class="d-flex justify-content-between mb-0"><span class="text-muted"><?= e(__('common.email')) ?></span><?= e($emp['email'] ?? '-') ?></div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><?= e(__('employees.attendance_records')) ?></span>
        <?php if (can('employees.manage')): ?>
          <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#attendanceModal"><i class="bi bi-plus me-1"></i><?= e(__('common.add')) ?></button>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <div class="row g-2 mb-3">
          <div class="col-auto">
            <label class="form-label small"><?= e(__('employees.attendance_date')) ?></label>
            <input type="date" id="dateFilter" class="form-control form-control-sm" value="<?= e($date) ?>" onchange="this.form.submit()">
          </div>
          <form method="get" action="<?= e(url('/employees/' . $emp['id'] . '/attendance')) ?>" class="d-none">
            <input type="hidden" name="date" id="dateInput">
          </form>
        </div>

        <?php if ($rows): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th><?= e(__('employees.attendance_date')) ?></th>
                  <th><?= e(__('employees.attendance_status')) ?></th>
                  <th><?= e(__('employees.check_in')) ?></th>
                  <th><?= e(__('employees.check_out')) ?></th>
                  <th><?= e(__('employees.notes')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rows as $r): ?>
                  <tr>
                    <td><?= e(fmt_date($r['attendance_date'])) ?></td>
                    <td><span class="badge text-bg-<?= $r['status'] === 'present' ? 'success' : ($r['status'] === 'absent' ? 'danger' : ($r['status'] === 'leave' ? 'warning' : 'secondary')) ?>"><?= e(__('employees.' . $r['status'])) ?></span></td>
                    <td><?= $r['check_in'] ? e(date('H:i', strtotime($r['check_in']))) : '—' ?></td>
                    <td><?= $r['check_out'] ? e(date('H:i', strtotime($r['check_out']))) : '—' ?></td>
                    <td><?= e($r['notes'] ?? '-') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="text-center py-4 text-muted">
            <i class="bi bi-calendar2-week"></i><p class="mt-2 small"><?= e(__('employees.no_attendance')) ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php if (can('employees.manage')): ?>
<div class="modal fade" id="attendanceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="<?= e(url('/employees/' . $emp['id'] . '/attendance')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <div class="modal-header">
          <h5 class="modal-title"><?= e(__('employees.mark_attendance')) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label"><?= e(__('employees.attendance_status')) ?> <span class="text-danger">*</span></label>
            <select name="status" class="form-select" required>
              <option value="present"><?= e(__('employees.present')) ?></option>
              <option value="absent"><?= e(__('employees.absent')) ?></option>
              <option value="leave"><?= e(__('employees.leave')) ?></option>
              <option value="half_day"><?= e(__('employees.half_day')) ?></option>
              <option value="holiday"><?= e(__('employees.holiday')) ?></option>
            </select>
          </div>
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label"><?= e(__('employees.check_in')) ?></label>
              <input type="time" name="check_in" class="form-control" value="<?= $today['check_in'] ? e(date('H:i', strtotime($today['check_in']))) : '' ?>">
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('employees.check_out')) ?></label>
              <input type="time" name="check_out" class="form-control" value="<?= $today['check_out'] ? e(date('H:i', strtotime($today['check_out']))) : '' ?>">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= e(__('employees.notes')) ?></label>
            <textarea name="notes" class="form-control" rows="2"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= e(__('common.cancel')) ?></button>
          <button type="submit" class="btn btn-primary"><?= e(__('common.save')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
