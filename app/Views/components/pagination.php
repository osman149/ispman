<?php
/**
 * Pagination component.
 *
 * $paginator: ['total' => int, 'perPage' => int, 'page' => int, 'links' => array of ['url','label','active']]
 * $query: extra query string to preserve filters
 */
$paginator = $paginator ?? [];
$query = $query ?? '';
$totalPages = max(1, (int) ceil(($paginator['total'] ?? 0) / max(1, ($paginator['perPage'] ?? 1))));
$page = max(1, min((int) ($paginator['page'] ?? 1), $totalPages));
$links = $paginator['links'] ?? [];
$q = $query ? ('?' . $query) : '';
?>
<?php if ($totalPages > 1): ?>
<nav aria-label="Pagination" class="mt-3">
  <ul class="pagination justify-content-center small mb-0">
    <?php $start = max(1, $page - 2); $end = min($totalPages, $page + 2); ?>
    <?php if ($page > 1): ?>
      <li class="page-item"><a class="page-link text-muted hover-link" href="<?= e(url(($paginator['prev_url'] ?? '#') . $q)) ?>"><i class="bi bi-chevron-left"></i></a></li>
    <?php endif; ?>
    <?php if ($start > 1): ?><li class="page-item disabled"><span class="page-link text-muted">...</span></li><?php endif; ?>
    <?php for ($p = $start; $p <= $end; $p++): $active = ($p === $page); ?>
      <li class="page-item <?= $active ? 'active' : '' ?>">
        <?php if ($active): ?><span class="page-link"><?= e($p) ?></span>
        <?php else: ?><a class="page-link text-muted hover-link" href="<?= e(url(($links[$p - 1]['url'] ?? '#') . $q)) ?>"><?= e($p) ?></a><?php endif; ?>
      </li>
    <?php endfor; ?>
    <?php if ($end < $totalPages): ?><li class="page-item disabled"><span class="page-link text-muted">...</span></li><?php endif; ?>
    <?php if ($page < $totalPages): ?>
      <li class="page-item"><a class="page-link text-muted hover-link" href="<?= e(url(($paginator['next_url'] ?? '#') . $q)) ?>"><i class="bi bi-chevron-right"></i></a></li>
    <?php endif; ?>
  </ul>
  <p class="pager-info text-center small mt-1"><?= e(__('common.showing', [':n' => ($paginator['from'] ?? 0), ':total' => ($paginator['total'] ?? 0)])) ?></p>
</nav>
<?php endif; ?>
