<?php
$stats = $topology['stats'] ?? [];
$routers = $topology['routers'] ?? [];
$olts = $topology['olts'] ?? [];
$nodes = $topology['nodes'] ?? [];
$edges = $topology['edges'] ?? [];
$nodeById = [];
foreach ($nodes as $n) { $nodeById[$n['id']] = $n; }
$byKind = function(string $kind) use ($nodes): array { return array_values(array_filter($nodes, fn($n) => ($n['kind'] ?? '') === $kind)); };
$routerNodes = $byKind('router');
$oltNodes = $byKind('olt');
$areaNodes = $byKind('area');
$edgesFrom = [];
foreach ($edges as $e) { $edgesFrom[$e['from']][] = $e; }
$statusBadge = function(string $s): string { return ['online'=>'success','degraded'=>'warning','offline'=>'danger','unknown'=>'secondary'][$s] ?? 'secondary'; };
?>
<div class="page-head">
  <div><h1 class="mb-0"><?= e(__('net.topology')) ?></h1><div class="text-muted small"><?= e(__('net.topology_desc')) ?></div></div>
  <div class="d-flex gap-2"><a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/network')) ?>"><i class="bi bi-activity me-1"></i><?= e(__('nav.network')) ?></a></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><div class="text-muted small"><?= e(__('net.routers')) ?></div><div class="fs-4 fw-semibold"><?= e(num((int)($stats['routers'] ?? 0))) ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><div class="text-muted small"><?= e(__('net.olts')) ?></div><div class="fs-4 fw-semibold"><?= e(num((int)($stats['olts'] ?? 0))) ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><div class="text-muted small"><?= e(__('net.connections')) ?></div><div class="fs-4 fw-semibold"><?= e(num((int)($stats['connections'] ?? 0))) ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><div class="text-muted small"><?= e(__('net.active_connections')) ?></div><div class="fs-4 fw-semibold text-success"><?= e(num((int)($stats['active_connections'] ?? 0))) ?></div></div></div></div>
</div>

