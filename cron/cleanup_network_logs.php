#!/usr/bin/php
<?php
/**
 * Cleanup old network logs and finished jobs.
 * Run daily via cron.
 *
 * Example crontab:
 *   0 3 * * * /usr/local/bin/php /home/USER/bol/cron/cleanup_network_logs.php
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__ . '/..');
require BASE_PATH . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Config;

try {
    $healthDays = (int) Config::env('network.retention_health_days', 14);
    $sessionDays = (int) Config::env('network.retention_session_days', 90);
    $jobsDays = (int) Config::env('network.retention_jobs_days', 30);

    $deletedHealth = (int) Database::execute(
        'DELETE FROM router_health_logs WHERE recorded_at < DATE_SUB(NOW(), INTERVAL ? DAY)',
        [$healthDays]
    );
    $deletedSessions = (int) Database::execute(
        'DELETE FROM session_history WHERE started_at < DATE_SUB(NOW(), INTERVAL ? DAY)',
        [$sessionDays]
    );
    $deletedJobs = (int) Database::execute(
        'DELETE FROM network_jobs WHERE status IN (\'succeeded\',\'failed\',\'cancelled\',\'dead\') AND finished_at < DATE_SUB(NOW(), INTERVAL ? DAY)',
        [$jobsDays]
    );
    $deletedSync = (int) Database::execute(
        'DELETE FROM network_sync_history WHERE executed_at < DATE_SUB(NOW(), INTERVAL ? DAY)',
        [$sessionDays]
    );

    \App\Core\Logger::info('cron.cleanup_network_logs', [
        'health_logs' => $deletedHealth,
        'session_history' => $deletedSessions,
        'jobs' => $deletedJobs,
        'sync_history' => $deletedSync,
    ]);
    echo "Cleaned: health={$deletedHealth} sessions={$deletedSessions} jobs={$deletedJobs} sync={$deletedSync}\n";
} catch (\Throwable $e) {
    \App\Core\Logger::error('cron.cleanup_network_logs.error', ['error' => $e->getMessage()]);
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
