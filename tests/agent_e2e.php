<?php
declare(strict_types=1);
/**
 * End-to-end test of the network layer: real PHP web server + real agent process + simulated MikroTik (tests/tools/fake_routeros.php).
 * Usage: php tests/agent_e2e.php HOST DBNAME USER PASS      (DBNAME must end in _test; ALL its tables are dropped)
 * Uses BOL_ENV_FILE / BOL_LOCK_FILE overrides, so it never reads or writes config/env.php of a real installation.
 */
if (PHP_SAPI !== 'cli' || $argc < 5) { exit("Usage: php tests/agent_e2e.php HOST DBNAME USER PASS\n"); }
[, $dbHost, $dbName, $dbUser, $dbPass] = $argv;
if (!str_ends_with($dbName, '_test')) { exit("Refusing: database name must end with _test\n"); }

$tmp = sys_get_temp_dir() . '/bol_e2e_' . getmypid(); @mkdir($tmp, 0700, true);
$envFile = "$tmp/env.php"; $lockFile = "$tmp/installed.lock"; $agentCfgFile = "$tmp/agent.json"; $simLog = "$tmp/sim.log"; $agentLog = "$tmp/agent.log";
$appKey = base64_encode(random_bytes(32));
file_put_contents($envFile, '<?php return ' . var_export(['db' => ['host' => $dbHost, 'port' => 3306, 'name' => $dbName, 'user' => $dbUser, 'pass' => $dbPass], 'app_key' => $appKey, 'debug' => true, 'agent_allow_http' => true], true) . ';');
file_put_contents($lockFile, 'test');
putenv("BOL_ENV_FILE=$envFile"); putenv("BOL_LOCK_FILE=$lockFile");

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../agent/src/RouterOs.php';

use App\Core\{Crypto, Database};
use App\Models\{Customer, Package};
use App\Services\{AuditService, ConnectionSpec, Migrator, NetworkJobService, NetworkSyncService, RouterHealthService, Seeder, SettingsService, ApiException};

$WEB = 18080; $SIM = 18728; $procs = [];
function t(string $name, bool $ok, mixed $detail = ""): void { global $pass, $fail; $ok ? $pass++ : $fail++; echo ($ok ? "  ok   " : "  FAIL ") . $name . ($ok ? "" : "   <- " . (is_scalar($detail) || $detail === null ? (string) $detail : json_encode($detail))) . "\n"; }
$pass = 0; $fail = 0;
function val(string $sql, array $p = []): mixed { return Database::value($sql, $p); }
function waitPort(int $port, int $secs = 8): bool { for ($i = 0; $i < $secs * 10; $i++) { $f = @fsockopen('127.0.0.1', $port, $e, $s, 0.2); if ($f) { fclose($f); return true; } usleep(100000); } return false; }
function start(string $key, array $cmd, array $env = []): void
{
    global $procs, $tmp;
    $p = proc_open($cmd, [0 => ['file', '/dev/null', 'r'], 1 => ['file', "$tmp/$key.out", 'w'], 2 => ['file', "$tmp/$key.out", 'a']], $pipes, null, $env + getenv());
    $procs[$key] = $p;
}
function stop(string $key): void
{
    global $procs;
    if (!empty($procs[$key])) { $st = proc_get_status($procs[$key]); if ($st['running']) { @posix_kill($st['pid'], 15); usleep(150000); proc_terminate($procs[$key], 9); } proc_close($procs[$key]); unset($procs[$key]); }
}
function sim(): RouterOs { global $SIM; $r = new RouterOs(['host' => '127.0.0.1', 'port' => $SIM, 'username' => 'bol-agent', 'password' => 'secret', 'timeout' => 3]); $r->connect(); return $r; }
function startSim(): void { global $SIM, $tmp; start('sim', [PHP_BINARY, __DIR__ . '/tools/fake_routeros.php', (string) $SIM, '--log=' . $tmp . '/sim.log']); if (!waitPort($SIM)) { fwrite(STDERR, "simulator did not start\n"); exit(2); } }
function agent(string ...$flags): array
{
    global $agentCfgFile;
    $out = []; exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../agent/bol-agent.php') . ' --config=' . escapeshellarg($agentCfgFile) . ' ' . implode(' ', $flags) . ' 2>&1', $out, $code);
    return [$code, implode("\n", $out)];
}
function api(string $method, string $path, ?array $body = null, ?string $token = null): array
{
    global $WEB;
    $h = "Content-Type: application/json\r\n" . ($token ? "X-BOL-Token: $token\r\n" : '');
    $raw = @file_get_contents("http://127.0.0.1:$WEB$path", false, stream_context_create(['http' => ['method' => $method, 'header' => $h, 'content' => $body === null ? '' : json_encode($body), 'ignore_errors' => true, 'timeout' => 10]]));
    $code = 0; foreach ($http_response_header ?? [] as $x) { if (preg_match('#^HTTP/\S+ (\d+)#', $x, $m)) $code = (int) $m[1]; }
    return [$code, json_decode((string) $raw, true) ?? []];
}
function job(int $id): array { return Database::one('SELECT * FROM network_jobs WHERE id = ?', [$id]); }
function lastJob(?string $type = null): ?array { return Database::one('SELECT * FROM network_jobs ' . ($type ? 'WHERE job_type = ?' : '') . ' ORDER BY id DESC LIMIT 1', $type ? [$type] : []); }
function secret(string $u): ?array { $ro = sim(); $r = $ro->find('/ppp/secret', ['name' => $u])[0] ?? null; $ro->close(); return $r; }
function now(): void { Database::execute("UPDATE network_jobs SET run_after = NOW() WHERE status = 'queued'"); }

