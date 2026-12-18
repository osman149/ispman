<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('net.dashboard'), 'url' => '/direct/dashboard'],
  ['label' => __('routers.index'), 'url' => '/direct/routers'],
  ['label' => $title, 'url' => null],
]]) ?>
<?php
use App\Core\Session;
$router = $router ?? [];
$old = Session::pullOld();
$errors = $old['errors'] ?? [];
$oldInput = $old['old'] ?? [];
$action = $action ?? url('/direct/routers');
$method = $method ?? 'POST';
?>
<div class="row justify-content-center">
  <div class="col-xl-6">
    <div class="card card-direct">
      <div class="card-header">
        <h5 class="mb-0"><?= $router ? __('routers.edit') : __('routers.add') ?></h5>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e($action) ?>" novalidate>
          <?= csrf_field() ?>
          <?php if ($router): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
          
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label"><?= __('common.name') ?></label>
              <input type="text" name="name" class="form-control<?= is_invalid($errors, 'name') ?>" value="<?= e(old($oldInput, 'name', $router['name'] ?? '')) ?>" required>
              <?= err($errors, 'name') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= __('common.location') ?></label>
              <input type="text" name="location" class="form-control<?= is_invalid($errors, 'location') ?>" value="<?= e(old($oldInput, 'location', $router['location'] ?? '')) ?>">
              <?= err($errors, 'location') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= __('common.host') ?></label>
              <input type="text" name="lan_host" class="form-control<?= is_invalid($errors, 'lan_host') ?>" value="<?= e(old($oldInput, 'lan_host', $router['lan_host'] ?? '')) ?>" placeholder="192.168.1.1" required>
              <?= err($errors, 'lan_host') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= __('common.api_port') ?></label>
              <input type="number" name="api_port" class="form-control<?= is_invalid($errors, 'api_port') ?>" value="<?= e(old($oldInput, 'api_port', $router['api_port'] ?? 8729)) ?>" min="1" max="65535" required>
              <?= err($errors, 'api_port') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= __('net.api_timeout') ?></label>
              <input type="number" name="api_timeout" class="form-control<?= is_invalid($errors, 'api_timeout') ?>" value="<?= e(old($oldInput, 'api_timeout', $router['api_timeout'] ?? 10)) ?>" min="1" required>
              <div class="form-text"><?= __('net.api_timeout_desc') ?></div>
              <?= err($errors, 'api_timeout') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= __('net.command_timeout') ?></label>
              <input type="number" name="command_timeout" class="form-control<?= is_invalid($errors, 'command_timeout') ?>" value="<?= e(old($oldInput, 'command_timeout', $router['command_timeout'] ?? 30)) ?>" min="1" required>
              <div class="form-text"><?= __('net.command_timeout_desc') ?></div>
              <?= err($errors, 'command_timeout') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= __('net.ros_version') ?></label>
              <select name="ros_version" class="form-select<?= is_invalid($errors, 'ros_version') ?>">
                <option value="unknown" <?= old($oldInput, 'ros_version', $router['ros_version'] ?? 'unknown') === 'unknown' ? 'selected' : '' ?>><?= __('net.ros_unknown') ?></option>
                <option value="6" <?= old($oldInput, 'ros_version', $router['ros_version'] ?? 'unknown') === '6' ? 'selected' : '' ?>><?= __('net.ros_v6') ?></option>
                <option value="7" <?= old($oldInput, 'ros_version', $router['ros_version'] ?? 'unknown') === '7' ? 'selected' : '' ?>><?= __('net.ros_v7') ?></option>
              </select>
              <?= err($errors, 'ros_version') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= __('net.certificate_fingerprint') ?></label>
              <input type="text" name="certificate_fingerprint" class="form-control<?= is_invalid($errors, 'certificate_fingerprint') ?>" value="<?= e(old($oldInput, 'certificate_fingerprint', $router['certificate_fingerprint'] ?? '')) ?>" placeholder="SHA-256 fingerprint">
              <div class="form-text"><?= __('net.cert_fingerprint_desc') ?></div>
              <?= err($errors, 'certificate_fingerprint') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= __('net.api_username') ?></label>
              <input type="text" name="api_username" class="form-control<?= is_invalid($errors, 'api_username') ?>" value="<?= e(old($oldInput, 'api_username', $router['api_username'] ?? '')) ?>" placeholder="API username">
              <div class="form-text small text-muted"><?= __('net.api_username_desc') ?></div>
              <?= err($errors, 'api_username') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= __('net.api_password') ?></label>
              <input type="password" name="api_password" class="form-control<?= is_invalid($errors, 'api_password') ?>" <?php if ($router): ?>placeholder="Leave blank to keep existing"<?php else: ?>required<?php endif; ?>>
              <div class="form-text small text-muted"><?= $router ? __('net.api_password_keep') : __('net.api_password_new') ?></div>
              <?= err($errors, 'api_password') ?>
            </div>
            <div class="col-md-6">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="api_ssl" value="1" id="api_ssl" <?php if ((old($oldInput, 'api_ssl', $router['api_ssl'] ?? 0) == 1)): ?>checked<?php endif; ?>>
                <label class="form-check-label" for="api_ssl"><?= __('net.use_api_ssl') ?></label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="direct_api_enabled" value="1" id="direct_api_enabled" <?php if ((old($oldInput, 'direct_api_enabled', $router['direct_api_enabled'] ?? 0) == 1)): ?>checked<?php endif; ?>>
                <label class="form-check-label" for="direct_api_enabled"><?= __('net.enable_direct_api') ?></label>
              </div>
              <div class="form-text small text-muted"><?= __('net.enable_direct_api_desc') ?></div>
            </div>
            <div class="col-md-6">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="supports_pppoe" value="1" id="supports_pppoe" <?php if ((old($oldInput, 'supports_pppoe', $router['supports_pppoe'] ?? 1) == 1)): ?>checked<?php endif; ?>>
                <label class="form-check-label" for="supports_pppoe"><?= __('net.supports_pppoe') ?></label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="supports_hotspot" value="1" id="supports_hotspot" <?php if ((old($oldInput, 'supports_hotspot', $router['supports_hotspot'] ?? 0) == 1)): ?>checked<?php endif; ?>>
                <label class="form-check-label" for="supports_hotspot"><?= __('net.supports_hotspot') ?></label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" checked>
                <label class="form-check-label" for="is_active"><?= __('common.active') ?></label>
              </div>
            </div>
          </div>

          <div class="d-grid gap-2 mt-4">
            <button class="btn btn-primary"><?= __('common.save') ?></button>
            <a class="btn btn-outline-secondary" href="<?= e($router ? url('/direct/routers/' . $router['id']) : url('/direct/routers')) ?>"><?= __('common.cancel') ?></a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
