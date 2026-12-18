<div class="page-head">
  <h1><?= e(__('ai.settings')) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai')) ?>"><i class="bi bi-grid me-1"></i><?= e(__('ai.title')) ?></a>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.settings_desc2')) ?></p>

<div class="row g-3">
  <div class="col-lg-8">
    <form method="post" action="<?= e(url('/ai/settings')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="card mb-3">
        <div class="card-body">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="enabled" name="enabled" value="1"<?= checked(old($old, 'enabled', $cfg['enabled'] ? '1' : '0') === '1') ?>>
            <label class="form-check-label" for="enabled"><?= e(__('ai.enabled')) ?></label>
          </div>
          <div class="form-text mb-3"><?= e(__('ai.enabled_help')) ?></div>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="provider"><?= e(__('ai.provider')) ?> *</label>
              <select class="form-select<?= is_invalid($errors, 'provider') ?>" id="provider" name="provider">
                <?php foreach ($providers as $k => $label): ?>
                  <option value="<?= e($k) ?>" data-default="<?= e($defaultModels[$k] ?? '') ?>"<?= selected(old($old, 'provider', $cfg['provider']), $k) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
              <?= err($errors, 'provider') ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="model"><?= e(__('ai.model')) ?></label>
              <input class="form-control<?= is_invalid($errors, 'model') ?>" id="model" name="model" maxlength="100" value="<?= old($old, 'model', $cfg['model']) ?>" placeholder="<?= e($defaultModels[$cfg['provider']] ?? '') ?>">
              <div class="form-text"><?= e(__('ai.model_help')) ?></div>
              <?= err($errors, 'model') ?>
            </div>

            <div class="col-12">
              <label class="form-label" for="api_key"><?= e(__('ai.api_key')) ?></label>
              <input type="password" class="form-control<?= is_invalid($errors, 'api_key') ?>" id="api_key" name="api_key" maxlength="300" autocomplete="new-password" placeholder="<?= e($cfg['api_key'] !== '' ? __('ai.api_key_placeholder') : 'sk-...') ?>">
              <div class="form-text">
                <?php if ($cfg['api_key'] !== ''): ?><span class="text-success"><i class="bi bi-shield-lock me-1"></i><?= e(__('ai.api_key_set')) ?></span><?php else: ?><span class="text-muted"><?= e(__('ai.api_key_missing')) ?></span><?php endif; ?>
              </div>
              <?= err($errors, 'api_key') ?>
            </div>

            <?php if ($cfg['api_key'] !== ''): ?>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="clear_key" name="clear_key" value="1"<?= checked(old($old, 'clear_key', '') === '1') ?>>
                  <label class="form-check-label" for="clear_key"><?= e(__('ai.clear_key')) ?></label>
                </div>
              </div>
            <?php endif; ?>

            <div class="col-md-4">
              <label class="form-label" for="temperature"><?= e(__('ai.temperature')) ?> *</label>
              <input type="number" step="0.05" min="0" max="1" class="form-control<?= is_invalid($errors, 'temperature') ?>" id="temperature" name="temperature" value="<?= old($old, 'temperature', (string) $cfg['temperature']) ?>">
              <div class="form-text"><?= e(__('ai.temperature_help')) ?></div>
              <?= err($errors, 'temperature') ?>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="max_tokens"><?= e(__('ai.max_tokens')) ?> *</label>
              <input type="number" step="1" min="128" max="4096" class="form-control<?= is_invalid($errors, 'max_tokens') ?>" id="max_tokens" name="max_tokens" value="<?= old($old, 'max_tokens', (string) $cfg['max_tokens']) ?>">
              <div class="form-text"><?= e(__('ai.max_tokens_help')) ?></div>
              <?= err($errors, 'max_tokens') ?>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="base_url"><?= e(__('ai.base_url')) ?></label>
              <input type="url" class="form-control<?= is_invalid($errors, 'base_url') ?>" id="base_url" name="base_url" maxlength="255" value="<?= old($old, 'base_url', $cfg['base_url']) ?>" placeholder="https://api.example.com/v1">
              <div class="form-text"><?= e(__('ai.base_url_help')) ?></div>
              <?= err($errors, 'base_url') ?>
            </div>
          </div>
        </div>
        <div class="card-footer bg-transparent d-flex justify-content-end">
          <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i><?= e(__('ai.save')) ?></button>
        </div>
      </div>
    </form>
  </div>

  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-header"><?= e(__('ai.test_connection')) ?></div>
      <div class="card-body">
        <p class="small text-muted"><?= e(__('ai.settings_desc')) ?></p>
        <form method="post" action="<?= e(url('/ai/test')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn-outline-primary w-100"<?= $cfg['api_key'] === '' ? ' disabled' : '' ?>><i class="bi bi-plug me-1"></i><?= e(__('ai.test_connection')) ?></button>
        </form>
        <?php if ($cfg['api_key'] === ''): ?><div class="form-text mt-2"><?= e(__('ai.test_no_key')) ?></div><?php endif; ?>
      </div>
    </div>
    <div class="alert alert-info small mb-0">
      <i class="bi bi-shield-lock me-1"></i><?= e(__('ai.security_note')) ?>
    </div>
  </div>
</div>

<?php ob_start(); ?>
<script>
(function () {
  const p = document.getElementById('provider'), m = document.getElementById('model');
  if (!p || !m) return;
  const sync = () => { const o = p.options[p.selectedIndex]; m.placeholder = (o && o.dataset.default) || ''; };
  p.addEventListener('change', sync);
  sync();
})();
</script>
<?php $scripts = ob_get_clean(); ?>
