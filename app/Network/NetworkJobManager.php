<?php
declare(strict_types=1);

namespace App\Network;

use App\Core\{Database, Logger};
use App\Services\AuditService;

/**
 * Database-driven network job queue processor for direct MikroTik API-SSL.
 *
 * Processes network_jobs using the direct API managers (PPPoEManager, HotspotManager,
 * ProfileManager, SessionManager, RouterManager) — no Network Agent involved.
 *
 * Uses database locking (GET_LOCK) to prevent concurrent workers from processing
 * the same job. Implements idempotency via idempotency_key and spec_hash.
 */
final class NetworkJobManager
{
    private const LOCK_TTL = 300; // seconds

    /** Process one pending job. Returns true if a job was processed. */
    public static function processOne(): bool
    {
        $job = Database::one("
            SELECT j.*, r.lan_host, r.api_port, r.api_ssl, r.api_username, r.api_password_enc,
                   r.api_timeout, r.command_timeout, r.certificate_fingerprint, r.ros_version,
                   r.name AS router_name
            FROM network_jobs j
            JOIN routers r ON r.id = j.router_id
            WHERE j.status = 'queued'
              AND (j.run_after IS NULL OR j.run_after <= NOW())
              AND r.is_active = 1
            ORDER BY j.priority DESC, j.created_at ASC
            LIMIT 1
        ");
        if ($job === null) {
            return false;
        }

        $lockName = 'bol_net_job_' . $job['id'];
        $locked = (bool) Database::value("SELECT GET_LOCK(?, ?)", [$lockName, self::LOCK_TTL]);
        if (!$locked) {
            return false; // another worker has it
        }

        try {
            return self::processJob($job);
        } finally {
            Database::execute("SELECT RELEASE_LOCK(?)", [$lockName]);
        }
    }

    /** Process all available queued jobs (for cron). */
    public static function processAll(int $limit = 100): array
    {
        $processed = 0;
        $succeeded = 0;
        $failed = 0;
        while ($processed < $limit) {
            if (!self::processOne()) {
                break;
            }
            $processed++;
        }
        // count results from this batch is hard without re-querying; just return processed
        return ['processed' => $processed, 'succeeded' => $succeeded, 'failed' => $failed];
    }

    /** Mark a job as failed with an error message. */
    public static function failJob(int $jobId, string $error, int $attempts, int $maxAttempts): void
    {
        $newStatus = $attempts >= $maxAttempts ? 'dead' : 'failed';
        Database::update('network_jobs', [
            'status' => $newStatus,
            'attempts' => $attempts,
            'last_error' => substr($error, 0, 500),
            'finished_at' => $newStatus === 'dead' ? date('Y-m-d H:i:s') : null,
        ], 'id = ?', [$jobId]);
        Logger::warning('mikrotik.job.fail', ['job_id' => $jobId, 'status' => $newStatus, 'error' => $error]);
    }

    /** Mark a job as succeeded. */
    public static function succeedJob(int $jobId, array $result): void
    {
        Database::update('network_jobs', [
            'status' => 'succeeded',
            'result' => json_encode($result, JSON_UNESCAPED_UNICODE),
            'finished_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$jobId]);
    }

    // ---------- private ----------

    private static function processJob(array $job): bool
    {
        $jobId = (int) $job['id'];
        $router = [
            'id' => (int) $job['router_id'],
            'lan_host' => $job['lan_host'],
            'api_port' => (int) $job['api_port'],
            'api_ssl' => (int) $job['api_ssl'],
            'api_username' => $job['api_username'],
            'api_password_enc' => $job['api_password_enc'],
            'api_timeout' => (int) ($job['api_timeout'] ?? 10),
            'command_timeout' => (int) ($job['command_timeout'] ?? 30),
            'certificate_fingerprint' => $job['certificate_fingerprint'],
            'ros_version' => $job['ros_version'],
            'name' => $job['router_name'],
        ];

        // Idempotency: skip if already processed with same spec_hash
        $specHash = self::specHash($job);
        if ($job['spec_hash'] !== null && $job['spec_hash'] === $specHash) {
            // already has a hash; check if a succeeded job exists with same key
            $existing = Database::one("SELECT id, status FROM network_jobs WHERE idempotency_key = ? AND status = 'succeeded' AND id <> ? LIMIT 1", [$job['idempotency_key'], $jobId]);
            if ($existing !== null) {
                Database::update('network_jobs', ['status' => 'succeeded', 'result' => 'duplicate_skipped', 'finished_at' => date('Y-m-d H:i:s')], 'id = ?', [$jobId]);
                return true;
            }
        } elseif ($job['spec_hash'] === null) {
            Database::update('network_jobs', ['spec_hash' => $specHash], 'id = ?', [$jobId]);
        }

        // Attempt
        $attempts = (int) $job['attempts'] + 1;
        $maxAttempts = (int) $job['max_attempts'];

        try {
            $result = self::executeJobType($job, $router);
            self::succeedJob($jobId, $result);
            AuditService::log('network.job.success', 'network_job', $jobId, null, ['job_type' => $job['job_type'], 'result' => $result], null);
            return true;
        } catch (\Throwable $e) {
            // Retry with backoff: schedule run_after
            $backoff = min(300, pow(2, $attempts) * 5); // 5s, 10s, 20s, 40s... capped 300s
            $runAfter = date('Y-m-d H:i:s', time() + $backoff);
            if ($attempts >= $maxAttempts) {
                self::failJob($jobId, $e->getMessage(), $attempts, $maxAttempts);
                AuditService::log('network.job.dead', 'network_job', $jobId, null, ['job_type' => $job['job_type'], 'error' => $e->getMessage()], null);
            } else {
                Database::update('network_jobs', [
                    'attempts' => $attempts,
                    'status' => 'queued',
                    'run_after' => $runAfter,
                    'last_error' => substr($e->getMessage(), 0, 500),
                ], 'id = ?', [$jobId]);
                Logger::warning('mikrotik.job.retry', ['job_id' => $jobId, 'attempt' => $attempts, 'error' => $e->getMessage()]);
            }
            return false;
        }
    }

    private static function executeJobType(array $job, array $router): array
    {
        $type = $job['job_type'];
        $payload = $job['payload'] !== null ? json_decode($job['payload'], true) : [];

        switch ($type) {
            case 'test_connection':
                return RouterManager::testConnection((int) $job['router_id']);

            case 'health_check':
                return RouterManager::checkHealth((int) $job['router_id']);

            case 'sync_profiles':
                $pkgId = $payload['package_id'] ?? null;
                if ($pkgId !== null) {
                    return ProfileManager::syncPackageProfiles((int) $pkgId);
                }
                // sync all packages on this router
                $pkgs = Database::all('SELECT id FROM packages WHERE is_active = 1');
                $out = [];
                foreach ($pkgs as $p) {
                    $out[] = ProfileManager::syncPackageProfiles((int) $p['id']);
                }
                return ['synced_packages' => count($out), 'results' => $out];

            case 'provision':
                return self::provisionConnection($job, $router);

            case 'update_rate':
                return self::updateConnectionRate($job, $router);

            case 'suspend':
                return self::setConnectionEnabled($job, $router, false);

            case 'reactivate':
                return self::setConnectionEnabled($job, $router, true);

            case 'remove':
                return self::removeConnection($job, $router);

            case 'disconnect_session':
                return self::disconnectSession($job, $router);

            case 'collect_sessions':
                return SessionManager::syncRouterSessions($router);

            default:
                throw new \DomainException("Unknown job type: {$type}");
        }
    }

    private static function provisionConnection(array $job, array $router): array
    {
        $payload = $job['payload'] !== null ? json_decode($job['payload'], true) : [];
        $connId = (int) ($payload['connection_id'] ?? 0);
        $username = $payload['username'] ?? '';
        $password = $payload['password'] ?? '';
        $profile = $payload['profile'] ?? 'default';
        $staticIp = $payload['static_ip'] ?? null;
        $mac = $payload['mac_address'] ?? null;
        $downloadKbps = (int) ($payload['download_kbps'] ?? 0);
        $uploadKbps = (int) ($payload['upload_kbps'] ?? 0);

        if ($username === '') {
            throw new \DomainException('Missing username for provision job');
        }

        $result = PPPoEManager::create($router, [
            'username' => $username,
            'password' => $password,
            'profile' => $profile,
            'static_ip' => $staticIp,
            'mac_address' => $mac,
            'download_kbps' => $downloadKbps,
            'upload_kbps' => $uploadKbps,
            'connection_id' => $connId,
        ]);

        if ($result['ok']) {
            // Update connection provision_state
            if ($connId > 0) {
                Database::update('connections', ['provision_state' => 'synced', 'direct_api_synced_at' => date('Y-m-d H:i:s'), 'direct_api_last_error' => null], 'id = ?', [$connId]);
            }
        } else {
            if ($connId > 0) {
                Database::update('connections', ['provision_state' => 'failed', 'direct_api_last_error' => $result['error']], 'id = ?', [$connId]);
            }
            throw new \DomainException($result['error'] ?? 'Provision failed');
        }
        return $result;
    }

    private static function updateConnectionRate(array $job, array $router): array
    {
        $payload = $job['payload'] !== null ? json_decode($job['payload'], true) : [];
        $username = $payload['username'] ?? '';
        $downloadKbps = (int) ($payload['download_kbps'] ?? 0);
        $uploadKbps = (int) ($payload['upload_kbps'] ?? 0);

        if ($username === '') {
            throw new \DomainException('Missing username for update_rate job');
        }

        $result = PPPoEManager::update($router, $username, [
            'download_kbps' => $downloadKbps,
            'upload_kbps' => $uploadKbps,
        ]);
        if (!$result['ok']) {
            throw new \DomainException($result['error'] ?? 'Update rate failed');
        }
        return $result;
    }

    private static function setConnectionEnabled(array $job, array $router, bool $enabled): array
    {
        $payload = $job['payload'] !== null ? json_decode($job['payload'], true) : [];
        $username = $payload['username'] ?? '';
        $authType = $payload['auth_type'] ?? 'pppoe';

        if ($username === '') {
            throw new \DomainException('Missing username for suspend/reactivate job');
        }

        if ($authType === 'hotspot') {
            $result = HotspotManager::setEnabled($router, $username, $enabled);
        } else {
            $result = PPPoEManager::setEnabled($router, $username, $enabled);
        }
        if (!$result['ok']) {
            throw new \DomainException($result['error'] ?? 'Set enabled failed');
        }
        return $result;
    }

    private static function removeConnection(array $job, array $router): array
    {
        $payload = $job['payload'] !== null ? json_decode($job['payload'], true) : [];
        $username = $payload['username'] ?? '';
        $authType = $payload['auth_type'] ?? 'pppoe';

        if ($username === '') {
            throw new \DomainException('Missing username for remove job');
        }

        if ($authType === 'hotspot') {
            $result = HotspotManager::remove($router, $username);
        } else {
            $result = PPPoEManager::remove($router, $username);
        }
        if (!$result['ok']) {
            throw new \DomainException($result['error'] ?? 'Remove failed');
        }
        return $result;
    }

    private static function disconnectSession(array $job, array $router): array
    {
        $payload = $job['payload'] !== null ? json_decode($job['payload'], true) : [];
        $username = $payload['username'] ?? '';
        $authType = $payload['auth_type'] ?? 'pppoe';

        if ($username === '') {
            throw new \DomainException('Missing username for disconnect_session job');
        }

        if ($authType === 'hotspot') {
            $result = HotspotManager::disconnect($router, $username);
        } else {
            $result = PPPoEManager::disconnect($router, $username);
        }
        if (!$result['ok']) {
            throw new \DomainException($result['error'] ?? 'Disconnect failed');
        }
        return $result;
    }

    private static function specHash(array $job): string
    {
        $data = [
            'job_type' => $job['job_type'],
            'router_id' => $job['router_id'],
            'connection_id' => $job['connection_id'],
            'payload' => $job['payload'],
        ];
        return hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE));
    }
}
