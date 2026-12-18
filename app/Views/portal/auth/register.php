<div class="auth-portal">
  <div class="box">
    <div class="card">
      <div class="card-header text-center bg-white pb-3">
        <img src="https://github.com/osman149/ispman/blob/main/public/assets/img/ispman.png" alt="" width="48" height="48" class="mb-2">
        <h4 class="mb-0" style="color:var(--portal-navy)">BOL Customer Portal</h4>
        <p class="text-muted small mb-0"><?= e(__('portal.create_account')) ?></p>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(url('/portal/register')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label"><?= e(__('customers.name')) ?></label>
              <input type="text" name="full_name" class="form-control<?= is_invalid($errors ?? [], 'full_name') ?>" required value="<?= old($old ?? [], 'full_name') ?>" placeholder="<?= e(__('customers.name')) ?>">
              <?= err($errors ?? [], 'full_name') ?>
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('common.phone')) ?></label>
              <input type="text" name="phone" class="form-control<?= is_invalid($errors ?? [], 'phone') ?>" required value="<?= old($old ?? [], 'phone') ?>" placeholder="01712345678">
              <?= err($errors ?? [], 'phone') ?>
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('customers.alt_phone')) ?></label>
              <input type="text" name="alt_phone" class="form-control<?= is_invalid($errors ?? [], 'alt_phone') ?>" value="<?= old($old ?? [], 'alt_phone') ?>" placeholder="<?= e(__('customers.alt_phone')) ?>">
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('common.email')) ?></label>
              <input type="email" name="email" class="form-control<?= is_invalid($errors ?? [], 'email') ?>" value="<?= old($old ?? [], 'email') ?>" placeholder="<?= e(__('common.email')) ?>">
              <?= err($errors ?? [], 'email') ?>
            </div>
            <div class="col-12">
              <label class="form-label"><?= e(__('customers.address')) ?></label>
              <input type="text" name="address" class="form-control<?= is_invalid($errors ?? [], 'address') ?>" required value="<?= old($old ?? [], 'address') ?>" placeholder="<?= e(__('customers.address')) ?>">
              <?= err($errors ?? [], 'address') ?>
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('customers.area')) ?></label>
              <select name="area_id" class="form-select<?= is_invalid($errors ?? [], 'area_id') ?>" required>
                <option value=""><?= e(__('common.select_area')) ?></option>
                <?php foreach ($areas as $a): ?><option value="<?= e($a['id']) ?>"<?= selected(old($old ?? [], 'area_id'), $a['id']) ?>><?= e($a['name']) ?></option><?php endforeach; ?>
              </select>
              <?= err($errors ?? [], 'area_id') ?>
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('customers.package')) ?></label>
              <select name="package_id" class="form-select<?= is_invalid($errors ?? [], 'package_id') ?>" required>
                <option value=""><?= e(__('common.select_package')) ?></option>
                <?php foreach ($pkgs as $p): ?><option value="<?= e($p['id']) ?>"<?= selected(old($old ?? [], 'package_id'), $p['id']) ?>><?= e($p['name']) ?> &mdash; <?= e(money($p['price'])) ?></option><?php endforeach; ?>
              </select>
              <?= err($errors ?? [], 'package_id') ?>
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('customers.password')) ?></label>
              <input type="password" name="password" class="form-control<?= is_invalid($errors ?? [], 'password') ?>" required placeholder="<?= e(__('portal.enter_password')) ?>">
              <?= err($errors ?? [], 'password') ?>
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('validation.confirmed')) ?></label>
              <input type="password" name="password_confirm" class="form-control<?= is_invalid($errors ?? [], 'password_confirm') ?>" required placeholder="<?= e(__('portal.confirm_password')) ?>">
              <?= err($errors ?? [], 'password_confirm') ?>
            </div>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2 mt-3"><?= e(__('portal.register')) ?></button>
        </form>
        <hr class="my-3">
        <div class="text-center small">
          <p><?= e(__('portal.already_have_account')) ?> <a href="<?= e(url('/portal/login')) ?>" class="fw-medium text-decoration-none"><?= e(__('portal.sign_in')) ?></a></p>
        </div>
      </div>
    </div>
  </div>
</div>
