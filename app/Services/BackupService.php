<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Config, Database};

/** Pure-PHP logical backup (no mysqldump needed - works on cPanel shared hosting). */
final class BackupService
{
    public static function dir(): string
    {
        $d = BASE_PATH . '/storage/backups';
        if (!is_dir($d)) { @mkdir($d, 0700, true); }
        if (!is_file("$d/.htaccess")) { @file_put_contents("$d/.htaccess", "Require all denied\nDeny from all\n"); }
        return $d;
    }

    public static function create(string $trigger, ?int $userId = null): array
    {
        @set_time_limit(300);
        $pdo = Database::pdo();
        $name = sprintf('bol-%s-%s.sql.gz', date('Ymd-His'), bin2hex(random_bytes(4)));
        $path = self::dir() . '/' . $name;
        $gz = gzopen($path, 'wb6');
        if (!$gz) { throw new \RuntimeException('Cannot write backup file'); }
        gzwrite($gz, "-- BOL ISP Manager backup " . date('c') . "\nSET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n");
        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($tables as $t) {
            $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(\PDO::FETCH_NUM)[1];
            gzwrite($gz, "DROP TABLE IF EXISTS `$t`;\n$create;\n\n");
            $st = $pdo->query("SELECT * FROM `$t`", \PDO::FETCH_NUM);
            $batch = [];
            while ($row = $st->fetch()) {
                $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                if (count($batch) >= 200) {
                    gzwrite($gz, "INSERT INTO `$t` VALUES " . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) { gzwrite($gz, "INSERT INTO `$t` VALUES " . implode(",\n", $batch) . ";\n"); }
            gzwrite($gz, "\n");
        }
        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n-- END OF BACKUP\n");
        gzclose($gz);
        $info = ['file_name' => $name, 'size_bytes' => filesize($path), 'sha256' => hash_file('sha256', $path), 'trigger_type' => $trigger, 'created_by' => $userId];
        Database::insert('backup_logs', $info);
        self::prune();
        AuditService::log('backup.create', 'backup', $name, null, ['size' => $info['size_bytes'], 'trigger' => $trigger], $userId);
        return $info;
    }

    public static function list(): array
    {
        return Database::all('SELECT * FROM backup_logs ORDER BY id DESC LIMIT 50');
    }

    public static function path(string $name): ?string
    {
        if (!preg_match('/^bol-\d{8}-\d{6}-[a-f0-9]{8}\.sql\.gz$/', $name)) { return null; }
        $p = self::dir() . '/' . $name;
        return is_file($p) ? $p : null;
    }

    private static function prune(): void
    {
        $keep = (int) Config::get('backup.keep', 14);
        $files = glob(self::dir() . '/bol-*.sql.gz') ?: [];
        rsort($files);
        foreach (array_slice($files, $keep) as $f) { @unlink($f); }
    }
}
