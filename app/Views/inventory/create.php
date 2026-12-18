<div class="page-head">
  <h1><?= e(__('inventory.add_item')) ?></h1>
  <a href="<?= e(url('/inventory')) ?>" class="btn btn-outline-secondary"><?= e(__('common.back')) ?></a>
</div>

<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(url('/inventory')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.sku')) ?> <span class="text-danger">*</span></label>
          <input type="text" name="sku" class="form-control<?= is_invalid($errors ?? [], 'sku') ?>" required value="<?= old($old ?? [], 'sku') ?>" placeholder="RT-001">
          <?= err($errors ?? [], 'sku') ?>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('common.name')) ?> <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control<?= is_invalid($errors ?? [], 'name') ?>" required value="<?= old($old ?? [], 'name') ?>" placeholder="MikroTik hEX S">
          <?= err($errors ?? [], 'name') ?>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.category')) ?></label>
          <select name="category" class="form-select">
            <option value="router">Router</option>
            <option value="onu">ONU/ONT</option>
            <option value="cable">Cable</option>
            <option value="connector">Connector</option>
            <option value="switch">Switch</option>
            <option value="tool">Tool</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.unit')) ?></label>
          <input type="text" name="unit" class="form-control" value="pcs" placeholder="pcs">
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.unit_cost')) ?></label>
          <input type="text" name="unit_cost" class="form-control<?= is_invalid($errors ?? [], 'unit_cost') ?>" value="<?= old($old ?? [], 'unit_cost') ?>" placeholder="0.00">
          <?= err($errors ?? [], 'unit_cost') ?>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.reorder_level')) ?></label>
          <input type="text" name="reorder_level" class="form-control<?= is_invalid($errors ?? [], 'reorder_level') ?>" value="<?= old($old ?? [], 'reorder_level') ?>" placeholder="0">
          <div class="form-text"><?= e(__('inventory.reorder_hint')) ?></div>
          <?= err($errors ?? [], 'reorder_level') ?>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.initial_qty')) ?></label>
          <input type="text" name="initial_qty" class="form-control" value="0" placeholder="0">
          <div class="form-text"><?= e(__('inventory.initial_qty_hint')) ?></div>
        </div>
      </div>
      <button type="submit" class="btn btn-primary mt-3"><?= e(__('common.save')) ?></button>
      <a href="<?= e(url('/inventory')) ?>" class="btn btn-outline-secondary mt-3 ms-2"><?= e(__('common.cancel')) ?></a>
    </form>
  </div>
</div>