<div class="card mb-3">
  <div class="card-header"><strong><i class="bi bi-diagram-3 me-1"></i><?= e(__('net.topology_map')) ?></strong></div>
  <div class="card-body">
    <div class="topology-canvas p-3 rounded border bg-light-subtle">
      <div class="text-center mb-4">
        <div class="d-inline-block px-4 py-2 rounded-3 bg-primary text-white shadow-sm">
          <div class="fw-semibold"><i class="bi bi-building me-1"></i><?= e(SettingsService::get('company.name', 'BOL')) ?></div>
          <div class="small opacity-75"><?= e(__('net.topology_core')) ?></div>
        </div>
      </div>
      <div class="row g-3 justify-content-center">
        <?php foreach ($routerNodes as $r): $rid = $r['id']; $children = $edgesFrom[$rid] ?? []; ?>
          <div class="col-md-6 col-xl-4">
            <div class="border rounded-3 bg-white h-100 shadow-sm">
              <div class="p-3 border-bottom">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <div class="fw-semibold"><i class="bi bi-router me-1 text-primary"></i><?= e($r['label']) ?></div>
                    <div class="small text-muted"><?= e((string)($r['meta'] ?? '')) ?></div>
                  </div>
                  <span class="badge text-bg-<?= $statusBadge((string)($r['status'] ?? 'unknown')) ?>"><?= e((string)($r['status'] ?? 'unknown')) ?></span>
                </div>
                <div class="small mt-2"><?= e(__('net.connections')) ?>: <strong><?= e(num((int)($r['count'] ?? 0))) ?></strong> · <?= e(__('common.active')) ?>: <strong class="text-success"><?= e(num((int)($r['active_count'] ?? 0))) ?></strong></div>
              </div>
              <div class="p-3">
                <?php $hasChild = false; foreach ($children as $edge): $child = $nodeById[$edge['to']] ?? null; if (!$child) continue; $hasChild = true; ?>
                  <div class="d-flex align-items-center justify-content-between gap-2 py-1 border-bottom small">
                    <div>
                      <i class="bi <?= $child['kind'] === 'olt' ? 'bi-hdd-network text-warning' : 'bi-geo-alt text-success' ?> me-1"></i>
                      <span class="fw-medium"><?= e($child['label']) ?></span>
                      <?php if (!empty($child['meta'])): ?><span class="text-muted">· <?= e((string)$child['meta']) ?></span><?php endif; ?>
                    </div>
                    <span class="badge text-bg-light border"><?= e(num((int)($child['count'] ?? (int)($edge['label'] ?? 0)))) ?></span>
                  </div>
                <?php endforeach; ?>
                <?php if (!$hasChild): ?><div class="text-muted small"><?= e(__('net.topology_no_links')) ?></div><?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if (!$routerNodes): ?><div class="col-12"><div class="text-center text-muted py-4"><?= e(__('net.topology_empty')) ?></div></div><?php endif; ?>
      </div>

      <?php $unlinked = array_values(array_filter($oltNodes, function($o) use ($edges) { foreach ($edges as $e) { if ($e['to'] === $o['id'] && $e['kind'] === 'nas') return false; } return true; })); ?>
      <?php if ($unlinked): ?>
        <div class="mt-4">
          <div class="small text-muted mb-2"><?= e(__('net.topology_unlinked_olts')) ?></div>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($unlinked as $o): ?>
              <span class="badge text-bg-warning-subtle border text-dark"><i class="bi bi-hdd-network me-1"></i><?= e($o['label']) ?><?php if (!empty($o['meta'])): ?> · <?= e((string)$o['meta']) ?><?php endif; ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100"><div class="card-header"><strong><?= e(__('net.routers')) ?></strong></div>
      <div class="table-responsive"><table class="table table-sm mb-0 align-middle"><thead class="table-light"><tr><th><?= e(__('common.name')) ?></th><th><?= e(__('net.host')) ?></th><th><?= e(__('common.status')) ?></th><th class="text-end"><?= e(__('net.connections')) ?></th></tr></thead><tbody>
        <?php foreach ($routers as $r): ?><tr><td><?= e((string)$r['name']) ?></td><td class="small text-muted"><?= e((string)($r['lan_host'] ?? '')) ?></td><td><span class="badge text-bg-<?= $statusBadge((string)($r['status'] ?? 'unknown')) ?>"><?= e((string)($r['status'] ?? 'unknown')) ?></span></td><td class="text-end"><?= e(num((int)($r['connection_count'] ?? 0))) ?></td></tr><?php endforeach; ?>
        <?php if (!$routers): ?><tr><td colspan="4" class="text-center text-muted py-3"><?= e(__('common.no_records')) ?></td></tr><?php endif; ?>
      </tbody></table></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100"><div class="card-header"><strong><?= e(__('net.olts')) ?></strong></div>
      <div class="table-responsive"><table class="table table-sm mb-0 align-middle"><thead class="table-light"><tr><th><?= e(__('common.name')) ?></th><th><?= e(__('net.host')) ?></th><th><?= e(__('common.type')) ?></th><th class="text-end">ONU</th></tr></thead><tbody>
        <?php foreach ($olts as $o): ?><tr><td><?= e((string)$o['name']) ?></td><td class="small text-muted"><?= e((string)($o['host'] ?? '')) ?></td><td class="small"><?= e(trim((string)(($o['vendor'] ?? '') . ' ' . ($o['model'] ?? '')))) ?></td><td class="text-end"><?= e(num((int)($o['onu_count'] ?? 0))) ?></td></tr><?php endforeach; ?>
        <?php if (!$olts): ?><tr><td colspan="4" class="text-center text-muted py-3"><?= e(__('common.no_records')) ?></td></tr><?php endif; ?>
      </tbody></table></div>
    </div>
  </div>
</div>
