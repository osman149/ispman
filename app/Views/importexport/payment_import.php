<div class="page-head">
  <h1><?= e(__('importexport.import_payments')) ?></h1>
  <a class="btn btn-outline-secondary" href="<?= e(url('/importexport')) ?>"><?= e(__('common.back')) ?></a>
</div>

<div class="card">
  <div class="card-body">
    <div class="alert alert-info">
      <strong><?= e(__('importexport.csv_format')) ?></strong><br>
      Required columns: receipt_no, customer_id, amount, method<br>
      Optional: notes, received_at
    </div>

    <form method="post" action="<?= e(url('/importexport/payments/import')) ?>" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label"><?= e(__('importexport.upload_csv')) ?> <span class="text-danger">*</span></label>
        <input type="file" name="file" class="form-control" accept=".csv" required>
        <div class="form-text"><?= e(__('importexport.template_payments')) ?></div>
      </div>
      <?php $from = date('Y-m-01'); $to = date('Y-m-t'); ?>
      <button class="btn btn-primary"><?= e(__('importexport.upload_csv')) ?></button>
      <a class="btn btn-outline-secondary ms-2" href="<?= e(url('/importexport/payments/export?from=' . $from . '&to=' . $to)) ?>"><?= e(__('common.export')) ?></a>
    </form>
  </div>
</div>
