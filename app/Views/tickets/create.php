<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.tickets'), 'url' => '/tickets'],
  ['label' => __('tickets.new_ticket'), 'url' => null],
]]) ?>
<div class="page-head">
  <h1><?= e(__('tickets.new_ticket')) ?></h1>
  <a href="<?= e(url('/tickets')) ?>" class="btn btn-outline-secondary"><?= e(__('common.back')) ?></a>
</div>

<div class="card">
  <div class="card-body">
    <form method="post" action="<?= e(url('/tickets')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-6">
          <label class="form-label"><?= e(__('customers.name')) ?> <span class="text-danger">*</span></label>
          <select name="customer_id" class="form-select<?= is_invalid($errors ?? [], 'customer_id') ?>" required>
            <option value=""><?= e(__('common.select_customer')) ?></option>
            <?php foreach ($customers as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['full_name']) ?> (#<?= e($c['customer_code']) ?>) · <?= e($c['phone']) ?></option><?php endforeach; ?>
          </select>
          <?= err($errors ?? [], 'customer_id') ?>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('common.subject')) ?> <span class="text-danger">*</span></label>
          <input type="text" name="subject" class="form-control<?= is_invalid($errors ?? [], 'subject') ?>" required value="<?= old($old ?? [], 'subject') ?>" placeholder="<?= e(__('portal.enter_subject')) ?>">
          <?= err($errors ?? [], 'subject') ?>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('common.category')) ?></label>
          <select name="category" class="form-select">
            <option value="connectivity"><?= e(__('tickets.category.connectivity')) ?></option>
            <option value="speed"><?= e(__('tickets.category.speed')) ?></option>
            <option value="billing"><?= e(__('tickets.category.billing')) ?></option>
            <option value="installation"><?= e(__('tickets.category.installation')) ?></option>
            <option value="relocation"><?= e(__('tickets.category.relocation')) ?></option>
            <option value="other"><?= e(__('tickets.category.other')) ?></option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('common.priority')) ?></label>
          <select name="priority" class="form-select">
            <option value="normal"><?= e(__('tickets.priority.normal')) ?></option>
            <option value="high"><?= e(__('tickets.priority.high')) ?></option>
            <option value="urgent"><?= e(__('tickets.priority.urgent')) ?></option>
            <option value="low"><?= e(__('tickets.priority.low')) ?></option>
          </select>
        </div>
        <div class="col-6">
          <label class="form-label"><?= e(__('common.who')) ?></label>
          <select name="assigned_to" class="form-select">
            <option value=""><?= e(__('common.unassigned')) ?></option>
            <?php foreach ($staff as $s): ?><option value="<?= e($s['id']) ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label"><?= e(__('common.notes')) ?> <span class="text-danger">*</span></label>
          <textarea name="body" class="form-control<?= is_invalid($errors ?? [], 'body') ?>" required rows="5" placeholder="<?= e(__('portal.describe_issue')) ?>"><?= old($old ?? [], 'body') ?></textarea>
          <?= err($errors ?? [], 'body') ?>
        </div>
      </div>
      <button type="submit" class="btn btn-primary mt-3"><?= e(__('portal.submit_ticket')) ?></button>
      <a href="<?= e(url('/tickets')) ?>" class="btn btn-outline-secondary mt-3 ms-2"><?= e(__('common.cancel')) ?></a>
    </form>
  </div>
</div>
