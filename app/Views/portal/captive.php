<div class="captive-portal">
  <div class="box">
    <div class="card border-danger">
      <div class="card-header bg-danger text-white text-center">
        <i class="bi bi-wifi-off me-2"></i>
        <h5 class="mb-0"><?= e(__('portal.captive_title')) ?></h5>
      </div>
      <div class="card-body text-center">
        <?php if ((string) ($customer['status'] ?? '') === 'suspended' && ($customer['suspension_reason'] ?? '') === 'quota_exceeded'): ?>
          <h4 class="text-danger mb-3"><?= e(__('portal.data_quota_exceeded')) ?></h4>
          <p class="text-muted mb-4"><?= e(__('portal.captive_quota_body', ['name' => $customer['full_name']])) ?></p>

          <?php if ($usage): ?>
            <div class="table-responsive mb-4">
              <table class="table table-borderless align-middle">
                <tr><td class="fw-medium"><?= e(__('portal.used_this_cycle')) ?></td><td class="text-end fw-semibold"><?= e(number_format(((int) ($usage['bytes_in'] ?? 0) + (int) ($usage['bytes_out'] ?? 0)) / 1048576, 2)) ?> GB</td></tr>
                <?php if ((int) ($usage['quota_mb'] ?? 0) > 0): ?>
                  <tr><td class="fw-medium"><?= e(__('portal.data_quota')) ?></td><td class="text-end fw-semibold"><?= e(num((int) $usage['quota_mb'])) ?> MB</td></tr>
                <?php endif; ?>
                <tr><td class="fw-medium"><?= e(__('portal.cycle')) ?></td><td class="text-end"><?= e($usage['cycle_start'] ?? '-') ?> &mdash; <?= e($usage['cycle_end'] ?? '-') ?></td></tr>
              </table>
            </div>
          <?php endif; ?>

          <p class="mb-4"><?= e(__('portal.captive_quota_action')) ?></p>
          <a href="<?= e(url('/portal/dashboard')) ?>" class="btn btn-outline-light"><?= e(__('portal.back_to_portal')) ?></a>
        <?php elseif ((string) ($customer['status'] ?? '') === 'suspended'): ?>
          <h4 class="text-danger mb-3"><?= e(__('portal.account_suspended')) ?></h4>
          <p class="text-muted mb-4"><?= e(__('portal.captive_suspended_body')) ?></p>
          <p class="mb-4"><?= e(__('portal.captive_contact_support')) ?></p>
          <a href="mailto:support@baizid.online" class="btn btn-outline-light"><?= e(__('portal.contact_support')) ?></a>
        <?php else: ?>
          <h4 class="text-danger mb-3"><?= e(__('portal.service_unavailable')) ?></h4>
          <p class="text-muted mb-4"><?= e(__('portal.captive_service_body')) ?></p>
          <a href="mailto:support@baizid.online" class="btn btn-outline-light"><?= e(__('portal.contact_support')) ?></a>
        <?php endif; ?>
      </div>
      <div class="card-footer text-center small text-muted">
        &copy; <?= date('Y') ?> Baizid Online (BOL) &mdash; <?= e(__('portal.tagline')) ?>
      </div>
    </div>
  </div>
</div>
