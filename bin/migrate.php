<?php
declare(strict_types=1);
// Usage: php bin/migrate.php [--seed]   Applies pending SQL migrations (and reference data with --seed).
require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;
use App\Services\{Migrator, Seeder};

if (PHP_SAPI !== 'cli') { exit('CLI only'); }
$pdo = Database::pdo();
$applied = (new Migrator($pdo, BASE_PATH . '/database/migrations'))->run();
echo $applied ? "Applied:\n  " . implode("\n  ", $applied) . "\n" : "Nothing to migrate.\n";
if (in_array('--seed', $argv, true)) {
    Seeder::run();
    echo "Reference data seeded.\n";
}