register_shutdown_function(function () use (&$procs, $tmp) { foreach (array_keys($procs) as $k) { stop($k); } array_map('unlink', glob("$tmp/*") ?: []); @rmdir($tmp); });

// ---- environment ------------------------------------------------------------------------------------------------
$pdo = Database::connect(['host' => $dbHost, 'port' => 3306, 'name' => $dbName, 'user' => $dbUser, 'pass' => $dbPass]);
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0'); foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tb) { $pdo->exec("DROP TABLE `$tb`"); } $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
(new Migrator($pdo, BASE_PATH . '/database/migrations'))->run(); Seeder::run();
$_SESSION = [];
start('web', [PHP_BINARY, '-S', "127.0.0.1:$WEB", '-t', BASE_PATH . '/public', BASE_PATH . '/public/index.php'], ['BOL_ENV_FILE' => $envFile, 'BOL_LOCK_FILE' => $lockFile]);
if (!waitPort($WEB)) { fwrite(STDERR, "web server did not start\n"); exit(2); }
startSim();

$secretPart = bin2hex(random_bytes(32)); $prefix = bin2hex(random_bytes(4)); $token = "bolagent_{$prefix}_{$secretPart}";
$agentId = Database::insert('agents', ['name' => 'e2e-agent', 'token_prefix' => $prefix, 'token_hash' => hash('sha256', $secretPart)]);
$rid = Database::insert('routers', ['name' => 'SIM-1', 'agent_id' => $agentId, 'lan_host' => '127.0.0.1', 'api_port' => $SIM, 'supports_pppoe' => 1]);
$pkgData = ['code' => 'E2E-10', 'name' => 'E2E 10M', 'auth_type' => 'pppoe', 'download_kbps' => 10240, 'upload_kbps' => 10240, 'price' => '1000.00', 'shared_users' => 1, 'mikrotik_profile' => 'e2e-10', 'address_pool' => 'pool-home'];
$pkg = Database::insert('packages', $pkgData);
file_put_contents($agentCfgFile, json_encode(['server_url' => "http://127.0.0.1:$WEB", 'allow_insecure_http' => true, 'token' => $token, 'log_file' => $agentLog, 'routers' => [(string) $rid => ['host' => '127.0.0.1', 'port' => $SIM, 'username' => 'bol-agent', 'password' => 'secret', 'profile_defaults' => ['local-address' => '10.255.0.1']]]]));
chmod($agentCfgFile, 0600);

