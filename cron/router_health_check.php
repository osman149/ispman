#!/usr/bin/php
<?php
/**
 * Check health of all direct-API-enabled routers via API-SSL.
 * Run every 2 minutes via cron.
 *
 * Example crontab:
 *   */2 * * * * /usr/local/bin/php /home/USER/bol/cron/router_health_check.php
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__ . '/..');
require BASE_PATH . '/app/bootstrap.php';

use App\Network\RouterManager;

try {
    $routers = RouterManager::getOperationalRouters();
    $checked = 0;
    $online = 0;
    foreach ($routers as $router) {
        $result = RouterManager::checkHealth((int) $router['id']);
        $checked++;
        if ($result['ok']) { $online++; }
    }
    \App\Core\Logger::info('cron.router_health_check', ['checked' => $checked, 'online' => $online]);
    echo "Checked {$checked} routers, {$online} online\n";
} catch (\Throwable $e) {
    \App\Core\Logger::error('cron.router_health_check.error', ['error' => $e->getMessage()]);
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
