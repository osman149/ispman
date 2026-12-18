<div class="page-head">
  <h1><?= e(__('inventory.edit_item')) ?></h1>
  <a href="<?= e(url('/inventory')) ?>" class="btn btn-outline-secondary"><?= e(__('common.back')) ?></a>
</div>

<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(url('/inventory/' . $item['id'])) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="_method" value="PUT">
      <div class="row g-3">
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.sku')) ?> <span class="text-danger">*</span></label>
          <input type="text" name="sku" class="form-control" required value="<?= e($item['sku']) ?>" readonly>
          <div class="form-text"><?= e(__('inventory.sku_cannot_change')) ?></div>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('common.name')) ?> <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control<?= is_invalid($errors ?? [], 'name') ?>" required value="<?= e($item['name']) ?>">
          <?= err($errors ?? [], 'name') ?>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.category')) ?></label>
          <select name="category" class="form-select">
            <option value="router"<?= $item['category'] === 'router' ? ' selected' : '' ?>>Router</option>
            <option value="onu"<?= $item['category'] === 'onu' ? ' selected' : '' ?>>ONU/ONT</option>
            <option value="cable"<?= $item['category'] === 'cable' ? ' selected' : '' ?>>Cable</option>
            <option value="connector"<?= $item['category'] === 'connector' ? ' selected' : '' ?>>Connector</option>
            <option value="switch"<?= $item['category'] === 'switch' ? ' selected' : '' ?>>Switch</option>
            <option value="tool"<?= $item['category'] === 'tool' ? ' selected' : '' ?>>Tool</option>
            <option value="other"<?= $item['category'] === 'other' ? ' selected' : '' ?>>Other</option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.unit')) ?></label>
          <input type="text" name="unit" class="form-control" value="<?= e($item['unit']) ?>">
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.unit_cost')) ?></label>
          <input type="text" name="unit_cost" class="form-control<?= is_invalid($errors ?? [], 'unit_cost') ?>" value="<?= e($item['unit_cost']) ?>">
          <?= err($errors ?? [], 'unit_cost') ?>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('inventory.reorder_level')) ?></label>
          <input type="text" name="reorder_level" class="form-control<?= is_invalid($errors ?? [], 'reorder_level') ?>" value="<?= e($item['reorder_level']) ?>">
          <?= err($errors ?? [], 'reorder_level') ?>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('common.status')) ?></label>
          <select name="is_active" class="form-select">
            <option value="1"<?= (int) $item['is_active'] === 1 ? ' selected' : '' ?>><?= e(__('common.active')) ?></option>
            <option value="0"<?= (int) $item['is_active'] === 0 ? ' selected' : '' ?>><?= e(__('common.disabled')) ?></option>
          </select>
        </div>
      </div>
      <button type="submit" class="btn btn-primary mt-3"><?= e(__('common.save')) ?></button>
      <a href="<?= e(url('/inventory')) ?>" class="btn btn-outline-secondary mt-3 ms-2"><?= e(__('common.cancel')) ?></a>
    </form>
  </div>
</div>
