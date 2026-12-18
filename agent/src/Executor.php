<?php
declare(strict_types=1);

/**
 * Executes server jobs against MikroTik routers. Every operation is DESIRED-STATE and idempotent: running a job twice
 * (retry after a timeout, duplicate lease) leaves the router in the same state.
 */
final class AgentConfigException extends RuntimeException {}

final class Executor
{
    /** @var array<int,RouterOs> */
    private array $conns = [];
    /** @var array<int,array> server-provided router info, by id */
    private array $serverRouters = [];

    public function __construct(private array $localRouters, private Logger $log) {}

    public function setServerRouters(array $list): void
    {
        $this->serverRouters = [];
        foreach ($list as $r) { $this->serverRouters[(int) $r['id']] = $r; }
        foreach ($this->conns as $id => $c) { if (!isset($this->serverRouters[$id])) { $c->close(); unset($this->conns[$id]); } }
    }

    /** @return array{success:bool,result?:array,error?:string,permanent?:bool} */
    public function run(array $job): array
    {
        $rid = (int) $job['router_id'];
        try {
            $ro = $this->router($rid);
            $spec = $job['spec'] ?? [];
            $result = match ($job['type']) {
                'test_connection' => $this->testConnection($ro),
                'sync_profiles' => $this->syncProfiles($ro, $rid, $spec),
                'disconnect_session' => $this->disconnect($ro, (string) $spec['auth_type'], (string) $spec['username']),
                'health_check', 'collect_sessions' => (new Collector())->collect($ro, $this->routerInfo($rid)),
                'provision', 'update_rate', 'suspend', 'reactivate', 'remove' => $this->connectionJob($ro, $rid, $job['type'], $spec),
                default => throw new RuntimeException('Unknown job type ' . $job['type']),
            };
            return ['success' => true, 'result' => $result];
        } catch (RouterOsException $e) {
            $this->drop($rid);
            // A trap = the router understood us and refused (bad value, missing pool...). A login failure will not fix itself either.
            return ['success' => false, 'error' => ($e->auth ? 'Router login rejected: ' : ($e->connection ? 'Router unreachable: ' : 'Router refused: ')) . $e->getMessage(), 'permanent' => $e->auth];
        } catch (AgentConfigException $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'permanent' => true]; // fix agent.json, then press Retry in the portal
        } catch (Throwable $e) {
            $this->drop($rid);
            return ['success' => false, 'error' => get_class($e) . ': ' . $e->getMessage(), 'permanent' => false];
        }
    }

    public function router(int $rid): RouterOs
    {
        if (isset($this->conns[$rid]) && $this->conns[$rid]->isConnected()) { return $this->conns[$rid]; }
        $cfg = $this->routerInfo($rid);
        $ro = new RouterOs($cfg);
        $ro->connect();
        return $this->conns[$rid] = $ro;
    }

    public function drop(int $rid): void
    {
        if (isset($this->conns[$rid])) { $this->conns[$rid]->close(); unset($this->conns[$rid]); }
    }

    public function closeAll(): void { foreach ($this->conns as $c) { $c->close(); } $this->conns = []; }

    /** Connection settings: local file wins (credentials stay on this machine); server data fills the gaps. */
    public function routerInfo(int $rid): array
    {
        $srv = $this->serverRouters[$rid] ?? [];
        $loc = $this->localRouters[(string) $rid] ?? [];
        $cfg = $loc + [
            'host' => $srv['host'] ?? null, 'port' => $srv['port'] ?? null, 'ssl' => !empty($srv['ssl']),
            'username' => $srv['credentials']['username'] ?? null, 'password' => $srv['credentials']['password'] ?? null,
        ];
        foreach (['host', 'username', 'password'] as $k) {
            if (empty($cfg[$k])) { throw new AgentConfigException("Router $rid: '$k' is not configured in agent.json and the server does not store credentials for it"); }
        }
        $cfg['id'] = $rid; $cfg['name'] = $srv['name'] ?? "router-$rid";
        $cfg['supports_hotspot'] = !empty($srv['supports_hotspot']);
        return $cfg;
    }

    // ---- jobs ------------------------------------------------------------------------------------------------------

    private function testConnection(RouterOs $ro): array
    {
        $res = $ro->command('/system/resource/print')[0] ?? [];
        $identity = $ro->command('/system/identity/print')[0]['name'] ?? '';
        $ro->find('/ppp/secret', ['name' => '__bol_probe__'], 'name'); // proves the API user may read /ppp
        $perm = [];
        foreach (['/ppp/profile', '/ip/pool'] as $p) { try { $ro->find($p, ['name' => '__bol_probe__'], 'name'); $perm[$p] = true; } catch (RouterOsException $e) { $perm[$p] = false; } }
        return ['version' => $res['version'] ?? '', 'board' => $res['board-name'] ?? '', 'identity' => $identity, 'cpu_load' => (int) ($res['cpu-load'] ?? 0), 'read_access' => $perm];
    }

    private function syncProfiles(RouterOs $ro, int $rid, array $spec): array
    {
        $done = [];
        foreach ($spec['profiles'] ?? [] as $p) {
            $changes = $this->ensureProfile($ro, $rid, $p['auth_type'] ?? 'pppoe', $p);
            $done[$p['name']] = $changes ?: 'unchanged';
        }
        return ['profiles' => $done];
    }

    private function disconnect(RouterOs $ro, string $authType, string $user): array
    {
        return ['kicked' => $this->kick($ro, $authType, $user)];
    }

    private function connectionJob(RouterOs $ro, int $rid, string $type, array $spec): array
    {
        $auth = $spec['auth_type'] === 'hotspot' ? 'hotspot' : 'pppoe';
        $paths = self::paths($auth);
        $user = (string) $spec['username'];
        $desired = (string) $spec['desired'];
        $changed = []; $kicked = 0;

        $rows = $ro->find($paths['secret'], ['name' => $user]);
        if ($desired === 'absent') {
            foreach ($rows as $r) { $ro->remove($paths['secret'], $r['.id']); $changed[] = 'removed'; }
            $kicked += $this->kick($ro, $auth, $user);
            return ['action' => 'absent', 'changed' => $changed, 'kicked' => $kicked];
        }
        if ($desired !== 'enabled' && $desired !== 'disabled') { throw new RuntimeException("Unsupported desired state '$desired'"); }

        $profile = $spec['profile'];
        $profileChanges = $this->ensureProfile($ro, $rid, $auth, ['name' => $profile['name'], 'rate_limit' => $profile['rate_limit'], 'pool' => $profile['pool'], 'shared_users' => $profile['shared_users']]);
        $disabled = $desired === 'disabled' ? 'yes' : 'no';
        $want = $auth === 'pppoe'
            ? ['password' => $spec['password'], 'service' => 'pppoe', 'profile' => $profile['name'], 'comment' => $spec['comment'], 'disabled' => $disabled]
            : ['password' => $spec['password'], 'profile' => $profile['name'], 'comment' => $spec['comment'], 'disabled' => $disabled];

        if (!$rows) {
            $attrs = ['name' => $user] + $want;
            if ($auth === 'pppoe' && !empty($spec['static_ip'])) { $attrs['remote-address'] = $spec['static_ip']; }
            $ro->add($paths['secret'], $attrs);
            $changed[] = 'created';
        } else {
            $row = $rows[0]; $id = $row['.id']; $set = [];
            foreach ($want as $k => $v) {
                $cur = $row[$k] ?? null;
                if ($k === 'disabled') { $cur = ($cur === 'true' || $cur === 'yes') ? 'yes' : 'no'; }
                if ($k === 'password' && $cur === null) { $set[$k] = $v; continue; } // password not readable by this API user: setting the same value is harmless
                if ($cur !== (string) $v) { $set[$k] = $v; }
            }
            if ($auth === 'pppoe') {
                $curIp = $row['remote-address'] ?? '';
                if (!empty($spec['static_ip']) && $curIp !== $spec['static_ip']) { $set['remote-address'] = $spec['static_ip']; }
                elseif (empty($spec['static_ip']) && $curIp !== '') { $ro->unset($paths['secret'], $id, 'remote-address'); $changed[] = 'remote-address cleared'; $kicked += $this->kick($ro, $auth, $user); }
            }
            if ($set) {
                $ro->set($paths['secret'], $id, $set);
                $meaningful = array_diff(array_keys($set), ['password']);
                if ($meaningful) { $changed[] = 'updated: ' . implode(',', $meaningful); }
                if (isset($set['profile']) || isset($set['remote-address'])) { $kicked += $this->kick($ro, $auth, $user); }
            }
        }
        // Suspended customers must lose their live session; a changed profile rate only applies to new sessions.
        if ($desired === 'disabled') { $kicked += $this->kick($ro, $auth, $user); }
        elseif ($type === 'update_rate') { $kicked += $this->kick($ro, $auth, $user); } // live sessions keep the old rate until they reconnect
        return ['action' => $desired, 'changed' => $changed, 'profile' => $profileChanges ?: 'unchanged', 'kicked' => $kicked];
    }

    /** @return list<string> human-readable list of what changed (empty when already correct) */
    private function ensureProfile(RouterOs $ro, int $rid, string $auth, array $p): array
    {
        $path = self::paths($auth)['profile'];
        $rows = $ro->find($path, ['name' => $p['name']]);
        $want = ['rate-limit' => (string) $p['rate_limit']];
        if ($auth === 'pppoe') {
            $want['only-one'] = ((int) ($p['shared_users'] ?? 1)) > 1 ? 'no' : 'yes';
            if (!empty($p['pool'])) { $want['remote-address'] = $p['pool']; }
        } else {
            $want['shared-users'] = (string) max(1, (int) ($p['shared_users'] ?? 1));
        }
        if (!$rows) {
            $defaults = $this->localRouters[(string) $rid]['profile_defaults'] ?? []; // e.g. {"local-address": "10.255.0.1", "dns-server": "8.8.8.8"}
            $ro->add($path, ['name' => $p['name']] + $want + $defaults);
            return ['profile created'];
        }
        $set = [];
        foreach ($want as $k => $v) { if (($rows[0][$k] ?? null) !== $v) { $set[$k] = $v; } }
        if ($set) { $ro->set($path, $rows[0]['.id'], $set); return ['profile updated: ' . implode(',', array_keys($set))]; }
        return [];
    }

    private function kick(RouterOs $ro, string $auth, string $user): int
    {
        $p = self::paths($auth);
        $n = 0;
        foreach ($ro->find($p['active'], [$auth === 'hotspot' ? 'user' : 'name' => $user]) as $a) { $ro->remove($p['active'], $a['.id']); $n++; }
        return $n;
    }

    private static function paths(string $auth): array
    {
        return $auth === 'hotspot'
            ? ['secret' => '/ip/hotspot/user', 'profile' => '/ip/hotspot/user/profile', 'active' => '/ip/hotspot/active']
            : ['secret' => '/ppp/secret', 'profile' => '/ppp/profile', 'active' => '/ppp/active'];
    }
}
