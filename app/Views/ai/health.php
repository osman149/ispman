<div class="page-head">
  <h1><?= e(__('ai.health_scores')) ?></h1>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('/ai')) ?>"><i class="bi bi-grid me-1"></i><?= e(__('ai.title')) ?></a>
    <a class="btn btn-outline-primary" href="<?= e(url('/ai/predictive')) ?>"><i class="bi bi-graph-up me-1"></i><?= e(__('ai.predictive_maintenance')) ?></a>
    <button class="btn btn-secondary" onclick="location.reload()"><i class="bi bi-arrow-clockwise me-1"></i><?= e(__('ai.refresh')) ?></button>
  </div>
</div>
<p class="text-muted"><?= e(__('ai.health_desc')) ?></p>

<div class="row g-3 mb-4">
  <div class="col-12 col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-server me-1"></i><?= e(__('ai.router_health')) ?></span>
        <small class="text-muted"><?= e($analysis['router_health'][0]['last_checked'] ?? '') ?></small>
      </div>
      <div class="card-body p-0">
        <?php if ($analysis['router_health']): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th><?= e(__('ai.router_name')) ?></th>
                  <th class="text-center"><?= e(__('ai.health_score')) ?></th>
                  <th><?= e(__('ai.label')) ?></th>
                  <th class="text-end"><?= e(__('ai.uptime')) ?></th>
                  <th class="text-end"><?= e(__('ai.cpu')) ?></th>
                  <th class="text-end"><?= e(__('ai.memory')) ?></th>
                  <th class="text-end"><?= e(__('ai.temperature')) ?></th>
                  <th class="text-end"><?= e(__('ai.jobs')) ?></th>
                  <th class="text-end"><?= e(__('ai.traffic')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($analysis['router_health'] as $r): ?>
                  <tr class="<?= $r['health_score'] < 60 ? 'table-danger' : ($r['health_score'] < 75 ? 'table-warning' : '') ?>">
                    <td><?= e($r['router_name']) ?></td>
                    <td class="text-center">
                      <div class="d-inline-flex align-items-center">
                        <span class="badge text-bg-<?= $r['health_score'] >= 90 ? 'success' : ($r['health_score'] >= 75 ? 'info' : ($r['health_score'] >= 60 ? 'warning' : 'danger')) ?> fs-6"><?= e($r['health_score']) ?></span>
                        <div class="progress ms-2" style="width: 80px; height: 8px;">
                          <div class="progress-bar bg-<?= $r['health_score'] >= 90 ? 'success' : ($r['health_score'] >= 75 ? 'info' : ($r['health_score'] >= 60 ? 'warning' : 'danger')) ?>" role="progressbar" style="width: <?= $r['health_score'] ?>%"></div>
                        </div>
                      </div>
                    </td>
                    <td><?= e(__('ai.health.' . strtolower($r['health_label']))) ?></td>
                    <td class="text-end"><?= e($r['factors']['uptime']) ?></td>
                    <td class="text-end"><?= e($r['factors']['cpu']) ?></td>
                    <td class="text-end"><?= e($r['factors']['memory']) ?></td>
                    <td class="text-end"><?= e($r['factors']['temperature']) ?></td>
                    <td class="text-end"><?= e($r['factors']['jobs']) ?></td>
                    <td class="text-end"><?= e($r['factors']['traffic']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="p-4 text-center text-muted"><?= e(__('ai.no_data')) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-12 col-md-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-briefcase me-1"></i><?= e(__('ai.business_health')) ?></span>
        <small class="text-muted"><?= e($analysis['business_health']['calculated_at']) ?></small>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-md-5">
            <div class="text-center p-3 border rounded">
              <div class="display-4 text-<?= $analysis['business_health']['score'] >= 75 ? 'success' : ($analysis['business_health']['score'] >= 50 ? 'warning' : 'danger') ?>">
                <?= e($analysis['business_health']['score']) ?>
              </div>
              <div class="fw-medium"><?= e(__('ai.health.' . strtolower($analysis['business_health']['label']))) ?></div>
            </div>
          </div>
          <div class="col-12 col-md-7">
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead>
                  <tr>
                    <th><?= e(__('ai.factor')) ?></th>
                    <th class="text-center"><?= e(__('ai.score')) ?></th>
                    <th><?= e(__('ai.detail')) ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($analysis['business_health']['factors'] as $k => $f): ?>
                    <tr>
                      <td><?= e(__('ai.' . $k)) ?></td>
                      <td class="text-center">
                        <span class="badge text-bg-<?= $f['score'] >= 75 ? 'success' : ($f['score'] >= 50 ? 'warning' : 'danger') ?>"><?= e($f['score']) ?></span>
                      </td>
                      <td><?= e($f['detail']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-xl-6">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-speedometer2 me-1"></i><?= e(__('ai.bandwidth_exhaustion')) ?></div>
      <div class="card-body p-0">
        <?php if ($analysis['bandwidth_exhaustion']): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th><?= e(__('ai.router_name')) ?></th>
                  <th class="text-end"><?= e(__('ai.current_avg_mbps')) ?></th>
                  <th class="text-end"><?= e(__('ai.limit_mbps')) ?></th>
                  <th class="text-end"><?= e(__('ai.utilization_pct')) ?></th>
                  <th class="text-end"><?= e(__('ai.days_to_exhaust')) ?></th>
                  <th><?= e(__('ai.trend')) ?></th>
                  <th><?= e(__('ai.severity')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($analysis['bandwidth_exhaustion'] as $b): ?>
                  <tr>
                    <td><?= e($b['router_name']) ?></td>
                    <td class="text-end"><?= e($b['current_avg_mbps']) ?></td>
                    <td class="text-end"><?= e($b['limit_mbps']) ?></td>
                    <td class="text-end">
                      <div class="progress" style="height: 8px; width: 100px;">
                        <div class="progress-bar bg-<?= $b['utilization_pct'] >= 90 ? 'danger' : ($b['utilization_pct'] >= 75 ? 'warning' : 'success') ?>" role="progressbar" style="width: <?= min(100, $b['utilization_pct']) ?>%"></div>
                      </div>
                      <small><?= e($b['utilization_pct']) ?>%</small>
                    </td>
                    <td class="text-end"><?= $b['days_to_exhaust'] !== null ? e($b['days_to_exhaust']) : '—' ?></td>
                    <td><span class="badge text-bg-<?= $b['trend'] === 'critical' ? 'danger' : ($b['trend'] === 'rising' ? 'warning' : 'success') ?>"><?= e(__('ai.trend.' . $b['trend'])) ?></span></td>
                    <td><span class="badge text-bg-<?= $b['severity'] === 'critical' ? 'danger' : ($b['severity'] === 'high' ? 'warning' : ($b['severity'] === 'medium' ? 'info' : 'success')) ?>"><?= e(__('ai.severity.' . $b['severity'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="p-4 text-center text-muted"><?= e(__('ai.no_data')) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-6">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-arrow-repeat me-1"></i><?= e(__('ai.recurring_problems')) ?></div>
      <div class="card-body p-0">
        <?php if ($analysis['recurring_problems']): ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th><?= e(__('ai.type')) ?></th>
                  <th><?= e(__('ai.router_name')) ?></th>
                  <th class="text-end"><?= e(__('ai.count')) ?></th>
                  <th><?= e(__('ai.window')) ?></th>
                  <th><?= e(__('ai.severity')) ?></th>
                  <th><?= e(__('ai.detail')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($analysis['recurring_problems'] as $p): ?>
                  <tr>
                    <td><span class="badge text-bg-info"><?= e($p['type']) ?></span></td>
                    <td><?= e($p['router_name']) ?></td>
                    <td class="text-end"><?= e($p['count']) ?></td>
                    <td><?= e($p['window']) ?></td>
                    <td><span class="badge text-bg-<?= $p['severity'] === 'high' ? 'danger' : 'warning' ?>"><?= e(__('ai.severity.' . $p['severity'])) ?></span></td>
                    <td><?= e($p['detail']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="p-4 text-center text-muted"><?= e(__('ai.no_recurring_problems')) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>