<?php
declare(strict_types=1);
namespace App\Services;

use PDO;

final class Migrator
{
    public function __construct(private PDO $pdo, private string $dir) {}

    /** @return string[] names of migrations applied in this run */
    public function run(): array
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS migrations (filename VARCHAR(190) PRIMARY KEY, checksum CHAR(64) NOT NULL, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $done = $this->pdo->query('SELECT filename FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $files = glob($this->dir . '/*.sql') ?: [];
        sort($files);
        $applied = [];
        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $done, true)) {
                continue;
            }
            $sql = (string) file_get_contents($file);
            $optional = str_contains($name, '_optional_');
            foreach ($this->split($sql) as $stmt) {
                try {
                    $this->pdo->exec($stmt);
                } catch (\PDOException $e) {
                    if (!$optional) {
                        throw new \RuntimeException("Migration $name failed: " . $e->getMessage() . ' -- near: ' . mb_substr($stmt, 0, 90), 0, $e);
                    }
                    Logger::warning("Optional migration statement skipped in $name", ['error' => $e->getMessage()]);
                }
            }
            $this->pdo->prepare('INSERT INTO migrations (filename, checksum) VALUES (?, ?)')->execute([$name, hash('sha256', $sql)]);
            $applied[] = $name;
        }
        return $applied;
    }

    public function status(): array
    {
        $done = [];
        try {
            $done = $this->pdo->query('SELECT filename FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        } catch (\PDOException) {
        }
        return array_map(fn($f) => ['file' => basename($f), 'applied' => in_array(basename($f), $done, true)], glob($this->dir . '/*.sql') ?: []);
    }

    private function split(string $sql): array
    {
        $parts = str_contains($sql, '-- @split') ? preg_split('/^-- @split\s*$/m', $sql) : preg_split('/;\s*\n/', $sql);
        return array_values(array_filter(array_map(fn($s) => trim(rtrim(trim($s), ';')), $parts), fn($s) => $s !== ''));
    }
}
