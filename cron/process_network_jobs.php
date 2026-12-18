#!/usr/bin/php
<?php
/**
 * Process pending MikroTik direct API network jobs.
 * Run every minute via cron.
 *
 * Example crontab:
 *   * * * * * /usr/local/bin/php /home/USER/bol/cron/process_network_jobs.php
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__ . '/..');
require BASE_PATH . '/app/bootstrap.php';

use App\Network\NetworkJobManager;

try {
    $result = NetworkJobManager::processAll(200);
    \App\Core\Logger::info('cron.process_network_jobs', $result);
    echo "Processed {$result['processed']} network jobs\n";
} catch (\Throwable $e) {
    \App\Core\Logger::error('cron.process_network_jobs.error', ['error' => $e->getMessage()]);
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
