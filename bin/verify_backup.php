<?php
declare(strict_types=1);
/**
 * Non-destructive backup verification. Does not connect to the database.
 * Usage: php bin/verify_backup.php storage/backups/bol-YYYYMMDD-HHMMSS-xxxxxxxx.sql.gz
 */
require __DIR__ . '/../app/bootstrap.php';

if (PHP_SAPI !== 'cli') { exit("CLI only\n"); }
$file = $argv[1] ?? null;
if (!$file || !is_file($file)) { exit("Usage: php bin/verify_backup.php <backup.sql.gz>\n"); }

$pass = 0;
$fail = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . ($ok || $detail === '' ? '' : "   <- $detail") . PHP_EOL;
}

$gz = @gzopen($file, 'rb');
if (!$gz) { exit("Cannot open gzip stream: $file\n"); }

$header = false;
$footer = false;
$fkOff = false;
$readError = false;
$zlibWarnings = [];
$created = [];
$inserted = [];
$dropped = 0;
set_error_handler(static function (int $errno, string $errstr) use (&$zlibWarnings): bool {
    if (stripos($errstr, 'gz') !== false || stripos($errstr, 'crc') !== false || stripos($errstr, 'zlib') !== false) {
        $zlibWarnings[] = $errstr;
        return true;
    }
    return false;
});
while (!gzeof($gz)) {
    $line = gzgets($gz);
    if ($line === false) {
        if (!gzeof($gz)) { $readError = true; break; }
        continue;
    }
    if (str_contains($line, '-- BOL ISP Manager backup')) { $header = true; }
    if (str_contains($line, '-- END OF BACKUP')) { $footer = true; }
    if (str_contains($line, 'SET FOREIGN_KEY_CHECKS=0;')) { $fkOff = true; }
    if (preg_match('/^CREATE TABLE `([^`]+)`/', $line, $m)) { $created[$m[1]] = true; }
    if (preg_match('/^INSERT INTO `([^`]+)` VALUES/', $line, $m)) { $inserted[$m[1]] = true; }
    if (preg_match('/^DROP TABLE IF EXISTS `/', $line)) { $dropped++; }
}
restore_error_handler();
gzclose($gz);

echo "== Backup: " . basename($file) . " ==\n";
echo '   size=' . filesize($file) . ' bytes  sha256=' . hash_file('sha256', $file) . "\n";
check('gzip stream integrity', !$readError && !$zlibWarnings, implode('; ', array_slice($zlibWarnings, 0, 2)));
check('BOL backup header', $header);
check('BOL backup footer (not truncated)', $footer);
check('foreign key checks disabled in dump', $fkOff);
check('tables declared', count($created) >= 40, count($created) . ' CREATE TABLE statements');

$required = ['roles', 'permissions', 'users', 'customers', 'connections', 'invoices', 'payments', 'journal_entries', 'audit_logs', 'backup_logs'];
$missing = array_values(array_diff($required, array_keys($created)));
sort($missing);
check('core tables present', !$missing, implode(', ', $missing));
check('DROP TABLE guards present', $dropped >= count($created), "$dropped drops / " . count($created) . " tables");

$orphanInserts = array_values(array_diff(array_keys($inserted), array_keys($created)));
sort($orphanInserts);
check('all inserted tables are declared', !$orphanInserts, implode(', ', $orphanInserts));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
