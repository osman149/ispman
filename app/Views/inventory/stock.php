<div class="page-head">
  <h1><?= e(__('inventory.stock_movements', ['name' => $item['name']])) ?></h1>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/inventory')) ?>" class="btn btn-outline-secondary"><?= e(__('common.back')) ?></a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#stockModal"><i class="bi bi-plus me-1"></i><?= e(__('inventory.add_stock')) ?></button>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= e(__('inventory.item_details')) ?></div>
      <div class="card-body">
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('inventory.sku')) ?></span><strong><?= e($item['sku']) ?></strong></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('common.name')) ?></span><?= e($item['name']) ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('inventory.category')) ?></span><?= e(__($categories[$item['category']] ?? $item['category'])) ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('inventory.unit')) ?></span><?= e($item['unit']) ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('inventory.qty_on_hand')) ?></span><strong class="<?= (float) $item['quantity_on_hand'] <= (float) $item['reorder_level'] && (float) $item['reorder_level'] > 0 ? 'text-danger' : 'text-success' ?>"><?= e(num($item['quantity_on_hand'])) ?></strong></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('inventory.reorder_level')) ?></span><?= e(num($item['reorder_level'])) ?></div>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted"><?= e(__('inventory.unit_cost')) ?></span><?= e(money($item['unit_cost'])) ?></div>
        <div class="d-flex justify-content-between mb-0"><span class="text-muted"><?= e(__('common.status')) ?></span><?= status_badge((int) $item['is_active'] === 1 ? 'active' : 'disabled') ?></div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header"><?= e(__('inventory.movement_history')) ?></div>
      <div class="card-body">
        <?php if ($movements): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead>
                <tr>
                  <th><?= e(__('common.when')) ?></th>
                  <th><?= e(__('inventory.movement_type')) ?></th>
                  <th><?= e(__('inventory.quantity')) ?></th>
                  <th><?= e(__('inventory.unit_cost')) ?></th>
                  <th><?= e(__('common.who')) ?></th>
                  <th><?= e(__('common.notes')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($movements as $m): ?>
                  <tr>
                    <td><small class="text-muted"><?= e(fmt_datetime($m['created_at'])) ?></small></td>
                    <td><span class="badge text-bg-<?= $m['movement_type'] === 'purchase' ? 'success' : ($m['movement_type'] === 'return' ? 'info' : 'secondary') ?>"><?= e(__('inventory.movement.' . $m['movement_type'])) ?></span></td>
                    <td><?= e(num($m['quantity'])) ?></td>
                    <td><?= e(money($m['unit_cost'])) ?></td>
                    <td><?= e($m['user_name'] ?? __('common.none')) ?></td>
                    <td><?= e($m['note'] ?? '-') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="text-center py-4 text-muted">
            <i class="bi bi-box"></i><p class="mt-2 small"><?= e(__('inventory.no_movements')) ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php if (can('inventory.manage')): ?>
<div class="modal fade" id="stockModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="<?= e(url('/inventory/' . $item['id'] . '/stock')) ?>">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title"><?= e(__('inventory.add_stock')) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label"><?= e(__('inventory.movement_type')) ?></label>
            <select name="movement_type" class="form-select" required>
              <option value="purchase"><?= e(__('inventory.movement.purchase')) ?></option>
              <option value="issue_to_customer"><?= e(__('inventory.movement.issue_to_customer')) ?></option>
              <option value="issue_to_technician"><?= e(__('inventory.movement.issue_to_technician')) ?></option>
              <option value="return"><?= e(__('inventory.movement.return')) ?></option>
              <option value="adjustment"><?= e(__('inventory.movement.adjustment')) ?></option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= e(__('inventory.quantity')) ?> <span class="text-danger">*</span></label>
            <input type="number" name="quantity" class="form-control" required min="0.01" step="0.01">
          </div>
          <div class="mb-3">
            <label class="form-label"><?= e(__('inventory.unit_cost')) ?></label>
            <input type="text" name="unit_cost" class="form-control" value="0" placeholder="0.00">
          </div>
          <div class="mb-3">
            <label class="form-label"><?= e(__('common.customer')) ?></label>
            <select name="customer_id" class="form-select">
              <option value=""><?= e(__('common.none')) ?></option>
              <?php foreach ($customers as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['full_name']) ?> (#<?= e($c['customer_code']) ?>)</option><?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= e(__('common.supplier')) ?></label>
            <select name="supplier_id" class="form-select">
              <option value=""><?= e(__('common.none')) ?></option>
              <?php foreach ($suppliers as $s): ?><option value="<?= e($s['id']) ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= e(__('inventory.serial_no')) ?></label>
            <input type="text" name="serial_no" class="form-control" placeholder="AA123456">
          </div>
          <div class="mb-3">
            <label class="form-label"><?= e(__('common.notes')) ?></label>
            <textarea name="note" class="form-control" rows="2"></textarea>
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
