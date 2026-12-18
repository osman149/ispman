<?= \App\Core\View::partial('components/breadcrumb', ['breadcrumbs' => [
  ['label' => __('nav.dashboard'), 'url' => '/'],
  ['label' => __('nav.tickets'), 'url' => '/tickets'],
  ['label' => '#' . e($ticket['ticket_no']), 'url' => null],
]]) ?>
<div class="page-head">
  <h1><?= e(__('common.ticket_no')) ?> #<?= e($ticket['ticket_no']) ?></h1>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/tickets')) ?>" class="btn btn-outline-secondary"><?= e(__('common.back')) ?></a>
    <?php if (can('tickets.manage')): ?>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#replyModal"><i class="bi bi-reply me-1"></i><?= e(__('common.reply')) ?></button>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= e(__('portal.ticket_details')) ?></div>
      <div class="card-body">
        <div class="mb-3"><label class="form-label text-muted small"><?= e(__('common.subject')) ?></label><div class="fw-medium"><?= e($ticket['subject']) ?></div></div>
        <div class="mb-3"><label class="form-label text-muted small"><?= e(__('customers.name')) ?></label><div><?= e($ticket['customer_name']) ?> <span class="badge text-bg-secondary ms-1">#<?= e($ticket['customer_code']) ?></span></div></div>
        <div class="mb-3"><label class="form-label text-muted small"><?= e(__('common.phone')) ?></label><div><?= e($ticket['customer_phone']) ?></div></div>
        <div class="mb-3"><label class="form-label text-muted small"><?= e(__('common.category')) ?></label><div><?= e(__('tickets.category.' . $ticket['category'])) ?></div></div>
        <div class="mb-3"><label class="form-label text-muted small"><?= e(__('common.priority')) ?></label><span class="badge text-bg-<?= $ticket['priority'] === 'urgent' ? 'danger' : ($ticket['priority'] === 'high' ? 'warning' : ($ticket['priority'] === 'low' ? 'info' : 'primary')) ?>"><?= e(__('tickets.priority.' . $ticket['priority'])) ?></span></div>
        <div class="mb-3"><label class="form-label text-muted small"><?= e(__('common.status')) ?></label><span class="badge text-bg-<?= $ticket['status'] === 'resolved' ? 'success' : ($ticket['status'] === 'open' ? 'primary' : ($ticket['status'] === 'closed' ? 'secondary' : 'warning')) ?>"><?= e(__('tickets.status.' . $ticket['status'])) ?></span></div>
        <div class="mb-3"><label class="form-label text-muted small"><?= e(__('common.who')) ?></label><div><?= e($ticket['assigned_name'] ?? __('common.none')) ?></div></div>
        <div class="mb-3"><label class="form-label text-muted small"><?= e(__('common.created')) ?></label><div><?= e(fmt_datetime($ticket['created_at'])) ?></div></div>
        <?php if ($ticket['closed_at']): ?><div class="mb-0"><label class="form-label text-muted small"><?= e(__('common.when')) ?></label><div><?= e(fmt_datetime($ticket['closed_at'])) ?></div></div><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card h-100">
      <div class="card-header"><?= e(__('common.conversation')) ?></div>
      <div class="card-body p-0" style="max-height:500px;overflow-y:auto">
        <div class="list-group list-group-flush">
          <div class="list-group-item p-3 bg-light border-0">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="fw-medium"><?= e($ticket['customer_name']) ?> (Customer)</div>
                <div class="small text-muted"><?= e(fmt_datetime($ticket['created_at'])) ?></div>
              </div>
              <span class="badge text-bg-info"><?= e(__('tickets.opened_via.' . $ticket['opened_via'])) ?></span>
            </div>
            <div class="mt-2"><?= nl2br(e($ticket['subject'] ?? '')) ?></div>
          </div>
          <?php foreach ($replies as $r): ?>
            <div class="list-group-item p-3<?= $r['is_internal'] ? ' bg-warning bg-opacity-10' : '' ?>">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="fw-medium"><?= e($r['user_name'] ?? __('common.none')) ?> <span class="badge text-bg-<?= $r['is_internal'] ? 'dark' : 'primary' ?> ms-1"><?= $r['is_internal'] ? __('common.internal') : __('portal.staff_reply') ?></span></div>
                  <div class="small text-muted"><?= e(fmt_datetime($r['created_at'])) ?></div>
                </div>
                <?php if ($r['is_internal']): ?><span class="badge text-bg-dark"><?= e(__('common.internal_note')) ?></span><?php endif; ?>
              </div>
              <div class="mt-2"><?= nl2br(e($r['body'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if (can('tickets.manage')): ?>
<div class="modal fade" id="replyModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="<?= e(url('/tickets/' . $ticket['id'] . '/reply')) ?>">
        <?= csrf_field() ?>
        <div class="modal-header">
          <h5 class="modal-title"><?= e(__('common.reply')) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label"><?= e(__('common.notes')) ?></label>
            <textarea name="body" class="form-control" rows="4" required></textarea>
          </div>
          <div class="mb-3 form-check">
            <input type="checkbox" name="is_internal" class="form-check-input" id="isInternal">
            <label class="form-check-label" for="isInternal"><?= e(__('common.internal_note')) ?></label>
          </div>
          <div class="mb-3">
            <label class="form-label"><?= e(__('common.status')) ?></label>
            <select name="status" class="form-select">
              <option value=""><?= e(__('common.keep_current')) ?></option>
              <option value="open"><?= e(__('tickets.status.open')) ?></option>
              <option value="in_progress"><?= e(__('tickets.status.in_progress')) ?></option>
              <option value="waiting_customer"><?= e(__('tickets.status.waiting_customer')) ?></option>
              <option value="resolved"><?= e(__('tickets.status.resolved')) ?></option>
              <option value="closed"><?= e(__('tickets.status.closed')) ?></option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= e(__('common.cancel')) ?></button>
          <button type="submit" class="btn btn-primary"><?= e(__('common.send')) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
