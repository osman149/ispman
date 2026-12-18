<?php
declare(strict_types=1);
/**
 * Static production smoke checks. No database or web server required.
 * Usage: php tests/static_check.php
 *
 * Catches broken route imports, missing controller actions, missing views,
 * CSRF regressions, unknown permission keys, migration gaps and mojibake.
 */
require __DIR__ . '/../app/bootstrap.php';

use App\Services\Seeder;

$pass = 0;
$fail = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . ($ok || $detail === '' ? '' : "   <- $detail") . PHP_EOL;
}

function sourceFiles(): array
{
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) { continue; }
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen(BASE_PATH) + 1));
        if (!preg_match('#^(app|agent|bin|config|database|lang|public|tests)/#', $rel)) { continue; }
        if (!preg_match('/\.(php|sql)$/i', $rel)) { continue; }
        if ($rel === 'tests/static_check.php') { continue; }
        $out[$rel] = (string) file_get_contents($f->getPathname());
    }
    return $out;
}

$files = sourceFiles();
$routeSrc = $files['app/routes.php'] ?? '';

echo "== Routes ==\n";
$imports = [];
if (preg_match_all('/use\s+App\\\\Controllers\\\\\{([^}]+)\};/s', $routeSrc, $u)) {
    foreach ($u[1] as $block) {
        foreach (explode(',', $block) as $part) {
            $part = trim($part);
            if ($part === '') { continue; }
            $bits = preg_split('/\s+as\s+/i', $part) ?: [$part];
            $imports[trim(end($bits))] = 'App\\Controllers\\' . trim($bits[0]);
        }
    }
}
if (preg_match_all('/use\s+(App\\\\Controllers\\\\[A-Za-z0-9_\\\\]+)(?:\s+as\s+([A-Za-z0-9_]+))?;/', $routeSrc, $u)) {
    foreach ($u[1] as $i => $fqcn) { $imports[$u[2][$i] ?: basename(str_replace('\\', '/', $fqcn))] = $fqcn; }
}

$routePattern = '/\$router->(get|post)\(\s*\'([^\']+)\'\s*,\s*\[\s*([A-Za-z0-9_\\\\]+)::class\s*,\s*\'([^\']+)\'\s*\]\s*,\s*\[([^\]]*)\]\s*(?:,\s*(true|false)\s*)?\);/';
preg_match_all($routePattern, $routeSrc, $matches, PREG_SET_ORDER);
check('routes parsed', count($matches) > 100, count($matches) . ' routes');

$seen = [];
$duplicates = [];
$handlerIssues = [];
$permissions = [];
$noCsrf = [];
foreach ($matches as $m) {
    $method = strtoupper($m[1]);
    $path = $m[2];
    $class = $m[3];
    $action = $m[4];
    $label = $method . ' ' . $path;

    if (isset($seen[$label])) { $duplicates[] = $label; }
    $seen[$label] = true;

    preg_match_all("/'([^']+)'/", $m[5], $mw);
    foreach ($mw[1] as $middleware) {
        if (str_starts_with($middleware, 'perm:')) { $permissions[] = substr($middleware, 5); }
    }
    if ($method === 'POST' && ($m[6] ?? '') === 'false') { $noCsrf[] = $path; }

    $fqcn = str_starts_with($class, '\\') ? ltrim($class, '\\') : ($imports[$class] ?? $class);
    if (!class_exists($fqcn)) { $handlerIssues[] = "$label: $fqcn (missing use statement?)"; continue; }
    $ref = new ReflectionClass($fqcn);
    if (!$ref->hasMethod($action) || !$ref->getMethod($action)->isPublic()) { $handlerIssues[] = "$label: $fqcn::$action"; }
}

check('no duplicate routes', !$duplicates, implode(', ', array_slice($duplicates, 0, 8)));
check('all route handlers resolve', !$handlerIssues, implode('; ', array_slice($handlerIssues, 0, 10)));

$known = [];
foreach (Seeder::PERMISSIONS as $slugs) { foreach ($slugs as $slug) { $known[$slug] = true; } }
$unknown = array_values(array_unique(array_diff($permissions, array_keys($known))));
sort($unknown);
check('all route permissions exist in Seeder', !$unknown, implode(', ', $unknown));

sort($noCsrf);
$expectedNoCsrf = ['/api/agent/health', '/api/agent/jobs/{id}/result', '/api/agent/poll'];
sort($expectedNoCsrf);
check('CSRF disabled only on agent API', $noCsrf === $expectedNoCsrf, implode(', ', $noCsrf));

echo "\n== Views ==\n";
$missingViews = [];
foreach ($files as $rel => $src) {
    if (!str_starts_with($rel, 'app/Controllers/') && !str_starts_with($rel, 'app/Services/')) { continue; }
    preg_match_all("/(?:->view|PdfService::render)\(\s*'([^']+)'/", $src, $m);
    foreach ($m[1] as $view) {
        if (!is_file(BASE_PATH . '/app/Views/' . $view . '.php')) { $missingViews[] = "$view (referenced in $rel)"; }
    }
}
$missingViews = array_values(array_unique($missingViews));
sort($missingViews);
check('all referenced views exist', !$missingViews, implode(', ', array_slice($missingViews, 0, 10)));

$superglobalUse = [];
foreach ($files as $rel => $src) {
    if (str_starts_with($rel, 'app/Controllers/') && preg_match('/\$_(POST|GET|REQUEST)\s*\[/', $src)) { $superglobalUse[] = $rel; }
}
sort($superglobalUse);
check('controllers use Request abstraction', !$superglobalUse, implode(', ', $superglobalUse));

echo "\n== Migrations ==\n";
$migrationNumbers = [];
foreach (glob(BASE_PATH . '/database/migrations/*.sql') ?: [] as $file) {
    if (preg_match('/^(\d{3})_/', basename($file), $m)) { $migrationNumbers[] = (int) $m[1]; }
}
sort($migrationNumbers);
check('migration numbers contiguous', $migrationNumbers === range(1, count($migrationNumbers)), implode(', ', $migrationNumbers));
check('no duplicate migration numbers', count($migrationNumbers) === count(array_unique($migrationNumbers)));

echo "\n== Encoding ==\n";
$mojibake = [];
$bomFiles = [];
foreach ($files as $rel => $src) {
    if (preg_match('/à¦|à§/', $src)) { $mojibake[] = $rel; }
    if (preg_match('/^\xEF\xBB\xBF|^\xFF\xFE|^\xFE\xFF/', $src)) { $bomFiles[] = $rel; }
}
sort($mojibake);
sort($bomFiles);
check('no mojibake in first-party PHP/SQL', !$mojibake, implode(', ', $mojibake));
check('no BOM/UTF-16 in first-party PHP/SQL', !$bomFiles, implode(', ', $bomFiles));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
