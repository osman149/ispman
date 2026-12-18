<?php
/**
 * Breadcrumb navigation component.
 *
 * Expects $breadcrumbs as an array of ['label' => string, 'url' => string|null].
 * The last item (url === null) is the active page.
 */
$breadcrumbs = $breadcrumbs ?? [];
$hasCrumbs = !empty($breadcrumbs);
?>
<?php if ($hasCrumbs): ?>
<nav aria-label="Breadcrumb" class="mt-2 mt-sm-0">
  <ol class="breadcrumb small mb-0 py-1 bg-transparent px-0">
    <?php $last = array_key_last($breadcrumbs); foreach ($breadcrumbs as $i => $crumb): $active = ($i === $last); ?>
      <?php if ($active): ?>
        <li class="breadcrumb-item active" aria-current="page"><?= e($crumb['label']) ?></li>
      <?php else: ?>
        <li class="breadcrumb-item"><a class="text-decoration-none text-muted hover-link" href="<?= e(url($crumb['url'])) ?>"><?= e($crumb['label']) ?></a></li>
      <?php endif; ?>
    <?php endforeach; ?>
  </ol>
</nav>
<?php endif; ?>
