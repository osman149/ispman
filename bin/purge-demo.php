<?php
declare(strict_types=1);
// Removes demo customers/routers/packages created by the installer's demo option.
require __DIR__ . '/../app/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit('CLI only'); }
try { $r = App\Services\DemoSeeder::purge(); echo "Removed {$r['customers']} demo customers and {$r['connections']} connections.\n"; }
catch (DomainException $e) { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); }
