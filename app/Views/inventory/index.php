<div class="page-head">
  <h1><?= e(__('nav.inventory')) ?></h1>
  <div class="d-flex gap-2">
    <?php if (can('inventory.manage')): ?>
      <a class="btn btn-primary" href="<?= e(url('/inventory/create')) ?>"><i class="bi bi-plus me-1"></i><?= e(__('inventory.add_item')) ?></a>
    <?php endif; ?>
    <a class="btn btn-outline-warning" href="<?= e(url('/inventory/low-stock')) ?>"><i class="bi bi-exclamation-triangle me-1"></i><?= e(__('inventory.low_stock')) ?></a>
  </div>
</div>

<div class="card">
  <div class="card-body">
    <form method="get" action="<?= e(url('/inventory')) ?>" class="row g-3 mb-4">
      <div class="col-md-3">
        <input type="search" name="q" class="form-control" value="<?= e($q) ?>" placeholder="<?= e(__('common.global_search')) ?>">
      </div>
      <div class="col-md-3">
        <select name="category" class="form-select">
          <option value=""><?= e(__('common.all')) ?></option>
          <?php foreach ($categories as $slug => $label): ?><option value="<?= e($slug) ?>"<?= $category === $slug ? ' selected' : '' ?>><?= e(__($label)) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6 d-flex align-items-end">
        <button class="btn btn-primary w-100"><?= e(__('common.filter')) ?></button>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th><?= e(__('inventory.sku')) ?></th>
            <th><?= e(__('common.name')) ?></th>
            <th><?= e(__('inventory.category')) ?></th>
            <th><?= e(__('inventory.unit')) ?></th>
            <th><?= e(__('inventory.qty_on_hand')) ?></th>
            <th><?= e(__('inventory.reorder_level')) ?></th>
            <th><?= e(__('inventory.unit_cost')) ?></th>
            <th><?= e(__('common.status')) ?></th>
            <th><?= e(__('common.actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><code><?= e($it['sku']) ?></code></td>
              <td><?= e($it['name']) ?></td>
              <td><?= e(__($categories[$it['category']] ?? $it['category'])) ?></td>
              <td><?= e($it['unit']) ?></td>
              <td>
                <span class="<?= (float) $it['quantity_on_hand'] <= (float) $it['reorder_level'] && (float) $it['reorder_level'] > 0 ? 'text-danger fw-medium' : 'text-success' ?>">
                  <?= e(num($it['quantity_on_hand'])) ?>
                </span>
              </td>
              <td><?= e(num($it['reorder_level'])) ?></td>
              <td><?= e(money($it['unit_cost'])) ?></td>
              <td><?= (int) $it['is_active'] ? status_badge('active') : status_badge('disabled') ?></td>
              <td>
                <a href="<?= e(url('/inventory/' . $it['id'] . '/stock')) ?>" class="btn btn-sm btn-outline-secondary"><?= e(__('inventory.stock')) ?></a>
                <?php if (can('inventory.manage')): ?>
                  <a href="<?= e(url('/inventory/' . $it['id'] . '/edit')) ?>" class="btn btn-sm btn-outline-primary"><?= e(__('common.edit')) ?></a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$items): ?>
            <tr><td colspan="9" class="text-center py-3 text-muted"><?= e(__('common.no_results')) ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?= \App\Core\View::partial('partials/pagination', ['result' => ['rows' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => 25]]) ?>
  </div>
</div>
