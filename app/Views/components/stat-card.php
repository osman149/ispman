<?php
/**
 * KPI / Stat card component.
 *
 * $value: large number string or HTML
 * $label: translated label string
 * $trend: optional ['label' => '+12%', 'direction' => 'up'|'down'|'neutral', 'color' => 'success|danger|muted']
 * $href: optional link to wrap the card
 * $icon: bootstrap icon class
 * $color: navy|blue|teal|amber|rose|slate
 */
$value = $value ?? '—';
$label = $label ?? '';
$trend = $trend ?? null;
$href = $href ?? null;
$icon = $icon ?? 'bi-speedometer2';
$color = $color ?? 'blue';
$badge = $badge ?? null;
$trendClass = 'trend-' . ($trend['direction'] ?? 'neutral');
$trendIcon = match($trend['direction'] ?? 'neutral') {
  'up' => 'bi-arrow-up-right',
  'down' => 'bi-arrow-down-right',
  default => 'bi-dash',
};
$trendColor = match($trend['color'] ?? 'muted') {
  'success' => 'text-success',
  'danger' => 'text-danger',
  default => 'text-muted',
};
?>
<div class="col-6 col-xl-<?= $col ?? 2 ?>">
  <div class="kpi kpi-<?= e($color) ?> position-relative">
    <?php if ($badge): ?>
      <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-<?= e($badge['color'] ?? 'primary') ?> small"><?= e($badge['label']) ?></span>
    <?php endif; ?>
    <?php if ($href): ?><a href="<?= e(url($href)) ?>" class="stretched-link text-decoration-none"><?php endif; ?>
      <div class="d-flex align-items-between justify-content-between mb-1">
        <div class="d-flex align-items-center gap-2">
          <i class="bi <?= e($icon) ?> kpi-icon text-<?= e($color) ?>"></i>
          <div class="v"><?= e($value) ?></div>
        </div>
      </div>
      <div class="l"><?= e($label) ?></div>
      <?php if ($trend): ?>
        <div class="mt-1 small d-flex align-items-center gap-1">
          <i class="bi <?= e($trendIcon) ?> <?= e($trendColor) ?>"></i>
          <span class="<?= e($trendColor) ?>"><?= e($trend['label']) ?></span>
        </div>
      <?php endif; ?>
    <?php if ($href): ?></a><?php endif; ?>
  </div>
</div>
