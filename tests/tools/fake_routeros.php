<?php
declare(strict_types=1);
/**
 * Fake MikroTik RouterOS API server for tests (NOT for production).  php fake_routeros.php PORT [--old-login] [--no-hotspot] [--log=FILE] [--pools=a,b]
 * Implements its own wire codec on purpose, so it is an independent check of agent/src/RouterOs.php.
 * User: bol-agent / secret.   Test-only control commands: /_sim/add-active, /_sim/clear-active, /_sim/dump
 */
$port = (int) ($argv[1] ?? 18728);
$opts = []; foreach (array_slice($argv, 2) as $a) { if (preg_match('/^--([a-z\-]+)(?:=(.*))?$/', $a, $m)) { $opts[$m[1]] = $m[2] ?? true; } }
$logFile = $opts['log'] ?? null;
$pools = explode(',', $opts['pools'] ?? 'pool-home,pool-biz');

$T = ['ppp/secret' => [], 'ppp/profile' => [['.id' => '*0', 'name' => 'default', 'local-address' => '', 'only-one' => 'default']], 'ppp/active' => [], 'ip/hotspot/user' => [], 'ip/hotspot/user/profile' => [['.id' => '*0', 'name' => 'default']], 'ip/hotspot/active' => []];
$next = 1;
$challenge = random_bytes(16);

function enc(int $l): string {
    if ($l < 0x80) return chr($l);
    if ($l < 0x4000) return chr(0x80 | ($l >> 8)) . chr($l & 0xFF);
    if ($l < 0x200000) return chr(0xC0 | ($l >> 16)) . chr(($l >> 8) & 0xFF) . chr($l & 0xFF);
    return chr(0xE0 | ($l >> 24)) . chr(($l >> 16) & 0xFF) . chr(($l >> 8) & 0xFF) . chr($l & 0xFF);
}
function sentence(array $words): string { $o = ''; foreach ($words as $w) { $o .= enc(strlen($w)) . $w; } return $o . "\0"; }
function parseSentence(string &$buf): ?array {
    $pos = 0; $n = strlen($buf); $words = [];
    while (true) {
        if ($pos >= $n) return null;
        $c = ord($buf[$pos]);
        if ($c < 0x80) { $len = $c; $h = 1; }
        elseif (($c & 0xC0) === 0x80) { if ($pos + 2 > $n) return null; $len = (($c & 0x3F) << 8) | ord($buf[$pos + 1]); $h = 2; }
        elseif (($c & 0xE0) === 0xC0) { if ($pos + 3 > $n) return null; $len = (($c & 0x1F) << 16) | (ord($buf[$pos + 1]) << 8) | ord($buf[$pos + 2]); $h = 3; }
        else { if ($pos + 4 > $n) return null; $len = (($c & 0x0F) << 24) | (ord($buf[$pos + 1]) << 16) | (ord($buf[$pos + 2]) << 8) | ord($buf[$pos + 3]); $h = 4; }
        if ($len === 0) { $buf = substr($buf, $pos + 1); return $words; }
        if ($pos + $h + $len > $n) return null;
        $words[] = substr($buf, $pos + $h, $len);
        $pos += $h + $len;
    }
}
function boolish(string $v): string { return in_array($v, ['yes', 'true'], true) ? 'true' : (in_array($v, ['no', 'false'], true) ? 'false' : $v); }

$server = stream_socket_server("tcp://127.0.0.1:$port", $errno, $errstr);
if (!$server) { fwrite(STDERR, "listen failed: $errstr\n"); exit(1); }
$clients = [];
echo "fake RouterOS listening on $port\n";

function logCmd(string $cmd, array $attrs): void {
    global $logFile; if (!$logFile) return;
    foreach ($attrs as $k => $v) { if (stripos($k, 'password') !== false || $k === 'response') $attrs[$k] = '***'; }
    file_put_contents($logFile, json_encode(['cmd' => $cmd, 'attrs' => $attrs]) . "\n", FILE_APPEND);
}

