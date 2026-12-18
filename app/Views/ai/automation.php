<div class="page-head">
  <h1><?= e(__('ai.automation_rules')) ?></h1>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai')) ?>"><i class="bi bi-grid me-1"></i><?= e(__('ai.title')) ?></a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-target="#aiRuleModal"><i class="bi bi-plus-lg me-1"></i><?= e(__('common.add')) ?></button>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.automation_desc')) ?></p>

<div class="card mb-4">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th><?= e(__('common.name')) ?></th>
            <th><?= e(__('ai.category')) ?></th>
            <th class="text-end"><?= e(__('ai.schedule')) ?></th>
            <th><?= e(__('common.status')) ?></th>
            <th><?= e(__('ai.approval_required')) ?></th>
            <th class="text-end"><?= e(__('common.actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rules): ?>
            <?php foreach ($rules as $rule): ?>
              <tr>
                <td>
                  <div class="fw-medium"><?= e($rule['name']) ?></div>
                  <div class="small text-muted"><?= e($rule['description'] ?? '') ?></div>
                </td>
                <td><?= e(__('ai.cat.' . $rule['category'])) ?></td>
                <td class="text-end small text-muted"><?= e($rule['cron_expression']) ?></td>
                <td>
                  <span class="badge text-bg-<?= $rule['is_enabled'] === '1' ? 'success' : 'secondary' ?>">
                    <?= e($rule['is_enabled'] === '1' ? __('common.enable') : __('common.disable')) ?>
                  </span>
                </td>
                <td>
                  <span class="badge text-bg-<?= $rule['requires_approval'] === '1' ? 'warning' : 'info' ?>">
                    <?= e($rule['requires_approval'] === '1' ? __('common.yes') : __('common.no')) ?>
                  </span>
                </td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/ai/automation/' . (int) $rule['id'] . '/edit')) ?>"><i class="bi bi-pencil"></i></a>
                  <a class="btn btn-sm btn-<?= $rule['is_enabled'] === '1' ? 'danger' : 'success' ?>" href="<?= e(url('/ai/automation/' . (int) $rule['id'] . '/toggle')) ?>" onclick="return confirm('<?= e(__('ai.confirm_toggle_rule')) ?>')"><i class="bi bi-<?= $rule['is_enabled'] === '1' ? 'pause' : 'play' ?>"></i></a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td class="text-center text-muted" colspan="6"><?= e(__('ai.no_rules')) ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php ob_start(); ?>
<script>
(function () {
  const form = document.getElementById('aiRuleForm');
  if (!form) return;
  const cat = document.getElementById('ruleCategory');
  const cron = document.getElementById('ruleCron');
  const presets = {
    'daily_summary': '0 8 * * *',
    'weekly_report': '0 9 * * 1',
    'monthly_report': '0 9 1 * *',
    'network_anomaly': '*/15 * * * *',
    'billing_reminder': '0 10 * * *',
    'payment_followup': '0 14 * * *',
    'incident_notification': '*/5 * * * *',
  };
  if (cat && cron) {
    cat.addEventListener('change', () => {
      const v = presets[cat.value];
      if (v) cron.value = v;
    });
  }
})();
</script>
<?php $scripts = ob_get_clean(); ?>

<!-- Add/Edit Rule Modal -->
<div class="modal fade" id="aiRuleModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post" action="<?= e(url('/ai/automation')) ?>">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title"><?= e(__('ai.add_rule')) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label"><?= e(__('common.name')) ?> *</label>
              <input class="form-control" name="name" required maxlength="150">
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= e(__('ai.category')) ?> *</label>
              <select class="form-select" name="category" id="ruleCategory" required>
                <?php foreach (['daily_summary','weekly_report','monthly_report','network_anomaly','billing_reminder','payment_followup','incident_notification'] as $c): ?>
                  <option value="<?= e($c) ?>"><?= e(__('ai.cat.' . $c)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= e(__('ai.schedule')) ?> (cron) *</label>
              <input class="form-control" name="cron_expression" id="ruleCron" value="0 8 * * *" required maxlength="60">
              <div class="form-text"><?= e(__('ai.cron_help')) ?></div>
            </div>
            <div class="col-md-6">
              <div class="form-check form-switch mt-6">
                <input class="form-check-input" type="checkbox" name="is_enabled" value="1" checked>
                <label class="form-check-label"><?= e(__('ai.enabled')) ?></label>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-check form-switch mt-6">
                <input class="form-check-input" type="checkbox" name="requires_approval" value="1" checked>
                <label class="form-check-label"><?= e(__('ai.requires_approval')) ?></label>
              </div>
            </div>
            <div class="col-12">
              <label class="form-label"><?= e(__('common.description')) ?></label>
              <textarea class="form-control" name="description" rows="2" maxlength="1000"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal"><?= e(__('common.cancel')) ?></button>
          <button class="btn btn-primary"><?= e(__('common.save')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>