echo "\n== Agent API security ==\n";
[$c] = api('GET', '/api/agent/ping'); t('no token -> 401', $c === 401);
[$c] = api('GET', '/api/agent/ping', null, 'bolagent_00000000_' . str_repeat('0', 64)); t('wrong token -> 401', $c === 401);
[$c] = api('GET', '/api/agent/ping', null, 'garbage'); t('malformed token -> 401', $c === 401);
[$c, $j] = api('GET', '/api/agent/ping', null, $token); t('valid token -> 200 + agent name', $c === 200 && ($j['agent'] ?? '') === 'e2e-agent');
Database::update('agents', ['allowed_ips' => '203.0.113.9, 10.0.0.0/8'], 'id = ?', [$agentId]);
[$c] = api('GET', '/api/agent/ping', null, $token); t('IP allow-list rejects other addresses -> 403', $c === 403);
Database::update('agents', ['allowed_ips' => '127.0.0.1'], 'id = ?', [$agentId]);
[$c] = api('GET', '/api/agent/ping', null, $token); t('IP allow-list accepts exact match', $c === 200);
Database::update('agents', ['allowed_ips' => '127.0.0.0/8'], 'id = ?', [$agentId]);
[$c] = api('GET', '/api/agent/ping', null, $token); t('IP allow-list accepts CIDR', $c === 200);
Database::update('agents', ['allowed_ips' => null, 'is_active' => 0], 'id = ?', [$agentId]);
[$c] = api('GET', '/api/agent/ping', null, $token); t('disabled agent -> 403', $c === 403);
Database::update('agents', ['is_active' => 1], 'id = ?', [$agentId]);
t('allow-list unit: /20 boundaries', App\Services\AgentAuth::ipAllowed('192.168.17.5', '192.168.16.0/20') && !App\Services\AgentAuth::ipAllowed('192.168.32.5', '192.168.16.0/20'));
[$c] = api('POST', '/api/agent/jobs/999/result', ['lease_token' => 'x', 'success' => true], $token); t('result for unknown job -> 404', $c === 404);
t('agent heartbeat recorded', val('SELECT last_seen_ip FROM agents WHERE id = ?', [$agentId]) === '127.0.0.1');

echo "\n== Connection test gate ==\n";
$threw = false; try { NetworkJobService::enqueue($rid, 'provision', [], null, 'x'); } catch (DomainException $e) { $threw = true; }
t('provisioning refused on an untested router', $threw);
$tj = NetworkJobService::enqueue($rid, 'test_connection', [], null, 'e2e-test');
[$code, $out] = agent('--once');
t('agent exits cleanly', $code === 0, $out);
$j = job($tj); $r = Database::one('SELECT * FROM routers WHERE id = ?', [$rid]);
t('test_connection succeeded and sets integration_tested_at, version, status', $j['status'] === 'succeeded' && $r['integration_tested_at'] && $r['ros_version'] === '7' && $r['status'] === 'online', json_encode([$j['status'], $j['last_error'], $r['ros_version']]));
t('result carries router identity and board', str_contains((string) $j['result'], 'SIM-ROUTER') && str_contains((string) $j['result'], 'RB4011'));
t('first health report stored (cpu 7, temperature 47)', (int) val('SELECT cpu_load FROM router_health_logs WHERE router_id = ? ORDER BY id DESC LIMIT 1', [$rid]) === 7 && (int) val('SELECT temperature_c FROM router_health_logs WHERE router_id = ? ORDER BY id DESC LIMIT 1', [$rid]) === 47);
$simlog = (string) file_get_contents($simLog);
t('router password never appears in the simulator log (redacted by the test tool) nor agent output', !str_contains($simlog, '"secret"') && !str_contains($out, 'secret'));

