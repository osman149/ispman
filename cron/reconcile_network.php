#!/usr/bin/php
<?php
/**
 * Full network reconciliation (application vs router state).
 * Run daily via cron.
 *
 * Example crontab:
 *   0 2 * * * /usr/local/bin/php /home/USER/bol/cron/reconcile_network.php
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__ . '/..');
require BASE_PATH . '/app/bootstrap.php';

use App\Network\SessionManager;

try {
    $routers = \App\Network\RouterManager::getOperationalRouters();
    $reports = [];
    foreach ($routers as $router) {
        $reports[] = SessionManager::reconcileRouter($router);
    }
    \App\Core\Logger::info('cron.reconcile_network', ['routers' => count($reports)]);
    echo "Reconciled " . count($reports) . " routers\n";
    foreach ($reports as $r) {
        echo "  {$r['router']}: " . (count($r['missing_on_router']) + count($r['extra_on_router'])) . " differences\n";
    }
} catch (\Throwable $e) {
    \App\Core\Logger::error('cron.reconcile_network.error', ['error' => $e->getMessage()]);
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
