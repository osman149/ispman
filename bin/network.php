<?php
declare(strict_types=1);
// cPanel cron, every minute:  * * * * * /usr/local/bin/php /home/USER/bol/bin/network.php
// Reclaims timed-out job leases, queues pending syncs (only where automatic operations are allowed), marks silent
// routers offline and purges old health/session/job rows.
require __DIR__ . '/../app/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit('CLI only'); }
use App\Services\{Logger, NetworkJobService, NetworkSyncService, RouterHealthService};
try {
    $reclaimed = NetworkJobService::reclaimExpired();
    $rec = NetworkSyncService::reconcile(false);
    $stale = RouterHealthService::markStale();
    $purged = (int) date('i') % 30 === 0 ? RouterHealthService::purge() : [];
    if ($reclaimed || $rec['queued'] || $stale || array_sum($purged)) { printf("reclaimed=%d queued=%d stale=%d purged=%s\n", $reclaimed, $rec['queued'], $stale, json_encode($purged)); }
} catch (Throwable $e) { Logger::error('network cron failed: ' . $e->getMessage()); fwrite(STDERR, $e->getMessage() . "\n"); exit(1); }