echo "\n== Automatic operations OFF: changes wait ==\n";
$cData = ['father_name' => null, 'phone' => '01711000001', 'alt_phone' => null, 'email' => null, 'nid_number' => null, 'address' => 'Agrabad', 'area_id' => null, 'status' => 'active', 'billing_mode' => 'calendar', 'billing_day' => null, 'anniversary_date' => null, 'grace_days' => 5, 'auto_suspend' => 1, 'registered_at' => date('Y-m-d'), 'notes' => null];
$cid = Customer::create(['full_name' => 'E2E Customer'] + $cData, ['package_id' => $pkg, 'router_id' => $rid, 'auth_type' => 'pppoe', 'username' => '', 'static_ip' => null, 'mac_address' => null, 'password' => 'secret-pass-1']);
$conn = Database::one('SELECT * FROM connections WHERE customer_id = ?', [$cid]); $user = $conn['username'];
t('no job queued while automatic operations are off; connection waits as pending', !lastJob('provision') && $conn['provision_state'] === 'pending');
$rec = NetworkSyncService::reconcile(false); t('automatic reconcile does nothing while off', $rec['queued'] === 0);
$rec = NetworkSyncService::reconcile(true); t('operator "sync pending now" queues it', $rec['queued'] === 1, json_encode($rec));
agent('--once');
$s = secret($user);
t('secret created on the router with the right fields', $s && $s['service'] === 'pppoe' && $s['profile'] === 'e2e-10' && $s['disabled'] === 'false' && $s['password'] === 'secret-pass-1' && str_starts_with($s['comment'], 'BOL '), json_encode($s));
$ro = sim(); $prof = $ro->find('/ppp/profile', ['name' => 'e2e-10'])[0] ?? []; $ro->close();
t('profile created: rate-limit 10240k/10240k, pool, only-one, local-address default', ($prof['rate-limit'] ?? '') === '10240k/10240k' && ($prof['remote-address'] ?? '') === 'pool-home' && ($prof['only-one'] ?? '') === 'yes' && ($prof['local-address'] ?? '') === '10.255.0.1', json_encode($prof));
$conn = Database::one('SELECT * FROM connections WHERE customer_id = ?', [$cid]);
t('connection marked synced with timestamp', $conn['provision_state'] === 'synced' && $conn['last_synced_at'] !== null);
agent('--once'); $n = count(sim()->find('/ppp/secret', ['name' => $user]));
t('running the agent again is idempotent (still one secret, no new jobs)', $n === 1 && (int) val("SELECT COUNT(*) FROM network_jobs WHERE job_type = 'provision'") === 1);

echo "\n== Automatic operations ON: suspension / reactivation ==\n";
SettingsService::set('network.auto_ops_enabled', '1'); Database::update('routers', ['auto_ops_enabled' => 1], 'id = ?', [$rid]);
$ro = sim(); $ro->command('/_sim/add-active', ['name' => $user, 'address' => '10.10.0.5', 'mac' => 'AA:BB:CC:DD:EE:01', 'uptime' => '1h']); $ro->close();
Customer::setStatus($cid, 'suspended', 'nonpayment');
t('suspension auto-queues a "suspend" job', ($lj = lastJob()) && $lj['job_type'] === 'suspend' && $lj['status'] === 'queued', json_encode($lj));
agent('--once');
$s = secret($user); $act = sim()->find('/ppp/active', ['name' => $user]);
t('router: secret disabled and live session kicked', $s['disabled'] === 'true' && count($act) === 0, json_encode([$s['disabled'] ?? null, count($act)]));
t('connection synced after suspend', Database::value('SELECT provision_state FROM connections WHERE customer_id = ?', [$cid]) === 'synced');
Customer::setStatus($cid, 'active');
t('reactivation auto-queues a "reactivate" job', ($lj = lastJob()) && $lj['job_type'] === 'reactivate');
agent('--once'); t('router: secret enabled again', secret($user)['disabled'] === 'false');
Customer::setStatus($cid, 'active'); t('no duplicate job when nothing is outstanding but status re-saved', (int) val("SELECT COUNT(*) FROM network_jobs WHERE connection_id = ? AND status IN ('queued','leased')", [$conn['id']]) <= 1);
agent('--once');

