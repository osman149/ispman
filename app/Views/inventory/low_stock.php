<div class="page-head">
  <h1><?= e(__('inventory.low_stock')) ?></h1>
  <a href="<?= e(url('/inventory')) ?>" class="btn btn-outline-secondary"><?= e(__('common.back')) ?></a>
</div>

<div class="card">
  <div class="card-body">
    <?php if ($items): ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th><?= e(__('inventory.sku')) ?></th>
              <th><?= e(__('common.name')) ?></th>
              <th><?= e(__('inventory.category')) ?></th>
              <th><?= e(__('inventory.qty_on_hand')) ?></th>
              <th><?= e(__('inventory.reorder_level')) ?></th>
              <th><?= e(__('inventory.unit_cost')) ?></th>
              <th><?= e(__('common.actions')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><code><?= e($it['sku']) ?></code></td>
                <td><?= e($it['name']) ?></td>
                <td><?= e(__($categories[$it['category']] ?? $it['category'])) ?></td>
                <td><span class="text-danger fw-medium"><?= e(num($it['quantity_on_hand'])) ?></span></td>
                <td><?= e(num($it['reorder_level'])) ?></td>
                <td><?= e(money($it['unit_cost'])) ?></td>
                <td>
                  <a href="<?= e(url('/inventory/' . $it['id'] . '/stock')) ?>" class="btn btn-sm btn-warning"><?= e(__('inventory.add_stock')) ?></a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="text-center py-5">
        <i class="bi bi-check-circle text-success" style="font-size:3rem"></i>
        <h4 class="mt-3"><?= e(__('inventory.stock_ok')) ?></h4>
        <p class="text-muted"><?= e(__('inventory.stock_ok_desc')) ?></p>
      </div>
    <?php endif; ?>
  </div>
</div>
