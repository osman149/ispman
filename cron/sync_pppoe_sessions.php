#!/usr/bin/php
<?php
/**
 * Sync active PPPoE/Hotspot sessions from all routers via direct API-SSL.
 * Run every 2 minutes via cron.
 *
 * Example crontab:
 *   */2 * * * * /usr/local/bin/php /home/USER/bol/cron/sync_pppoe_sessions.php
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__ . '/..');
require BASE_PATH . '/app/bootstrap.php';

use App\Network\SessionManager;

try {
    $result = SessionManager::syncAllRouters();
    \App\Core\Logger::info('cron.sync_pppoe_sessions', $result);
    echo "Synced {$result['synced']} sessions across {$result['routers']} routers\n";
    if ($result['errors'] !== []) {
        foreach ($result['errors'] as $e) {
            echo "ERROR: {$e}\n";
        }
    }
} catch (\Throwable $e) {
    \App\Core\Logger::error('cron.sync_pppoe_sessions.error', ['error' => $e->getMessage()]);
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