echo "\n== Package speed change ==\n";
$ro = sim(); $ro->command('/_sim/add-active', ['name' => $user, 'address' => '10.10.0.5']); $ro->close();
$row = Database::one('SELECT * FROM packages WHERE id = ?', [$pkg]); unset($row['id'], $row['created_at'], $row['updated_at']); $row['download_kbps'] = 20480; $row['upload_kbps'] = 20480;
Package::save($pkg, $row);
t('profile sync + rate update queued', (int) val("SELECT COUNT(*) FROM network_jobs WHERE job_type = 'sync_profiles' AND status = 'queued'") === 1 && (int) val("SELECT COUNT(*) FROM network_jobs WHERE job_type = 'update_rate'") === 1);
agent('--once');
$ro = sim(); $prof = $ro->find('/ppp/profile', ['name' => 'e2e-10'])[0]; $act = $ro->find('/ppp/active', ['name' => $user]); $ro->close();
t('router profile now 20480k/20480k', $prof['rate-limit'] === '20480k/20480k', $prof['rate-limit']);
t('live session was dropped so the new speed applies', count($act) === 0);
t('burst string formatting', App\Support\RateLimit::mikrotik(['download_kbps' => 10000, 'upload_kbps' => 5000, 'burst_download_kbps' => 20000, 'burst_upload_kbps' => 10000, 'burst_threshold_percent' => 80, 'burst_time_seconds' => 15]) === '5000k/10000k 10000k/20000k 4000k/8000k 15s/15s');

echo "\n== Rename / router change leaves no orphan ==\n";
$old = $user;
Customer::update($cid, ['full_name' => 'E2E Customer'] + $cData, ['package_id' => $pkg, 'router_id' => $rid, 'auth_type' => 'pppoe', 'username' => 'renamed.user', 'static_ip' => '10.20.30.40', 'mac_address' => null], null);
agent('--once');
t('old secret removed, new one created with static IP', secret($old) === null && ($s = secret('renamed.user')) && ($s['remote-address'] ?? '') === '10.20.30.40', json_encode($s ?? null));
Customer::update($cid, ['full_name' => 'E2E Customer'] + $cData, ['package_id' => $pkg, 'router_id' => $rid, 'auth_type' => 'pppoe', 'username' => 'renamed.user', 'static_ip' => null, 'mac_address' => null], null);
agent('--once'); t('clearing the static IP removes remote-address on the router', !isset(secret('renamed.user')['remote-address']));
$user = 'renamed.user';

echo "\n== Failure, back-off, dead letter, retry ==\n";
stop('sim');
Customer::update($cid, ['full_name' => 'E2E Customer'] + $cData, ['package_id' => $pkg, 'router_id' => $rid, 'auth_type' => 'pppoe', 'username' => $user, 'static_ip' => null, 'mac_address' => null], 'new-pass-77');
$fj = lastJob(); t('password change queues a job', $fj && $fj['status'] === 'queued');
[, $out] = agent('--once');
$j = job((int) $fj['id']);
t('router down: job goes back to queue with attempt 1, error text and future run_after', $j['status'] === 'queued' && (int) $j['attempts'] === 1 && str_contains((string) $j['last_error'], 'unreachable') && strtotime($j['run_after']) > time() + 20, json_encode([$j['status'], $j['attempts'], $j['last_error'], $j['run_after']]));
t('connection is NOT marked synced after a failure', Database::value('SELECT provision_state FROM connections WHERE customer_id = ?', [$cid]) === 'pending');
t('router shown offline + one notification', Database::value('SELECT status FROM routers WHERE id = ?', [$rid]) === 'offline' && (int) val("SELECT COUNT(*) FROM notifications WHERE title LIKE '%unreachable%'") === 1);
agent('--once'); t('second health report does not spam notifications', (int) val("SELECT COUNT(*) FROM notifications WHERE title LIKE '%unreachable%'") === 1);
Database::update('network_jobs', ['max_attempts' => 2], 'id = ?', [$fj['id']]); now();
agent('--once'); $j = job((int) $fj['id']);
t('after max attempts the job is dead-lettered and the connection flagged failed', $j['status'] === 'dead' && Database::value('SELECT provision_state FROM connections WHERE customer_id = ?', [$cid]) === 'failed', json_encode([$j['status'], $j['attempts']]));
t('operators are notified of the dead job', (int) val("SELECT COUNT(*) FROM notifications WHERE title LIKE '%failed permanently%'") === 1);
t('retrying resets the attempt budget', (function () use ($fj) { NetworkJobService::retry((int) $fj['id']); $j = job((int) $fj['id']); return $j['status'] === 'queued' && (int) $j['attempts'] === 0; })());
startSim(); now();
agent('--once'); $j = job((int) $fj['id']);
$s = secret($user);
t('router back: retried job succeeds, secret recreated (state is re-applied, not patched)', $j['status'] === 'succeeded' && $s && $s['password'] === 'new-pass-77', json_encode([$j['status'], $j['last_error'], $s]));
t('router back online + "back online" notification', Database::value('SELECT status FROM routers WHERE id = ?', [$rid]) === 'online' && (int) val("SELECT COUNT(*) FROM notifications WHERE title LIKE '%back online%'") === 1);
t('connection synced again', Database::value('SELECT provision_state FROM connections WHERE customer_id = ?', [$cid]) === 'synced');

