<?php
declare(strict_types=1);
// cPanel cron, once a day (e.g. 00:30):  /usr/local/bin/php /home/USER/bol/bin/billing.php
// Options: --date=YYYY-MM-DD (default today)  --mode=calendar|fixed_monthly|anniversary  --dry-run
require __DIR__ . '/../app/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit('CLI only'); }
$opt = []; foreach (array_slice($argv, 1) as $a) { if (preg_match('/^--([a-z\-]+)(?:=(.*))?$/', $a, $m)) { $opt[$m[1]] = $m[2] ?? true; } }
$asOf = $opt['date'] ?? date('Y-m-d');
$mode = $opt['mode'] ?? null;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $asOf)) { fwrite(STDERR, "Bad --date\n"); exit(2); }
if (isset($opt['dry-run'])) {
    $plan = App\Services\BillingEngine::plan($asOf, $mode);
    printf("Would create %d invoices totalling %s\n", count($plan), App\Support\Money::sum(array_column($plan, 'amount') ?: ['0.00']));
    exit(0);
}
try {
    $r = App\Services\BillingEngine::run($asOf, $mode, null);
    printf("Billing %s: created=%d skipped=%d failed=%d total=%s suspended=%d\n", $asOf, $r['created'], $r['skipped'], $r['failed'], $r['total'], $r['suspended']);
    foreach ($r['errors'] as $e) { fwrite(STDERR, "ERROR $e\n"); }
    exit($r['failed'] ? 1 : 0);
} catch (Throwable $e) {
    App\Services\Logger::error('Cron billing failed: ' . $e->getMessage());
    fwrite(STDERR, 'Billing failed: ' . $e->getMessage() . "\n");
    exit(1);
}
