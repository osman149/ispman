<?php
declare(strict_types=1);
/**
 * CLI preflight check. Usage:
 *   php bin/system_check.php                  environment requirements only
 *   php bin/system_check.php --runtime        include database/health checks
 *   php bin/system_check.php --runtime --strict  fail on runtime warnings too
 */
require __DIR__ . '/../app/bootstrap.php';

use App\Services\ConfigValidator;

if (PHP_SAPI !== 'cli') { exit("CLI only\n"); }

$strict = in_array('--strict', $argv, true);
$blockingFailures = 0;
$runtimeFailures = 0;

function printCheck(array $row, string $prefix = ''): bool
{
    [$label, $ok, $detail, $blocking] = array_pad($row, 4, true);
    echo ($ok ? '[OK]   ' : ($blocking ? '[FAIL] ' : '[WARN] ')) . $prefix . $label;
    if ($detail !== '') { echo '  --  ' . $detail; }
    echo PHP_EOL;
    return (bool) $ok;
}

echo "== Requirements ==\n";
foreach (ConfigValidator::requirements() as $row) {
    $blocking = (bool) ($row[3] ?? true);
    if (!printCheck($row) && $blocking) { $blockingFailures++; }
}

if (in_array('--runtime', $argv, true)) {
    echo "\n== Runtime health ==\n";
    foreach (ConfigValidator::runtime() as $row) {
        if (!printCheck($row) && $strict) { $runtimeFailures++; }
    }
}

echo "\nResult: " . ($blockingFailures ? "$blockingFailures blocking failure(s)" : 'requirements passed');
if (in_array('--runtime', $argv, true)) { echo "; $runtimeFailures runtime failure(s)"; }
echo "\n";
exit(($blockingFailures + ($strict ? $runtimeFailures : 0)) ? 1 : 0);
