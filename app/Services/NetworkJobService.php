<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};

/** Authenticated job queue between this server and the BOL Network Agent (lease / result / retry / dead-letter). */
final class NetworkJobService
{
    public const CONNECTION_TYPES = ['provision', 'update_rate', 'suspend', 'reactivate', 'remove'];
    private const NEEDS_TESTED_ROUTER = ['provision', 'update_rate', 'suspend', 'reactivate', 'remove', 'disconnect_session', 'sync_profiles'];

    public static function enqueue(int $routerId, string $type, array $payload = [], ?int $connectionId = null, ?string $idempotencyKey = null, int $priority = 5, int $delaySeconds = 0): int
    {
        $router = Database::one('SELECT id, agent_id, is_active, integration_tested_at FROM routers WHERE id = ?', [$routerId]);
        if (!$router || !(int) $router['is_active']) { throw new \DomainException('Router is not active'); }
        if (!$router['agent_id']) { throw new \DomainException(__('routers.no_agent')); }
        if (in_array($type, self::NEEDS_TESTED_ROUTER, true) && !$router['integration_tested_at']) { throw new \DomainException(__('routers.test_first_jobs')); }
        $key = hash('sha256', $idempotencyKey ?? ($routerId . $type . json_encode($payload) . microtime(true) . random_bytes(4)));
        if ($existing = Database::value('SELECT id FROM network_jobs WHERE idempotency_key = ?', [$key])) { return (int) $existing; }
        $id = Database::insert('network_jobs', [
            'router_id' => $routerId, 'connection_id' => $connectionId, 'job_type' => $type, 'payload' => json_encode($payload), 'priority' => $priority,
            'max_attempts' => (int) SettingsService::get('network.job_max_attempts', 5), 'run_after' => date('Y-m-d H:i:s', time() + max(0, $delaySeconds)), 'idempotency_key' => $key, 'created_by' => Auth::id(),
        ]);
        AuditService::log('network.job.enqueue', 'network_job', $id, null, ['router_id' => $routerId, 'type' => $type, 'connection_id' => $connectionId]);
        return $id;
    }

    public static function hasOpenJob(int $connectionId): bool
    {
        return (bool) Database::value("SELECT 1 FROM network_jobs WHERE connection_id = ? AND status IN ('queued','leased') LIMIT 1", [$connectionId]);
    }

