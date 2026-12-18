<?php
/**
 * Notification dropdown center widget (used in topbar).
 *
 * Expects $notifications (array of ['title','body','link','time','read']) and $unreadCount.
 */
$notifications = $notifications ?? [];
$unreadCount = $unreadCount ?? 0;
?>
<div class="dropdown">
  <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown" aria-label="<?= e(__('common.notifications')) ?>">
    <i class="bi bi-bell"></i>
    <?php if ($unreadCount): ?><span id="notifBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= e(num($unreadCount)) ?></span><?php endif; ?>
  </button>
  <div class="dropdown-menu dropdown-menu-end p-0" style="width:340px">
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
      <strong><?= e(__('common.notifications')) ?></strong>
      <button class="btn btn-link btn-sm p-0 text-muted" id="markRead"><?= e(__('common.mark_read')) ?></button>
    </div>
    <div id="notifList" class="list-group list-group-flush">
      <?php foreach ($notifications as $n): ?>
        <a class="dropdown-item py-2 text-wrap border-bottom <?= !$n['read'] ? 'fw-bold bg-light' : '' ?>" href="<?= e($n['link'] ? url($n['link']) : '#') ?>">
          <div class="fw-medium"><?= e($n['title']) ?></div>
          <div class="d-flex justify-content-between align-items-start small">
            <span class="text-muted"><?= e($n['body'] ?? '') ?></span>
            <span class="text-muted small mt-1 d-block"><?= e($n['time'] ?? '') ?></span>
          </div>
        </a>
      <?php endforeach; ?>
      <?php if (!$notifications): ?>
        <div class="p-3 text-muted text-center"><?= e(__('common.no_notifications')) ?></div>
      <?php endif; ?>
    </div>
  </div>
</div>
