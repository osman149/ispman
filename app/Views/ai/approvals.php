<div class="page-head">
  <h1><?= e(__('ai.approvals')) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai')) ?>"><i class="bi bi-grid me-1"></i><?= e(__('ai.title')) ?></a>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.approvals_desc')) ?></p>

<div class="row g-3 mb-4">
  <div class="col-12 col-xl-6">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-clock me-1"></i><?= e(__('ai.pending_approvals')) ?></div>
      <div class="card-body p-0">
        <?php if ($pending): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th><?= e(__('ai.action')) ?></th>
                  <th><?= e(__('ai.rule')) ?></th>
                  <th><?= e(__('ai.requested_by')) ?></th>
                  <th><?= e(__('common.when')) ?></th>
                  <th class="text-end"><?= e(__('common.actions')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($pending as $a): ?>
                  <tr>
                    <td><span class="badge text-bg-info"><?= e(__('ai.action.' . $a['action_type'])) ?></span></td>
                    <td><?= e($a['rule_name'] ?? '—') ?></td>
                    <td><?= e($a['requested_by_name'] ?? '—') ?></td>
                    <td class="small text-muted"><?= e(fmt_datetime($a['requested_at'])) ?></td>
                    <td class="text-end">
                      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-target="#aiDecideModal<?= (int) $a['id'] ?>"><i class="bi bi-check2"></i></button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php else: ?>
            <div class="p-4 text-center text-muted"><?= e(__('ai.no_pending_approvals')) ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-6">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-history me-1"></i><?= e(__('ai.decided_approvals')) ?></div>
      <div class="card-body p-0">
        <?php if ($decided): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th><?= e(__('ai.action')) ?></th>
                  <th><?= e(__('ai.rule')) ?></th>
                  <th><?= e(__('ai.decision')) ?></th>
                  <th><?= e(__('ai.decided_by')) ?></th>
                  <th><?= e(__('common.when')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($decided as $a): ?>
                  <tr>
                    <td><span class="badge text-bg-info"><?= e(__('ai.action.' . $a['action_type'])) ?></span></td>
                    <td><?= e($a['rule_name'] ?? '—') ?></td>
                    <td><span class="badge text-bg-<?= $a['status'] === 'approved' ? 'success' : 'danger' ?>"><?= e(__('ai.' . $a['status'])) ?></span></td>
                    <td><?= e($a['decided_by_name'] ?? '—') ?></td>
                    <td class="small text-muted"><?= e($a['decided_at'] ? fmt_datetime($a['decided_at']) : '—') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php else: ?>
            <div class="p-4 text-center text-muted"><?= e(__('ai.no_decided_approvals')) ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php foreach ($pending as $a): ?>
<div class="modal fade" id="aiDecideModal<?= (int) $a['id'] ?>" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="<?= e(url('/ai/approvals/' . (int) $a['id'] . '/decide')) ?>">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title"><?= e(__('ai.decide_approval')) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p><?= e(__('ai.approve_action_desc', ['action' => __('ai.action.' . $a['action_type']), 'rule' => $a['rule_name'] ?? '—'])) ?></p>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label"><?= e(__('ai.decision')) ?> *</label>
              <select class="form-select" name="decision" required>
                <option value="approved"><?= e(__('ai.approved')) ?></option>
                <option value="rejected"><?= e(__('ai.rejected')) ?></option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label"><?= e(__('ai.reason')) ?></label>
              <input class="form-control" name="reason" placeholder="<?= e(__('ai.reason_placeholder')) ?>">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal"><?= e(__('common.cancel')) ?></button>
          <button class="btn btn-primary"><?= e(__('common.decide')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>
