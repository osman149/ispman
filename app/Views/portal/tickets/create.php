<div class="portal-card">
  <div class="card-header"><?= e(__('portal.new_ticket')) ?></div>
  <div class="card-body">
    <form method="post" action="<?= e(url('/portal/tickets')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-12">
          <label class="form-label"><?= e(__('common.subject')) ?></label>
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
          </select>
        </div>
        <div class="col-12">
          <label class="form-label"><?= e(__('common.notes')) ?></label>
          <textarea name="description" class="form-control<?= is_invalid($errors ?? [], 'description') ?>" required rows="5" placeholder="<?= e(__('portal.describe_issue')) ?>"><?= old($old ?? [], 'description') ?></textarea>
          <?= err($errors ?? [], 'description') ?>
        </div>
      </div>
      <button type="submit" class="btn btn-primary mt-3"><?= e(__('portal.submit_ticket')) ?></button>
      <a href="<?= e(url('/portal/tickets')) ?>" class="btn btn-outline-secondary mt-3 ms-2"><?= e(__('common.cancel')) ?></a>
    </form>
  </div>
</div>
