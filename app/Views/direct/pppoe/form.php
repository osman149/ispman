<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('net.dashboard'), 'url' => '/direct/dashboard'],
  ['label' => __('net.pppoe'), 'url' => '/direct/pppoe'],
  ['label' => $title, 'url' => null],
]]) ?>
<?php
use App\Core\Session;
$connection = $connection ?? [];
$customers = $customers ?? [];
$routers = $routers ?? [];
$packages = $packages ?? [];
$old = Session::pullOld();
$errors = $old['errors'] ?? [];
$oldInput = $old['old'] ?? [];
$action = $action ?? url('/direct/pppoe');
$method = $method ?? 'POST';
?>
<div class="row justify-content-center">
  <div class="col-xl-8">
    <div class="card card-direct">
      <div class="card-header">
        <h5 class="mb-0"><?= $connection ? __('net.edit_pppoe') : __('net.add_pppoe') ?></h5>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e($action) ?>" novalidate>
          <?= csrf_field() ?>
          <?php if ($connection): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
          <input type="hidden" name="connection_id" value="<?= e($connection['id'] ?? '') ?>">

          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label"><?= __('common.customer') ?></label>
              <select name="customer_id" class="form-select<?= is_invalid($errors, 'customer_id') ?>" required>
                <option value=""><?= __('common.select_customer') ?></option>
                <?php foreach ($customers as $c): ?>
                  <option value="<?= (int) $c['id'] ?>" <?= old($oldInput, 'customer_id', $connection['customer_id'] ?? '') == (int) $c['id'] ? 'selected' : '' ?>><?= e($c['customer_code'] ?? '') ?> - <?= e($c['full_name'] ?? '') ?></option>
                <?php endforeach; ?>
              </select>
              <?= err($errors, 'customer_id') ?>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?= __('common.router') ?></label>
              <select name="router_id" class="form-select<?= is_invalid($errors, 'router_id') ?>" required>
                <option value=""><?= __('common.select_router') ?></option>
                <?php foreach ($routers as $r): ?>
                  <option value="<?= (int) $r['id'] ?>" <?= old($oldInput, 'router_id', $connection['router_id'] ?? '') == (int) $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <?= err($errors, 'router_id') ?>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?= __('common.package') ?></label>
              <select name="package_id" class="form-select<?= is_invalid($errors, 'package_id') ?>" required>
                <option value=""><?= __('common.select_package') ?></option>
                <?php foreach ($packages as $p): ?>
                  <option value="<?= (int) $p['id'] ?>" <?= old($oldInput, 'package_id', $connection['package_id'] ?? '') == (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name'] ?? '') ?> (<?= e(kbps_label((int) ($p['download_kbps'] ?? 0))) ?>)</option>
                <?php endforeach; ?>
              </select>
              <?= err($errors, 'package_id') ?>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?= __('common.username') ?></label>
              <input type="text" name="username" class="form-control<?= is_invalid($errors, 'username') ?>" value="<?= e(old($oldInput, 'username', $connection['username'] ?? '')) ?>" required>
              <?= err($errors, 'username') ?>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?= __('net.password') ?></label>
              <input type="password" name="password" class="form-control<?= is_invalid($errors, 'password') ?>" value="" <?php if (!$connection): ?>required<?php endif; ?> placeholder="<?= $connection ? __('net.password_keep') : __('net.password_new') ?>">
              <?= err($errors, 'password') ?>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?= __('net.static_ip') ?></label>
              <input type="text" name="static_ip" class="form-control<?= is_invalid($errors, 'static_ip') ?>" value="<?= e(old($oldInput, 'static_ip', $connection['static_ip'] ?? '')) ?>" placeholder="10.0.0.50">
              <?= err($errors, 'static_ip') ?>
            </div>
            <div class="col-md-4">
              <label class="form-label"><?= __('net.mac_address') ?></label>
              <input type="text" name="mac_address" class="form-control<?= is_invalid($errors, 'mac_address') ?>" value="<?= e(old($oldInput, 'mac_address', $connection['mac_address'] ?? '')) ?>" placeholder="AA:BB:CC:DD:EE:FF">
              <?= err($errors, 'mac_address') ?>
            </div>
          </div>

          <div class="d-grid gap-2 mt-4">
            <button class="btn btn-primary"><?= __('common.save') ?></button>
            <a class="btn btn-outline-secondary" href="<?= e($connection ? url('/direct/pppoe/' . $connection['id']) : url('/direct/pppoe')) ?>"><?= __('common.cancel') ?></a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
