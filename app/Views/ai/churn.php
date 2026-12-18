<div class="page-head">
  <h1><?= e(__('ai.churn')) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai')) ?>"><i class="bi bi-grid me-1"></i><?= e(__('ai.title')) ?></a>
    <a class="btn btn-primary" href="<?= e(url('/ai/assistant')) ?>"><i class="bi bi-chat-dots me-1"></i><?= e(__('ai.ask_assistant')) ?></a>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.churn_desc')) ?></p>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="kpi rose"><div class="v"><?= e(num($counts['high'])) ?></div><div class="l"><?= e(__('ai.high_risk')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi amber"><div class="v"><?= e(num($counts['medium'])) ?></div><div class="l"><?= e(__('ai.medium_risk')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi slate"><div class="v"><?= e(num($counts['low'])) ?></div><div class="l"><?= e(__('ai.low_risk')) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="kpi blue"><div class="v"><?= e(num($total)) ?></div><div class="l"><?= e(__('ai.risk')) ?></div></div></div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span><?= e(__('ai.churn_top')) ?></span>
    <div class="btn-group btn-group-sm" role="group">
      <a class="btn btn-<?= $risk === '' ? 'primary' : 'outline-secondary' ?>" href="<?= e(url('/ai/churn')) ?>"><?= e(__('ai.all_risks')) ?></a>
      <a class="btn btn-<?= $risk === 'high' ? 'primary' : 'outline-secondary' ?>" href="<?= e(url('/ai/churn?risk=high')) ?>"><?= e(__('ai.risk.high')) ?></a>
      <a class="btn btn-<?= $risk === 'medium' ? 'primary' : 'outline-secondary' ?>" href="<?= e(url('/ai/churn?risk=medium')) ?>"><?= e(__('ai.risk.medium')) ?></a>
      <a class="btn btn-<?= $risk === 'low' ? 'primary' : 'outline-secondary' ?>" href="<?= e(url('/ai/churn?risk=low')) ?>"><?= e(__('ai.risk.low')) ?></a>
    </div>
  </div>
  <div class="card-body p-0">
    <?php if ($rows): ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th><?= e(__('ai.customer')) ?></th>
              <th><?= e(__('ai.status')) ?></th>
              <th><?= e(__('ai.score')) ?></th>
              <th><?= e(__('ai.risk')) ?></th>
              <th class="text-end"><?= e(__('ai.outstanding_amt')) ?></th>
              <th class="text-end"><?= e(__('ai.overdue_days')) ?></th>
              <th><?= e(__('ai.last_payment')) ?></th>
              <th><?= e(__('ai.reasons')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td>
                  <a class="fw-medium" href="<?= e(url('/customers/' . (int) $r['id'])) ?>"><?= e($r['full_name']) ?></a>
                  <div class="small text-muted"><?= e($r['customer_code']) ?> · <?= e($r['phone']) ?></div>
                </td>
                <td><?= status_badge((string) $r['status']) ?></td>
                <td><?= e(num($r['score'])) ?></td>
                <td><span class="badge text-bg-<?= $r['risk'] === 'high' ? 'danger' : ($r['risk'] === 'medium' ? 'warning' : 'secondary') ?>"><?= e(__('ai.risk.' . $r['risk'])) ?></span></td>
                <td class="text-end"><?= e(money($r['outstanding'])) ?></td>
                <td class="text-end"><?= e($r['days_overdue'] > 0 ? num($r['days_overdue']) : '—') ?></td>
                <td><?= e($r['last_payment'] ? fmt_date($r['last_payment']) : '—') ?></td>
                <td>
                  <?php foreach ($r['reasons'] as $reason): ?>
                    <span class="badge text-bg-light text-dark border fw-normal me-1 mb-1"><?= e($reason) ?></span>
                  <?php endforeach; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="p-5 text-center text-muted">
        <i class="bi bi-emoji-smile fs-2"></i>
        <p class="small mb-0 mt-2"><?= e(__('ai.no_risks')) ?></p>
      </div>
    <?php endif; ?>
  </div>
</div>