function handle(array $w, array &$c): array {   // returns list of reply sentences (each a list of words)
    global $T, $next, $opts, $pools, $challenge;
    $cmd = $w[0]; $attrs = []; $query = [];
    foreach (array_slice($w, 1) as $x) {
        if ($x[0] === '=' && ($p = strpos($x, '=', 1)) !== false) $attrs[substr($x, 1, $p - 1)] = substr($x, $p + 1);
        elseif ($x[0] === '?' && ($p = strpos($x, '=')) !== false) $query[substr($x, 1, $p - 1)] = substr($x, $p + 1);
    }
    logCmd($cmd, $attrs);
    $trap = fn(string $m) => [['!trap', '=message=' . $m], ['!done']];
    if ($cmd === '/login') {
        if (isset($opts['old-login']) && !isset($attrs['response'])) { return [['!done', '=ret=' . bin2hex($challenge)]]; }
        $okPw = isset($attrs['response']) ? ($attrs['response'] === '00' . md5("\x00secret" . $challenge)) : (($attrs['password'] ?? '') === 'secret');
        if (($attrs['name'] ?? '') === 'bol-agent' && $okPw) { $c['auth'] = true; return [['!done']]; }
        return $trap('invalid user name or password (6)');
    }
    if (empty($c['auth'])) return [['!fatal', 'not logged in']];

    if ($cmd === '/system/resource/print') return [['!re', '=uptime=3d4h5m6s', '=version=7.14.1 (stable)', '=cpu-load=7', '=free-memory=' . (512 * 1048576), '=total-memory=' . (1024 * 1048576), '=board-name=RB4011iGS+', '=architecture-name=arm'], ['!done']];
    if ($cmd === '/system/identity/print') return [['!re', '=name=SIM-ROUTER'], ['!done']];
    if ($cmd === '/system/health/print') return [['!re', '=name=temperature', '=value=47', '=type=C'], ['!re', '=name=voltage', '=value=24'], ['!done']];
    if ($cmd === '/_sim/add-active') { $T['ppp/active'][] = ['.id' => '*' . dechex($next++), 'name' => $attrs['name'], 'service' => 'pppoe', 'address' => $attrs['address'] ?? '10.10.0.2', 'caller-id' => $attrs['mac'] ?? 'AA:BB:CC:00:00:01', 'uptime' => $attrs['uptime'] ?? '1h2m3s']; return [['!done']]; }
    if ($cmd === '/_sim/dump') return [['!re', '=json=' . json_encode($T)], ['!done']];

    if (!preg_match('#^/(ppp/secret|ppp/profile|ppp/active|ip/hotspot/user/profile|ip/hotspot/user|ip/hotspot/active|ip/pool)/(print|add|set|unset|remove)$#', $cmd, $m)) return $trap('no such command prefix');
    [, $path, $op] = $m;
    if (str_starts_with($path, 'ip/hotspot') && isset($opts['no-hotspot'])) return $trap('no such command prefix');
    if ($path === 'ip/pool') { $T['ip/pool'] = array_map(fn($n, $i) => ['.id' => '*' . $i, 'name' => $n], $pools, array_keys($pools)); }
    $rows = &$T[$path];
    $find = function (array $q) use (&$rows) { return array_values(array_filter($rows, function ($r) use ($q) { foreach ($q as $k => $v) { if (($r[$k] ?? null) !== $v) return false; } return true; })); };

    if ($op === 'print') {
        $out = []; $prop = isset($attrs['.proplist']) ? explode(',', $attrs['.proplist']) : null;
        foreach ($find($query) as $r) {
            $words = ['!re'];
            foreach ($r as $k => $v) { if ($prop && $k !== '.id' && !in_array($k, $prop, true)) continue; $words[] = "=$k=$v"; }
            $out[] = $words;
        }
        $out[] = ['!done'];
        return $out;
    }
    if ($op === 'add') {
        if (isset($attrs['name']) && $find(['name' => $attrs['name']])) return $trap('failure: ' . (str_contains($path, 'profile') ? 'profile' : (str_contains($path, 'user') ? 'user' : 'secret')) . ' with the same name already exists');
        if ($path === 'ppp/secret' && isset($attrs['profile']) && !array_filter($T['ppp/profile'], fn($p) => $p['name'] === $attrs['profile'])) return $trap('input does not match any value of profile');
        if ($path === 'ppp/profile' && isset($attrs['remote-address']) && !in_array($attrs['remote-address'], $pools, true) && !preg_match('/^\d+\.\d+\.\d+\.\d+$/', $attrs['remote-address'])) return $trap('input does not match any value of remote-address');
        $row = ['.id' => '*' . dechex($next++)];
        foreach ($attrs as $k => $v) { $row[$k] = in_array($k, ['disabled'], true) ? boolish($v) : $v; }
        if (!isset($row['disabled']) && $path !== 'ppp/profile' && $path !== 'ppp/active') $row['disabled'] = 'false';
        $rows[] = $row;
        return [['!done', '=ret=' . $row['.id']]];
    }
    $id = $attrs['.id'] ?? ''; $idx = null;
    foreach ($rows as $i => $r) { if ($r['.id'] === $id) $idx = $i; }
    if ($idx === null) return $trap('no such item');
    if ($op === 'set') {
        foreach ($attrs as $k => $v) { if ($k === '.id') continue; if ($k === 'profile' && $path === 'ppp/secret' && !array_filter($T['ppp/profile'], fn($p) => $p['name'] === $v)) return $trap('input does not match any value of profile'); $rows[$idx][$k] = $k === 'disabled' ? boolish($v) : $v; }
        return [['!done']];
    }
    if ($op === 'unset') { unset($rows[$idx][$attrs['value-name'] ?? '']); return [['!done']]; }
    if ($op === 'remove') { array_splice($rows, $idx, 1); return [['!done']]; }
    return $trap('unsupported');
}

while (true) {
    $read = [$server]; foreach ($clients as $c) $read[] = $c['sock'];
    $w = null; $e = null;
    if (!stream_select($read, $w, $e, 1)) continue;
    foreach ($read as $s) {
        if ($s === $server) { $sock = stream_socket_accept($server); stream_set_blocking($sock, false); $clients[(int) $sock] = ['sock' => $sock, 'buf' => '', 'auth' => false]; continue; }
        $id = (int) $s; $data = fread($s, 65536);
        if ($data === '' || $data === false) { if (feof($s)) { fclose($s); unset($clients[$id]); } continue; }
        $clients[$id]['buf'] .= $data;
        while (($words = parseSentence($clients[$id]['buf'])) !== null) {
            if (!$words) continue;
            foreach (handle($words, $clients[$id]) as $reply) fwrite($s, sentence($reply));
        }
    }
}
