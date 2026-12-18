#!/usr/bin/env php
<?php
declare(strict_types=1);
/**
 * BOL Network Agent - runs INSIDE your network, next to the MikroTik routers.
 *   php bol-agent.php [--config=agent.json] [--once] [--test] [--verbose]
 *   --once    process all queued jobs, push one health report and exit (cron / testing)
 *   --test    check server login and every router login, then exit
 * The agent only makes OUTBOUND HTTPS calls. Routers are never exposed to the internet and their passwords stay in agent.json.
 */
const AGENT_VERSION = '1.0.0';
if (PHP_SAPI !== 'cli') { exit('CLI only'); }
if (version_compare(PHP_VERSION, '8.0.0', '<')) { fwrite(STDERR, "PHP 8.0+ required\n"); exit(1); }
foreach (['openssl', 'json', 'mbstring'] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR, "PHP extension '$ext' is required\n"); exit(1); } }
foreach (['Logger', 'RouterOs', 'ServerApi', 'Collector', 'Executor'] as $c) { require_once __DIR__ . "/src/$c.php"; }

$opt = [];
foreach (array_slice($argv, 1) as $a) { if (preg_match('/^--([a-z\-]+)(?:=(.*))?$/', $a, $m)) { $opt[$m[1]] = $m[2] ?? true; } }
$cfgFile = (string) ($opt['config'] ?? __DIR__ . '/agent.json');
if (!is_file($cfgFile)) { fwrite(STDERR, "Config not found: $cfgFile (copy agent.example.json to agent.json)\n"); exit(1); }
$cfg = json_decode((string) file_get_contents($cfgFile), true);
if (!is_array($cfg) || empty($cfg['server_url']) || empty($cfg['token'])) { fwrite(STDERR, "agent.json needs server_url and token\n"); exit(1); }
if (DIRECTORY_SEPARATOR === '/' && (fileperms($cfgFile) & 0004)) { fwrite(STDERR, "WARNING: $cfgFile is world-readable and contains secrets. Run: chmod 600 $cfgFile\n"); }

$log = new Logger($cfg['log_file'] ?? null, !empty($opt['verbose']));
$api = new ServerApi((string) $cfg['server_url'], (string) $cfg['token'], AGENT_VERSION, ['allow_insecure_http' => !empty($cfg['allow_insecure_http']), 'ca_file' => $cfg['ca_file'] ?? null, 'timeout' => (int) ($cfg['http_timeout'] ?? 30)]);
$exec = new Executor((array) ($cfg['routers'] ?? []), $log);
$collector = new Collector();
$localIds = !empty($cfg['only_listed_routers']) ? array_map('intval', array_keys((array) ($cfg['routers'] ?? []))) : []; // [] = every router the server assigned to this agent
$pollInterval = max(2, (int) ($cfg['poll_interval'] ?? 5));
$healthInterval = max(15, (int) ($cfg['health_interval'] ?? 60));
$maxJobs = max(1, min(10, (int) ($cfg['max_jobs_per_poll'] ?? 5)));

$running = true;
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    foreach ([SIGINT, SIGTERM] as $sig) { pcntl_signal($sig, function () use (&$running, $log) { $log->info('Stopping after the current job...'); $running = false; }); }
}

function health_report(Executor $exec, Collector $collector, array $routers, Logger $log): array
{
    $report = [];
    foreach ($routers as $r) {
        if (empty($r['is_active'])) { continue; }
        $rid = (int) $r['id'];
        try {
            $info = $exec->routerInfo($rid); $info['supports_hotspot'] = !empty($r['supports_hotspot']);
            $report[] = $collector->collect($exec->router($rid), $info);
        } catch (Throwable $e) {
            $exec->drop($rid);
            $log->warn("Router {$r['name']} unreachable: " . $e->getMessage());
            $report[] = ['router_id' => $rid, 'reachable' => false];
        }
    }
    return $report;
}

if (!empty($opt['test'])) {
    try { $p = $api->ping(); echo "Server OK (agent '{$p['agent']}')\n"; } catch (Throwable $e) { fwrite(STDERR, 'Server: ' . $e->getMessage() . "\n"); exit(1); }
    $routers = $api->poll($localIds, 1)['routers'] ?? [];
    $exec->setServerRouters($routers);
    $bad = 0;
    foreach ($routers as $r) {
        try { $res = (new ReflectionMethod($exec, 'testConnection'))->invoke($exec, $exec->router((int) $r['id'])); echo "Router {$r['name']}: OK  RouterOS {$res['version']}  {$res['board']}\n"; }
        catch (Throwable $e) { $bad++; fwrite(STDERR, "Router {$r['name']}: FAILED - " . $e->getMessage() . "\n"); }
    }
    exit($bad ? 1 : 0);
}

$log->info('BOL Network Agent ' . AGENT_VERSION . ' started');
$lastHealth = 0; $backoff = 5; $routers = [];
while ($running) {
    try {
        $resp = $api->poll($localIds, $maxJobs);
        $backoff = 5;
        $routers = $resp['routers'] ?? [];
        $exec->setServerRouters($routers);
        foreach ($resp['jobs'] ?? [] as $job) {
            $log->info("Job #{$job['id']} {$job['type']} (router {$job['router_id']}, attempt {$job['attempt']})");
            $out = $exec->run($job);
            $out['success'] ? $log->info("Job #{$job['id']} done") : $log->warn("Job #{$job['id']} failed: {$out['error']}");
            try { $api->result((int) $job['id'], (string) $job['lease_token'], $out); }
            catch (ServerApiException $e) { $log->error("Could not report job #{$job['id']}: " . $e->getMessage()); } // lease will expire and the job is retried (idempotent)
            if (!$running) { break; }
        }
        $idle = empty($resp['jobs']);
        if ((time() - $lastHealth >= $healthInterval) || (!empty($opt['once']) && $idle)) {
            $report = health_report($exec, $collector, $routers, $log);
            if ($report) { $api->health($report); }
            $lastHealth = time();
        }
        if (!empty($opt['once']) && $idle) { break; }
        if (!$idle) { continue; }
        sleep(min($pollInterval, max(1, (int) ($resp['poll_after'] ?? $pollInterval))));
    } catch (ServerApiException $e) {
        if (in_array($e->status, [401, 403], true)) { $log->error('Server rejected this agent: ' . $e->getMessage() . ' - check token / allowed IPs'); }
        else { $log->warn('Server problem: ' . $e->getMessage() . " (retry in {$backoff}s)"); }
        if (!empty($opt['once'])) { exit(1); }
        sleep($backoff); $backoff = min(120, $backoff * 2);
    }
}
$exec->closeAll();
$log->info('Agent stopped');