    /** Hands queued jobs to an agent. Each job carries a freshly built spec. @return list<array<string,mixed>> */
    public static function lease(array $agent, array $routerIds, int $max = 5): array
    {
        $agentId = (int) $agent['id'];
        $leaseSeconds = max(30, (int) SettingsService::get('network.lease_seconds', 120));
        return Database::transaction(function () use ($agentId, $routerIds, $max, $leaseSeconds) {
            self::reclaimExpired();
            $mine = array_map('intval', array_column(Database::all('SELECT id FROM routers WHERE agent_id = ? AND is_active = 1', [$agentId]), 'id'));
            if ($routerIds) { $mine = array_values(array_intersect($mine, array_map('intval', $routerIds))); }
            if (!$mine) { return []; }
            $in = implode(',', $mine);
            $rows = Database::all("SELECT j.* FROM network_jobs j WHERE j.router_id IN ($in) AND j.status = 'queued' AND j.run_after <= NOW()
                AND (j.connection_id IS NULL OR NOT EXISTS (SELECT 1 FROM network_jobs x WHERE x.connection_id = j.connection_id AND x.status = 'leased'))
                ORDER BY j.priority, j.id LIMIT " . (int) ($max * 3) . ' FOR UPDATE');
            $out = []; $seenConn = [];
            foreach ($rows as $j) {
                if (count($out) >= $max) { break; }
                if ($j['connection_id'] && isset($seenConn[$j['connection_id']])) { continue; }
                $seenConn[$j['connection_id']] = true;
                $spec = self::specFor($j);
                if ($spec === null) { Database::update('network_jobs', ['status' => 'cancelled', 'last_error' => 'Connection no longer exists', 'finished_at' => date('Y-m-d H:i:s')], 'id = ?', [$j['id']]); continue; }
                if (($spec['desired'] ?? '') === 'skip') { Database::update('network_jobs', ['status' => 'cancelled', 'last_error' => 'Connection not installed yet', 'finished_at' => date('Y-m-d H:i:s')], 'id = ?', [$j['id']]); continue; }
                $token = bin2hex(random_bytes(16));
                Database::execute('UPDATE network_jobs SET status = \'leased\', attempts = attempts + 1, lease_token = ?, leased_by = ?, leased_until = DATE_ADD(NOW(), INTERVAL ? SECOND), spec_hash = ? WHERE id = ?', [$token, $agentId, $leaseSeconds, $spec['hash'] ?? null, $j['id']]);
                $out[] = ['id' => (int) $j['id'], 'lease_token' => $token, 'type' => $j['job_type'], 'router_id' => (int) $j['router_id'], 'attempt' => (int) $j['attempts'] + 1, 'max_attempts' => (int) $j['max_attempts'], 'lease_seconds' => $leaseSeconds, 'spec' => $spec];
            }
            return $out;
        });
    }

    private static function specFor(array $j): ?array
    {
        $payload = json_decode((string) $j['payload'], true) ?: [];
        switch ($j['job_type']) {
            case 'provision': case 'update_rate': case 'suspend': case 'reactivate': case 'remove':
                if ($j['connection_id']) { return ConnectionSpec::build((int) $j['connection_id']); }
                if ($j['job_type'] === 'remove' && !empty($payload['username'])) { // orphaned secret left behind by a rename / router move
                    return ['router_id' => (int) $j['router_id'], 'auth_type' => ($payload['auth_type'] ?? 'pppoe') === 'hotspot' ? 'hotspot' : 'pppoe', 'desired' => 'absent', 'username' => (string) $payload['username'], 'hash' => null];
                }
                return null;
            case 'disconnect_session':
                return ['username' => (string) ($payload['username'] ?? ''), 'auth_type' => ($payload['auth_type'] ?? 'pppoe') === 'hotspot' ? 'hotspot' : 'pppoe', 'desired' => 'kick', 'hash' => null];
            case 'sync_profiles':
                return ['profiles' => ConnectionSpec::profilesForRouter((int) $j['router_id']), 'desired' => 'profiles', 'hash' => null];
            default:
                return ['desired' => $j['job_type'], 'hash' => null];
        }
    }

    /** Jobs whose lease timed out go back to the queue (or dead-letter when out of attempts). */
    public static function reclaimExpired(): int
    {
        $n = Database::execute("UPDATE network_jobs SET status = IF(attempts >= max_attempts, 'dead', 'queued'), lease_token = NULL, leased_until = NULL, last_error = 'Lease expired (agent did not report back)', run_after = NOW(),
            finished_at = IF(attempts >= max_attempts, NOW(), NULL) WHERE status = 'leased' AND leased_until < NOW()");
        if ($n) {
            Database::execute("UPDATE connections c JOIN network_jobs j ON j.connection_id = c.id SET c.provision_state = 'failed' WHERE j.status = 'dead' AND j.finished_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE) AND c.provision_state = 'pending'");
        }
        return $n;
    }

    /** @return array{idempotent:bool,status:string} */
    public static function complete(array $agent, int $jobId, string $token, bool $ok, array $result, ?string $error, bool $permanent): array
    {
        return Database::transaction(function () use ($agent, $jobId, $token, $ok, $result, $error, $permanent) {
            $j = Database::one('SELECT * FROM network_jobs WHERE id = ? FOR UPDATE', [$jobId]);
            if (!$j || (int) $j['leased_by'] !== (int) $agent['id']) { throw new ApiException('Unknown job', 404); }
            if (in_array($j['status'], ['succeeded', 'dead', 'cancelled'], true)) { return ['idempotent' => true, 'status' => $j['status']]; }
            if ($j['status'] !== 'leased' || !$j['lease_token'] || !hash_equals((string) $j['lease_token'], $token)) { throw new ApiException('Lease expired or already reported', 409); }

            $now = date('Y-m-d H:i:s');
            if ($ok) {
                Database::update('network_jobs', ['status' => 'succeeded', 'result' => json_encode($result, JSON_UNESCAPED_UNICODE), 'last_error' => null, 'leased_until' => null, 'finished_at' => $now], 'id = ?', [$jobId]);
                self::onSuccess($j, $result);
                return ['idempotent' => false, 'status' => 'succeeded'];
            }
            $err = mb_substr((string) ($error ?: 'Unknown error'), 0, 500);
            if ($permanent || (int) $j['attempts'] >= (int) $j['max_attempts']) {
                Database::update('network_jobs', ['status' => 'dead', 'last_error' => $err, 'leased_until' => null, 'finished_at' => $now], 'id = ?', [$jobId]);
                self::onDead($j, $err);
                return ['idempotent' => false, 'status' => 'dead'];
            }
            $backoff = min(900, 30 * (2 ** ((int) $j['attempts'] - 1)));
            Database::execute("UPDATE network_jobs SET status = 'queued', last_error = ?, lease_token = NULL, leased_until = NULL, run_after = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE id = ?", [$err, $backoff, $jobId]);
            return ['idempotent' => false, 'status' => 'queued'];
        });
    }

    private static function onSuccess(array $j, array $result): void
    {
        if ($j['job_type'] === 'test_connection') {
            $v = (string) ($result['version'] ?? '');
            $major = preg_match('/^(\d+)\./', $v, $m) ? ($m[1] === '6' ? '6' : ($m[1] === '7' ? '7' : 'unknown')) : 'unknown';
            Database::execute("UPDATE routers SET integration_tested_at = NOW(), status = 'online', last_seen_at = NOW(), ros_version = IF(? = 'unknown', ros_version, ?) WHERE id = ?", [$major, $major, $j['router_id']]);
            AuditService::log('router.integration_tested', 'router', $j['router_id'], null, ['version' => $v, 'identity' => $result['identity'] ?? null], null);
            NotificationService::push(null, __('net.test_passed', ['r' => (string) Database::value('SELECT name FROM routers WHERE id = ?', [$j['router_id']])]), $v, '/routers/' . $j['router_id'], 'success');
            return;
        }
        if (in_array($j['job_type'], self::CONNECTION_TYPES, true) && $j['connection_id']) {
            $cur = ConnectionSpec::hash((int) $j['connection_id']);
            if ($cur !== null && $j['spec_hash'] && hash_equals((string) $j['spec_hash'], $cur)) {
                Database::execute("UPDATE connections SET provision_state = 'synced', last_synced_at = NOW() WHERE id = ?", [$j['connection_id']]);
            } elseif ($cur !== null) {
                Database::execute("UPDATE connections SET provision_state = 'pending' WHERE id = ?", [$j['connection_id']]); // changed while the job ran
            }
            if (in_array($j['job_type'], ['suspend', 'remove'], true)) { Database::execute('DELETE FROM active_sessions WHERE connection_id = ?', [$j['connection_id']]); }
        }
    }

    private static function onDead(array $j, string $err): void
    {
        if ($j['connection_id']) { Database::execute("UPDATE connections SET provision_state = 'failed' WHERE id = ?", [$j['connection_id']]); }
        $rname = (string) Database::value('SELECT name FROM routers WHERE id = ?', [$j['router_id']]);
        NotificationService::push(null, __('net.job_dead', ['id' => $j['id'], 't' => $j['job_type'], 'r' => $rname]), $err, '/network', 'danger');
        AuditService::log('network.job.dead', 'network_job', $j['id'], null, ['type' => $j['job_type'], 'error' => $err], null);
    }

    /** Manual retry of a dead/failed/cancelled job (creates a fresh attempt budget). */
    public static function retry(int $jobId): void
    {
        $n = Database::execute("UPDATE network_jobs SET status = 'queued', attempts = 0, last_error = NULL, lease_token = NULL, leased_until = NULL, run_after = NOW(), finished_at = NULL WHERE id = ? AND status IN ('dead','cancelled','failed')", [$jobId]);
        if (!$n) { throw new \DomainException(__('net.cannot_retry')); }
        AuditService::log('network.job.retry', 'network_job', $jobId);
    }

    public static function cancel(int $jobId): void
    {
        $n = Database::execute("UPDATE network_jobs SET status = 'cancelled', finished_at = NOW(), last_error = 'Cancelled by operator' WHERE id = ? AND status = 'queued'", [$jobId]);
        if (!$n) { throw new \DomainException(__('net.cannot_cancel')); }
        AuditService::log('network.job.cancel', 'network_job', $jobId);
    }

    public static function stats(): array
    {
        return array_column(Database::all('SELECT status, COUNT(*) n FROM network_jobs GROUP BY status'), 'n', 'status');
    }

    public static function recentForRouter(int $routerId, int $limit = 10): array
    {
        return Database::all('SELECT id, job_type, status, attempts, last_error, created_at, finished_at FROM network_jobs WHERE router_id = ? ORDER BY id DESC LIMIT ' . (int) $limit, [$routerId]);
    }
}
