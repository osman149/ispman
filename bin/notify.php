<?php
declare(strict_types=1);
// Usage: php bin/notify.php [--limit=25]
// Processes queued SMS/email/WhatsApp notifications.
require __DIR__ . '/../app/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit("CLI only\n"); }

$limit = 25;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--limit=')) {
        $limit = (int) substr($arg, 8);
    }
}
try {
    $stats = \App\Services\IntegrationService::processQueue($limit);
    echo 'Notifications: processed=' . $stats['processed'] . ' sent=' . $stats['sent'] . ' failed=' . $stats['failed'] . ' skipped=' . $stats['skipped'] . "\n";
    exit(($stats['failed'] ?? 0) > 0 ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
