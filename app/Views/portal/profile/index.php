<div class="row g-3">
  <div class="col-lg-8">
    <div class="portal-card">
      <div class="card-header"><?= e(__('portal.your_profile')) ?></div>
      <div class="card-body">
        <form method="post" action="#" novalidate>
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label"><?= e(__('customers.code')) ?></label>
              <input type="text" class="form-control" value="<?= e($customer['customer_code'] ?? '') ?>" readonly>
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('common.status')) ?></label>
              <input type="text" class="form-control" value="<?= e(__('status.' . ($customer['status'] ?? 'pending_install'))) ?>" readonly>
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('customers.name')) ?></label>
              <input type="text" class="form-control" value="<?= e($customer['full_name'] ?? '') ?>">
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('common.phone')) ?></label>
              <input type="text" class="form-control" value="<?= e($customer['phone'] ?? '') ?>">
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('common.email')) ?></label>
              <input type="email" class="form-control" value="<?= e($customer['email'] ?? '') ?>">
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('customers.area')) ?></label>
              <input type="text" class="form-control" value="<?= e($customer['area_name'] ?? __('common.none')) ?>">
            </div>
            <div class="col-6">
              <label class="form-label"><?= e(__('customers.registered')) ?></label>
              <input type="text" class="form-control" value="<?= e(fmt_date($customer['registered_at'] ?? null)) ?>" readonly>
            </div>
            <div class="col-12">
              <label class="form-label"><?= e(__('customers.address')) ?></label>
              <textarea class="form-control" rows="3"><?= e($customer['address'] ?? '') ?></textarea>
            </div>
          </div>
          <button type="submit" class="btn btn-primary mt-3"><?= e(__('common.save')) ?></button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="portal-card">
      <div class="card-header"><?= e(__('portal.documents')) ?></div>
      <div class="card-body">
        <?php if ($docs): ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($docs as $d): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <span><i class="bi bi-file-earmark me-1 text-muted"></i><?= e($d['doc_type']) ?> &mdash; <?= e($d['file_name']) ?></span>
                <small class="text-muted"><?= e(fmt_date($d['created_at'])) ?></small>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="text-muted small text-center"><?= e(__('portal.no_documents')) ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
