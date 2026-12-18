<div class="auth-portal">
  <div class="box">
    <div class="card">
      <div class="card-header text-center bg-white pb-3">
        <img src="https://github.com/osman149/ispman/blob/main/public/assets/img/ispman.png" alt="" width="48" height="48" class="mb-2">
        <h4 class="mb-0" style="color:var(--portal-navy)">BOL Customer Portal</h4>
        <p class="text-muted small mb-0"><?= e(__('portal.sign_in_to_your_account')) ?></p>
      </div>
      <div class="card-body">
        <form method="post" action="<?= e(url('/portal/login')) ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="_portal" value="1">
          <div class="mb-3">
            <label class="form-label"><?= e(__('portal.phone_or_email')) ?></label>
            <input type="text" name="identifier" class="form-control" required placeholder="<?= e(__('portal.enter_phone_or_email')) ?>" autocomplete="username">
          </div>
          <div class="mb-3">
            <label class="form-label"><?= e(__('portal.password')) ?></label>
            <input type="password" name="password" class="form-control" required placeholder="<?= e(__('portal.enter_password')) ?>" autocomplete="current-password">
          </div>
          <div class="mb-3 form-check">
            <input type="checkbox" name="remember" class="form-check-input" id="rememberMe">
            <label class="form-check-label" for="rememberMe"><?= e(__('portal.remember_me')) ?></label>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2"><?= e(__('portal.sign_in')) ?></button>
        </form>
        <hr class="my-3">
        <div class="text-center small">
          <p><?= e(__('portal.new_customer')) ?> <a href="<?= e(url('/portal/register')) ?>" class="fw-medium text-decoration-none"><?= e(__('portal.register_now')) ?></a></p>
          <p><?= e(__('portal.forgot_password')) ?> <a href="mailto:support@baizid.online" class="fw-medium text-decoration-none"><?= e(__('portal.contact_support')) ?></a></p>
        </div>
      </div>
    </div>
  </div>
</div>
