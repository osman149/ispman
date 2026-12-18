<?php
declare(strict_types=1);

namespace App\Network;

use App\Core\{Database, Logger};
use App\Services\AuditService;

/**
 * High-level router lifecycle management for direct API-SSL connections.
 *
 * Handles add/edit/delete/enable/disable/test-connection and health monitoring
 * without any Network Agent. Stores encrypted API credentials in the routers table.
 */
final class RouterManager
{
    /** Create a router record (direct API mode). */
    public static function create(array $d, int $userId): int
    {
        return (int) Database::transaction(function () use ($d, $userId) {
            $id = Database::insert('routers', [
                'name'               => $d['name'],
                'lan_host'           => $d['lan_host'],
                'api_port'           => (int) ($d['api_port'] ?? 8729),
                'api_ssl'            => isset($d['api_ssl']) ? 1 : 0,
                'api_timeout'        => (int) ($d['api_timeout'] ?? 10),
                'command_timeout'    => (int) ($d['command_timeout'] ?? 30),
                'ros_version'        => $d['ros_version'] ?? 'unknown',
                'credential_mode'    => 'stored_encrypted',
                'api_username'       => $d['api_username'] ?? null,
                'api_password_enc'   => $d['api_password'] ?? null,
                'certificate_fingerprint' => $d['certificate_fingerprint'] ?? null,
                'direct_api_enabled' => isset($d['direct_api_enabled']) ? 1 : 0,
                'location'           => $d['location'] ?? null,
                'supports_pppoe'     => isset($d['supports_pppoe']) ? 1 : 0,
                'supports_hotspot'   => isset($d['supports_hotspot']) ? 1 : 0,
                'status'             => 'unknown',
                'integration_tested_at' => null,
                'auto_ops_enabled'   => 0,
                'is_active'          => 1,
                'created_by'         => $userId,
            ]);
            AuditService::log('router.create', 'router', $id, null, $d, $userId);
            Logger::info('mikrotik.router.create', ['router_id' => $id, 'name' => $d['name'], 'host' => $d['lan_host']]);
            return $id;
        });
    }

    /** Update a router record. Never returns the password in plaintext. */
    public static function update(int $id, array $d, ?string $newPassword, int $userId): void
    {
        Database::transaction(function () use ($id, $d, $newPassword, $userId) {
            $old = self::find($id) ?? [];
            $fields = [
                'name'               => $d['name'] ?? $old['name'],
                'lan_host'           => $d['lan_host'] ?? $old['lan_host'],
                'api_port'           => (int) ($d['api_port'] ?? ($old['api_port'] ?? 8729)),
                'api_ssl'            => isset($d['api_ssl']) ? 1 : (int) ($old['api_ssl'] ?? 0),
                'api_timeout'        => (int) ($d['api_timeout'] ?? ($old['api_timeout'] ?? 10)),
                'command_timeout'    => (int) ($d['command_timeout'] ?? ($old['api_timeout'] ?? 30)),
                'ros_version'        => $d['ros_version'] ?? ($old['ros_version'] ?? 'unknown'),
                'location'           => $d['location'] ?? ($old['location'] ?? null),
                'supports_pppoe'     => isset($d['supports_pppoe']) ? 1 : (int) ($old['supports_pppoe'] ?? 0),
                'supports_hotspot'   => isset($d['supports_hotspot']) ? 1 : (int) ($old['supports_hotspot'] ?? 0),
                'direct_api_enabled' => isset($d['direct_api_enabled']) ? 1 : (int) ($old['direct_api_enabled'] ?? 0),
                'certificate_fingerprint' => $d['certificate_fingerprint'] ?? ($old['certificate_fingerprint'] ?? null),
            ];
            if ($newPassword !== null && $newPassword !== '') {
                $fields['api_password_enc'] = $newPassword;
                $fields['api_username'] = $d['api_username'] ?? ($old['api_username'] ?? null);
            }
            if (isset($d['api_username'])) {
                $fields['api_username'] = $d['api_username'];
            }
            Database::update('routers', $fields, 'id = ?', [$id]);

            // Reset integration_tested_at if host/port/credentials changed
            $changed = ($fields['lan_host'] !== ($old['lan_host'] ?? null))
                || ($fields['api_port'] !== ($old['api_port'] ?? 8729))
                || ($fields['api_ssl'] !== (int) ($old['api_ssl'] ?? 0))
                || ($fields['api_username'] !== ($old['api_username'] ?? null))
                || isset($fields['api_password_enc']);
            if ($changed) {
                Database::update('routers', ['integration_tested_at' => null, 'direct_api_error' => null, 'status' => 'unknown'], 'id = ?', [$id]);
            }

            AuditService::log('router.update', 'router', $id, $old, $d, $userId);
            Logger::info('mikrotik.router.update', ['router_id' => $id, 'name' => $d['name'] ?? $old['name']]);
        });
    }

    /** Delete a router after confirming no active connections depend on it. */
    public static function delete(int $id, int $userId): void
    {
        Database::transaction(function () use ($id, $userId) {
            $router = self::find($id) ?? \App\Core\Response::abort(404);
            $connCount = (int) Database::value('SELECT COUNT(*) FROM connections WHERE router_id = ?', [$id]);
            if ($connCount > 0) {
                throw new \DomainException("Cannot delete router: {$connCount} connection(s) still assigned. Reassign or delete them first.");
            }
            Database::delete('routers', 'id = ?', [$id]);
            AuditService::log('router.delete', 'router', $id, $router, null, $userId);
            Logger::info('mikrotik.router.delete', ['router_id' => $id, 'name' => $router['name']]);
        });
    }

