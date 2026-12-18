<?php
/**
 * Alert / flash message component.
 *
 * $type: success|info|warning|danger
 * $message: string
 * $dismissible: bool
 */
$type = $type ?? 'info';
$message = $message ?? '';
$dismissible = $dismissible ?? true;
?>
<?php if ($message): ?>
<div class="alert alert-<?= e($type) ?> alert-dismissible fade show mb-3" role="alert">
  <?= e($message) ?>
  <?php if ($dismissible): ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= e(__('common.close')) ?>"></button>
  <?php endif; ?>
</div>
<?php endif; ?>
