<div class="page-head">
  <h1><?= e(__('importexport.import_customers')) ?></h1>
  <a class="btn btn-outline-secondary" href="<?= e(url('/importexport')) ?>"><?= e(__('common.back')) ?></a>
</div>

<div class="card">
  <div class="card-body">
    <div class="alert alert-info">
      <strong><?= e(__('importexport.csv_format')) ?></strong><br>
      Required columns: customer_id, full_name, phone<br>
      Optional: email, address, area_id, package_id, status, billing_mode
    </div>

    <form method="post" action="<?= e(url('/importexport/customers/import')) ?>" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label"><?= e(__('importexport.upload_csv')) ?> <span class="text-danger">*</span></label>
        <input type="file" name="file" class="form-control" accept=".csv" required>
        <div class="form-text"><?= e(__('importexport.template_customers')) ?></div>
      </div>
      <button class="btn btn-primary"><?= e(__('importexport.upload_csv')) ?></button>
      <a class="btn btn-outline-secondary ms-2" href="<?= e(url('/importexport/customers/export')) ?>"><?= e(__('common.export')) ?></a>
    </form>
  </div>
</div>