    /** Enable or disable a router for direct API operations. */
    public static function toggle(int $id, bool $enable, int $userId): void
    {
        Database::update('routers', ['is_active' => $enable ? 1 : 0, 'direct_api_error' => null], 'id = ?', [$id]);
        AuditService::log('router.toggle', 'router', $id, ['is_active' => !$enable], ['is_active' => $enable], $userId);
    }

    /** Find a router by ID. Returns null if not found. Never exposes password in plaintext. */
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM routers WHERE id = ?', [$id]);
    }

    /** List all routers with connection counts. */
    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT r.*, a.name AS agent_name,
            (SELECT COUNT(*) FROM connections c WHERE c.router_id = r.id AND c.status = \'active\') AS active_connections
            FROM routers r LEFT JOIN agents a ON a.id = r.agent_id';
        if ($onlyActive) {
            $sql .= ' WHERE r.is_active = 1';
        }
        $sql .= ' ORDER BY r.name';
        return Database::all($sql);
    }

    /** Test direct API-SSL connection to a router. Returns ['ok'=>bool, 'ros_version'=>string|null, 'error'=>string|null]. */
    public static function testConnection(int $id): array
    {
        $router = self::find($id) ?? \App\Core\Response::abort(404);
        try {
            $conn = self::openConnection($router);
            $conn->login();
            // Fetch identity to verify ROS version
            $adapter = self::adapterFor($router['ros_version'] ?? 'unknown');
            $res = $conn->command($adapter::systemIdentity());
            $version = $router['ros_version'];
            foreach ($res as $r) {
                if (isset($r['attrs']['version'])) {
                    $version = $r['attrs']['version'];
                    break;
                }
            }
            $conn->logout();

            Database::update('routers', [
                'integration_tested_at' => date('Y-m-d H:i:s'),
                'direct_api_error'      => null,
                'status'                => 'online',
                'ros_version'           => $version,
            ], 'id = ?', [$id]);

            Logger::info('mikrotik.router.test.ok', ['router_id' => $id, 'host' => $router['lan_host'], 'ros' => $version]);
            return ['ok' => true, 'ros_version' => $version, 'error' => null];
        } catch (\Throwable $e) {
            Database::update('routers', [
                'status'             => 'offline',
                'direct_api_error'   => $e->getMessage(),
            ], 'id = ?', [$id]);
            Logger::warning('mikrotik.router.test.fail', ['router_id' => $id, 'host' => $router['lan_host'], 'error' => $e->getMessage()]);
            return ['ok' => false, 'ros_version' => null, 'error' => $e->getMessage()];
        }
    }

    /** Check router health via direct API (CPU, memory, uptime, interfaces). */
    public static function checkHealth(int $id): array
    {
        $router = self::find($id) ?? \App\Core\Response::abort(404);
        try {
            $conn = self::openConnection($router);
            $conn->login();
            $adapter = self::adapterFor($router['ros_version'] ?? 'unknown');

            $resource = $conn->command($adapter::systemResource());
            $health = $conn->command($adapter::systemHealth());

            $cpu = null; $mem = null; $uptime = null;
            foreach ($resource as $r) {
                $a = $r['attrs'];
                $cpu = $a['cpu-load'] ?? $cpu;
                $mem = $a['free-memory'] ?? $mem;
                $uptime = $a['uptime'] ?? $uptime;
            }
            $temp = null;
            foreach ($health as $r) {
                $a = $r['attrs'];
                $temp = $a['temperature'] ?? $temp;
            }

            // Record health log
            Database::insert('router_health_logs', [
                'router_id'        => $id,
                'cpu_load'         => $cpu !== null ? (int) floatval($cpu) : null,
                'free_memory_mb'   => $mem !== null ? (int) (floatval($mem) / 1024 / 1024) : null,
                'uptime_seconds'   => $uptime !== null ? RouterOSv6Adapter::rosTimeToSeconds($uptime) : null,
                'active_pppoe'     => null,
                'active_hotspot'   => null,
                'temperature_c'    => $temp !== null ? (int) floatval($temp) : null,
                'reachable'        => 1,
                'recorded_at'      => date('Y-m-d H:i:s'),
            ]);
            Database::update('routers', [
                'status' => 'online',
                'last_seen_at' => date('Y-m-d H:i:s'),
                'direct_api_error' => null,
            ], 'id = ?', [$id]);

            $conn->logout();

            Logger::info('mikrotik.router.health.ok', ['router_id' => $id]);
            return [
                'ok' => true,
                'cpu_load' => $cpu,
                'free_memory_mb' => $mem,
                'uptime' => $uptime,
                'temperature' => $temp,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            Database::update('routers', [
                'status' => 'offline',
                'direct_api_error' => $e->getMessage(),
                'last_seen_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [$id]);
            Logger::warning('mikrotik.router.health.fail', ['router_id' => $id, 'error' => $e->getMessage()]);
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** Open a direct API-SSL connection to a router (not logged in yet). */
    private static function openConnection(array $router): RouterConnection
    {
        $transport = new ApiSslTransport(
            $router['lan_host'],
            (int) ($router['api_port'] ?? 8729),
            (int) ($router['api_timeout'] ?? 10),
            (int) ($router['command_timeout'] ?? 30),
            $router['certificate_fingerprint'] ?? null
        );
        return new RouterConnection($transport, $router['api_username'] ?? '', $router['api_password_enc'] ?? '');
    }

    private static function adapterFor(string $rosVersion): string
    {
        return str_starts_with($rosVersion, '6') ? RouterOSv6Adapter::class : RouterOSv7Adapter::class;
    }

    /** Get direct-API-enabled routers that have been integration-tested. */
    public static function getOperationalRouters(): array
    {
        return Database::all('SELECT * FROM routers WHERE is_active = 1 AND direct_api_enabled = 1 AND integration_tested_at IS NOT NULL ORDER BY name');
    }
}