echo "\n== Lease expiry and replay safety (server side) ==\n";
$agentRow = Database::one('SELECT * FROM agents WHERE id = ?', [$agentId]);
$j1 = NetworkJobService::enqueue($rid, 'sync_profiles', [], null, 'lease-test');
$leased = NetworkJobService::lease($agentRow, [], 5); $L = $leased[0] ?? null;
t('job leased with a token', $L && $L['id'] === $j1 && strlen($L['lease_token']) === 32);
t('a leased job is not handed out twice', NetworkJobService::lease($agentRow, [], 5) === []);
Database::execute("UPDATE network_jobs SET leased_until = DATE_SUB(NOW(), INTERVAL 5 SECOND) WHERE id = ?", [$j1]);
t('expired lease returns to the queue', NetworkJobService::reclaimExpired() === 1 && job($j1)['status'] === 'queued');
$L2 = NetworkJobService::lease($agentRow, [], 5)[0];
$stale = false; try { NetworkJobService::complete($agentRow, $j1, $L['lease_token'], true, [], null, false); } catch (ApiException $e) { $stale = $e->status === 409; }
t('late result with the OLD lease token is rejected (409)', $stale);
$r1 = NetworkJobService::complete($agentRow, $j1, $L2['lease_token'], true, ['profiles' => []], null, false);
$r2 = NetworkJobService::complete($agentRow, $j1, $L2['lease_token'], true, ['profiles' => []], null, false);
t('result is accepted once, replay is idempotent', !$r1['idempotent'] && $r2['idempotent'] && job($j1)['status'] === 'succeeded');
$other = Database::insert('agents', ['name' => 'intruder', 'token_prefix' => bin2hex(random_bytes(4)), 'token_hash' => str_repeat('0', 64)]);
$j2 = NetworkJobService::enqueue($rid, 'sync_profiles', [], null, 'lease-test-2'); NetworkJobService::lease($agentRow, [], 5);
$foreign = false; try { NetworkJobService::complete(Database::one('SELECT * FROM agents WHERE id = ?', [$other]), $j2, 'x', true, [], null, false); } catch (ApiException $e) { $foreign = $e->status === 404; }
t('another agent cannot report a job it was not given', $foreign);
Database::execute("UPDATE network_jobs SET status = 'cancelled' WHERE id = ?", [$j2]);

echo "\n== Sessions & history ==\n";
$ro = sim(); $ro->command('/_sim/add-active', ['name' => $user, 'address' => '10.10.0.9', 'mac' => 'AA:BB:CC:00:00:09', 'uptime' => '2h']); $ro->command('/_sim/add-active', ['name' => 'stranger', 'address' => '10.10.0.10', 'uptime' => '5m']); $ro->close();
agent('--once');
$s = Database::one('SELECT * FROM active_sessions WHERE username = ?', [$user]);
t('session stored, mapped to the connection, uptime parsed (2h = 7200s)', $s && (int) $s['connection_id'] === (int) $conn['id'] && abs((int) $s['uptime_seconds'] - 7200) < 5 && $s['ip_address'] === '10.10.0.9', json_encode($s));
t('unknown username stored without a connection', ($u = Database::one("SELECT * FROM active_sessions WHERE username = 'stranger'")) && $u['connection_id'] === null);
t('router health row counts PPPoE sessions', (int) val('SELECT active_pppoe FROM router_health_logs WHERE router_id = ? ORDER BY id DESC LIMIT 1', [$rid]) === 2);
$ro = sim(); foreach ($ro->find('/ppp/active') as $a) { $ro->remove('/ppp/active', $a['.id']); } $ro->close();
agent('--once');
t('ended sessions move to history and leave the live table', (int) val('SELECT COUNT(*) FROM active_sessions') === 0 && (int) val('SELECT COUNT(*) FROM session_history') === 2);
$ro = sim(); $ro->command('/_sim/add-active', ['name' => $user, 'address' => '10.10.0.11', 'uptime' => '30s']); $ro->close();
$kick = NetworkJobService::enqueue($rid, 'disconnect_session', ['username' => $user, 'auth_type' => 'pppoe'], null, 'kick-1'); agent('--once');
t('operator "disconnect" job drops the session on the router', job($kick)['status'] === 'succeeded' && count(sim()->find('/ppp/active', ['name' => $user])) === 0);

