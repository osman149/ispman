<div class="page-head">
  <h1><?= e(__('nav.employees')) ?></h1>
  <?php if (can('employees.manage')): ?>
    <a class="btn btn-primary" href="<?= e(url('/employees/create')) ?>"><i class="bi bi-plus-lg me-1"></i><?= e(__('employees.add')) ?></a>
  <?php endif; ?>
</div>
<div class="card">
  <div class="card-body">
    <form method="get" action="<?= e(url('/employees')) ?>" class="row g-3 mb-4">
      <div class="col-md-3">
        <input type="search" name="q" class="form-control" value="<?= e($q) ?>" placeholder="<?= e(__('common.global_search')) ?>">
      </div>
      <div class="col-md-3">
        <select name="active" class="form-select">
          <option value=""><?= e(__('common.all')) ?></option>
          <option value="1"<?= $active === '1' ? ' selected' : '' ?>><?= e(__('common.active')) ?></option>
          <option value="0"<?= $active === '0' ? ' selected' : '' ?>><?= e(__('common.disabled')) ?></option>
        </select>
      </div>
      <div class="col-md-6 d-flex align-items-end">
        <button class="btn btn-primary w-100"><?= e(__('common.filter')) ?></button>
      </div>
    </form>

    <?php if ($items): ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th><?= e(__('employees.employee_id')) ?></th>
              <th><?= e(__('common.name')) ?></th>
              <th><?= e(__('employees.designation')) ?></th>
              <th><?= e(__('employees.department')) ?></th>
              <th><?= e(__('common.phone')) ?></th>
              <th><?= e(__('common.email')) ?></th>
              <th><?= e(__('common.status')) ?></th>
              <th><?= e(__('common.actions')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $emp): ?>
              <tr>
                <td><code><?= e($emp['employee_id']) ?></code></td>
                <td class="fw-medium"><?= e($emp['full_name']) ?>
                  <div class="small text-muted"><?= e($emp['user_name'] ?? __('common.none')) ?></div>
                </td>
                <td><?= e($emp['designation'] ?? '-') ?></td>
                <td><?= e($emp['department'] ?? '-') ?></td>
                <td><?= e($emp['phone'] ?? '-') ?></td>
                <td><?= e($emp['email'] ?? '-') ?></td>
                <td><?= status_badge((int) $emp['is_active'] === 1 ? 'active' : 'disabled') ?></td>
                <td class="text-end text-nowrap">
                  <?php if (can('employees.manage')): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/employees/' . $emp['id'] . '/edit')) ?>" aria-label="<?= e(__('common.edit')) ?>"><i class="bi bi-pencil"></i></a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/employees/' . $emp['id'] . '/attendance')) ?>" aria-label="<?= e(__('employees.attendance')) ?>"><i class="bi bi-calendar2-week"></i></a>
                    <form class="d-inline" method="post" action="<?= e(url('/employees/' . $emp['id'] . '/toggle')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary"><?= e((int) $emp['is_active'] === 1 ? __('common.disable') : __('common.enable')) ?></button></form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="text-center py-5">
        <i class="bi bi-people text-muted" style="font-size:3rem"></i>
        <h4 class="mt-3"><?= e(__('employees.no_employees')) ?></h4>
      </div>
    <?php endif; ?>

    <?= \App\Core\View::partial('partials/pagination', ['result' => ['rows' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => 25]]) ?>
  </div>
</div>
