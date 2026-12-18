<div class="page-head">
  <h1><?= e(__('importexport.center')) ?></h1>
</div>

<div class="row g-4">
  <div class="col-md-6 col-lg-4">
    <div class="card h-100">
      <div class="card-body">
        <h5 class="card-title"><?= e(__('customers.add')) ?></h5>
        <p class="text-muted small"><?= e(__('importexport.csv_format')) ?></p>
        <div class="d-grid gap-2">
          <a class="btn btn-primary" href="<?= e(url('/importexport/customers/import')) ?>"><i class="bi bi-cloud-arrow-up me-1"></i><?= e(__('importexport.upload_csv')) ?></a>
          <a class="btn btn-outline-secondary" href="<?= e(url('/importexport/customers/export')) ?>"><i class="bi bi-cloud-arrow-down me-1"></i><?= e(__('common.export')) ?></a>
          <a class="btn btn-outline-secondary btn-sm" href="#" onclick="alert('<?= e(__('importexport.template_customers')) ?>')"><i class="bi bi-file-earmark me-1"></i><?= e(__('importexport.download_template')) ?></a>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-lg-4">
    <div class="card h-100">
      <div class="card-body">
        <h5 class="card-title"><?= e(__('payments.collected')) ?></h5>
        <p class="text-muted small"><?= e(__('importexport.csv_format')) ?></p>
        <div class="d-grid gap-2">
          <a class="btn btn-primary" href="<?= e(url('/importexport/payments/import')) ?>"><i class="bi bi-cloud-arrow-up me-1"></i><?= e(__('importexport.upload_csv')) ?></a>
          <a class="btn btn-outline-secondary" href="<?= e(url('/importexport/payments/export')) ?>"><i class="bi bi-cloud-arrow-down me-1"></i><?= e(__('common.export')) ?></a>
          <a class="btn btn-outline-secondary btn-sm" href="#" onclick="alert('<?= e(__('importexport.template_payments')) ?>')"><i class="bi bi-file-earmark me-1"></i><?= e(__('importexport.download_template')) ?></a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card mt-4">
  <div class="card-body bg-light">
    <h6 class="text-muted small mb-3"><?= e(__('importexport.csv_format')) ?></h6>
    <div class="row g-3">
      <div class="col-md-6">
        <strong><?= e(__('importexport.customer_id')) ?>:</strong> customer_id, full_name, phone, email, address, area_id, package_id, status, billing_mode
      </div>
      <div class="col-md-6">
        <strong><?= e(__('importexport.receipt_no')) ?>:</strong> receipt_no, customer_id, amount, method, notes, received_at
      </div>
    </div>
    <div class="mt-3 p-3 bg-white border rounded small">
      customer_id must be unique. For payments, receipt_no must be unique and customer_id must match an existing customer.
    </div>
  </div>
</div>