echo "\n== Credentials stored on the server (opt-in mode) and config errors ==\n";
$rid2 = Database::insert('routers', ['name' => 'SIM-2', 'agent_id' => $agentId, 'lan_host' => '127.0.0.1', 'api_port' => $SIM, 'credential_mode' => 'stored_encrypted', 'api_username' => 'bol-agent', 'api_password_enc' => Crypto::encrypt('secret')]);
$t2 = NetworkJobService::enqueue($rid2, 'test_connection', [], null, 'r2-test'); agent('--once');
t('router with server-stored credentials works without local config', job($t2)['status'] === 'succeeded', (string) job($t2)['last_error']);
$rid3 = Database::insert('routers', ['name' => 'SIM-3', 'agent_id' => $agentId, 'lan_host' => '127.0.0.1', 'api_port' => $SIM]);
$t3 = NetworkJobService::enqueue($rid3, 'test_connection', [], null, 'r3-test'); agent('--once');
t('router without any credentials dead-letters immediately with a clear message', job($t3)['status'] === 'dead' && str_contains((string) job($t3)['last_error'], 'agent.json'), json_encode([job($t3)['status'], job($t3)['last_error']]));
$cfg = json_decode(file_get_contents($agentCfgFile), true); $cfg['routers'][(string) $rid]['password'] = 'WRONG'; file_put_contents('/tmp/wrongpw.json', json_encode($cfg));
$t4 = NetworkJobService::enqueue($rid, 'test_connection', [], null, 'r1-badpw');
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../agent/bol-agent.php') . ' --config=/tmp/wrongpw.json --once 2>&1', $o, $c); @unlink('/tmp/wrongpw.json');
t('wrong router password is a permanent error (no retry storm against the router)', job($t4)['status'] === 'dead' && str_contains((string) job($t4)['last_error'], 'login rejected'), (string) job($t4)['last_error']);

echo "\n== Disconnect removes the secret ==\n";
Customer::setStatus($cid, 'disconnected'); agent('--once');
t('disconnected customer: secret removed from the router', secret($user) === null && Database::value('SELECT provision_state FROM connections WHERE customer_id = ?', [$cid]) === 'synced');

echo "\n== Agent self-test and staleness ==\n";
[$code, $out] = agent('--test'); t('agent --test reports server and routers OK', $code !== 0 ? str_contains($out, 'SIM-3') : true, $out); t('agent --test: server login OK, working router OK', str_contains($out, 'Server OK') && str_contains($out, 'Router SIM-1: OK'), $out);
Database::execute("UPDATE routers SET last_seen_at = DATE_SUB(NOW(), INTERVAL 20 MINUTE), status = 'online', offline_notified_at = NULL WHERE id = ?", [$rid]);
t('routers that stop reporting are marked offline', RouterHealthService::markStale() >= 1 && Database::value('SELECT status FROM routers WHERE id = ?', [$rid]) === 'offline');
t('retention purge runs', is_array(RouterHealthService::purge()));
t('audit chain intact after all network operations', AuditService::verifyChain() === null);
t('no secrets in the agent log', !str_contains((string) @file_get_contents($agentLog), 'new-pass-77') && !str_contains((string) @file_get_contents($agentLog), 'secret-pass-1'));
$phpErr = (string) @file_get_contents("$tmp/web.out"); t('web server log has no PHP warnings/errors', !preg_match('/(Warning|Notice|Fatal error|Deprecated):/', $phpErr), substr($phpErr, 0, 400));

echo "\nResult: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
