<?php
declare(strict_types=1);
// Usage: php bin/restore.php storage/backups/bol-YYYYMMDD-HHMMSS-xxxxxxxx.sql.gz --yes
// DESTRUCTIVE: replaces every table in the configured database with the backup contents.
require __DIR__ . '/../app/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit('CLI only'); }
$file = $argv[1] ?? null;
if (!$file || !is_file($file) || !in_array('--yes', $argv, true)) { exit("Usage: php bin/restore.php <backup.sql.gz> --yes\n"); }
$pdo = App\Core\Database::pdo();
$gz = gzopen($file, 'rb'); $stmt = ''; $n = 0;
while (($line = gzgets($gz)) !== false) {
    if ($stmt === '' && (str_starts_with($line, '--') || trim($line) === '')) { continue; }
    $stmt .= $line;
    if (str_ends_with(rtrim($line), ';')) { $pdo->exec($stmt); $stmt = ''; $n++; }
}
gzclose($gz);
// Triggers are not part of the dump: re-apply the optional append-only hardening.
$t = 0;
foreach (glob(BASE_PATH . '/database/migrations/*_optional_*triggers.sql') ?: [] as $trg) {
    foreach (array_filter(array_map('trim', preg_split('/^-- @split\s*$/m', (string) file_get_contents($trg)))) as $sql) {
        try { $pdo->exec($sql); $t++; } catch (PDOException $e) { /* already present or not permitted */ }
    }
}
echo "Restored $n statements and $t triggers.\n";
