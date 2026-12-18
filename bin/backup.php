<?php
declare(strict_types=1);
// cPanel cron (daily):  /usr/local/bin/php /home/USER/bol/bin/backup.php
require __DIR__ . '/../app/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit('CLI only'); }
try {
    $b = App\Services\BackupService::create('cron');
    echo "Backup created: {$b['file_name']} ({$b['size_bytes']} bytes)\n";
} catch (Throwable $e) {
    App\Services\Logger::error('Cron backup failed: ' . $e->getMessage());
    fwrite(STDERR, 'Backup failed: ' . $e->getMessage() . "\n");
    exit(1);
}
