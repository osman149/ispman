<?php
/** @var array $result */
$p = $result['page']; $pages = $result['pages'];
if ($pages <= 1 && $result['total'] === 0) return;
$qs = $_GET; unset($qs['page']);
$path = (new \App\Core\Request())->path();
$link = fn(int $n) => url($path) . '?' . http_build_query($qs + ['page' => $n]);
$from = max(1, $p - 2); $to = min($pages, $p + 2);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-top">
  <span class="pager-info"><?= e(__('common.showing', ['n' => num(count($result['rows'])), 'total' => num($result['total'])])) ?></span>
  <?php if ($pages > 1): ?>
  <nav aria-label="Pagination"><ul class="pagination pagination-sm mb-0">
    <li class="page-item<?= $p <= 1 ? ' disabled' : '' ?>"><a class="page-link" data-page="<?= $p - 1 ?>" href="<?= e($link(max(1, $p - 1))) ?>">&laquo;</a></li>
    <?php if ($from > 1): ?><li class="page-item"><a class="page-link" data-page="1" href="<?= e($link(1)) ?>"><?= e(num(1)) ?></a></li><?php if ($from > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; endif; ?>
    <?php for ($i = $from; $i <= $to; $i++): ?><li class="page-item<?= $i === $p ? ' active' : '' ?>"><a class="page-link" data-page="<?= $i ?>" href="<?= e($link($i)) ?>"><?= e(num($i)) ?></a></li><?php endfor; ?>
    <?php if ($to < $pages): ?><?php if ($to < $pages - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?><li class="page-item"><a class="page-link" data-page="<?= $pages ?>" href="<?= e($link($pages)) ?>"><?= e(num($pages)) ?></a></li><?php endif; ?>
    <li class="page-item<?= $p >= $pages ? ' disabled' : '' ?>"><a class="page-link" data-page="<?= $p + 1 ?>" href="<?= e($link(min($pages, $p + 1))) ?>">&raquo;</a></li>
  </ul></nav>
  <?php endif; ?>
</div>
