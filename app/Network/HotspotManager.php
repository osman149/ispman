<?php
declare(strict_types=1);

namespace App\Network;

use App\Core\{Database, Logger};

/**
 * Hotspot subscriber management via direct MikroTik API-SSL.
 *
 * Operates on /ip/hotspot/user, /ip/hotspot/user/profile, /ip/hotspot/active.
 */
final class HotspotManager
{
    /** Create a hotspot user on the router. */
    public static function create(array $router, array $params): array
    {
        $username = $params['username'];
        $password = $params['password'];
        $profile = $params['profile'] ?? 'default';
        $limits = [
            'uptime_limit_seconds' => $params['uptime_limit_seconds'] ?? 0,
            'data_limit_mb' => $params['data_limit_mb'] ?? 0,
        ];

        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $words = $adapter::hotspotCreate($username, $password, $profile, $limits);
            $conn->command($words);

            // Verify
            $verify = $conn->command($adapter::hotspotFind($username));
            $verified = false;
            foreach ($verify as $v) {
                if (isset($v['attrs']['name']) && $v['attrs']['name'] === $username) {
                    $verified = true;
                    break;
                }
            }
            if (!$verified) {
                throw new \RuntimeException("Hotspot user {$username} not found on router after creation");
            }

            self::recordSync($router['id'], $params['connection_id'] ?? null, 'provision', true, null, $conn->rosVersion());
            Logger::info('mikrotik.hotspot.create', ['router' => $router['name'], 'username' => $username]);
            return ['ok' => true, 'username' => $username, 'verified' => true, 'error' => null];
        } catch (\Throwable $e) {
            self::recordSync($router['id'], $params['connection_id'] ?? null, 'provision', false, $e->getMessage(), $conn->rosVersion());
            Logger::warning('mikrotik.hotspot.create.fail', ['router' => $router['name'], 'username' => $username, 'error' => $e->getMessage()]);
            return ['ok' => false, 'username' => $username, 'verified' => false, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** Update hotspot user (password, profile, limits, enabled). */
    public static function update(array $router, string $username, array $changes): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $attrs = [];
            if (isset($changes['password'])) { $attrs['password'] = $changes['password']; }
            if (isset($changes['profile'])) { $attrs['profile'] = $changes['profile']; }
            if (isset($changes['uptime_limit_seconds'])) {
                $attrs['uptime-limit'] = RouterOSv6Adapter::secondsToRosTime((int) $changes['uptime_limit_seconds']);
            }
            if (isset($changes['data_limit_mb'])) {
                $attrs['limit-bytes-total'] = (string) ((int) $changes['data_limit_mb'] * 1024 * 1024);
            }
            if ($attrs === []) {
                return ['ok' => true, 'username' => $username, 'error' => null];
            }
            $conn->command($adapter::hotspotUpdate($username, $attrs));

            self::recordSync($router['id'], null, 'update_rate', true, null, $conn->rosVersion());
            Logger::info('mikrotik.hotspot.update', ['router' => $router['name'], 'username' => $username]);
            return ['ok' => true, 'username' => $username, 'error' => null];
        } catch (\Throwable $e) {
            self::recordSync($router['id'], null, 'update_rate', false, $e->getMessage(), $conn->rosVersion());
            Logger::warning('mikrotik.hotspot.update.fail', ['router' => $router['name'], 'username' => $username, 'error' => $e->getMessage()]);
            return ['ok' => false, 'username' => $username, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** Enable or disable a hotspot user. */
    public static function setEnabled(array $router, string $username, bool $enabled): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $conn->command($adapter::hotspotSetEnabled($username, $enabled));
            self::recordSync($router['id'], null, $enabled ? 'reactivate' : 'suspend', true, null, $conn->rosVersion());
            Logger::info('mikrotik.hotspot.set_enabled', ['router' => $router['name'], 'username' => $username, 'enabled' => $enabled]);
            return ['ok' => true, 'username' => $username, 'enabled' => $enabled, 'error' => null];
        } catch (\Throwable $e) {
            self::recordSync($router['id'], null, $enabled ? 'reactivate' : 'suspend', false, $e->getMessage(), $conn->rosVersion());
            Logger::warning('mikrotik.hotspot.set_enabled.fail', ['router' => $router['name'], 'username' => $username, 'error' => $e->getMessage()]);
            return ['ok' => false, 'username' => $username, 'enabled' => $enabled, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** Remove a hotspot user from the router. */
    public static function remove(array $router, string $username): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $conn->command($adapter::hotspotRemove($username));
            self::recordSync($router['id'], null, 'remove', true, null, $conn->rosVersion());
            Logger::info('mikrotik.hotspot.remove', ['router' => $router['name'], 'username' => $username]);
            return ['ok' => true, 'username' => $username, 'error' => null];
        } catch (\Throwable $e) {
            self::recordSync($router['id'], null, 'remove', false, $e->getMessage(), $conn->rosVersion());
            Logger::warning('mikrotik.hotspot.remove.fail', ['router' => $router['name'], 'username' => $username, 'error' => $e->getMessage()]);
            return ['ok' => false, 'username' => $username, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** Disconnect an active hotspot session. */
    public static function disconnect(array $router, string $username): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $conn->command($adapter::hotspotDisconnect($username));
            self::recordSync($router['id'], null, 'disconnect_session', true, null, $conn->rosVersion());
            Logger::info('mikrotik.hotspot.disconnect', ['router' => $router['name'], 'username' => $username]);
            return ['ok' => true, 'username' => $username, 'error' => null];
        } catch (\Throwable $e) {
            self::recordSync($router['id'], null, 'disconnect_session', false, $e->getMessage(), $conn->rosVersion());
            Logger::warning('mikrotik.hotspot.disconnect.fail', ['router' => $router['name'], 'username' => $username, 'error' => $e->getMessage()]);
            return ['ok' => false, 'username' => $username, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** List active hotspot sessions from the router. */
    public static function activeSessions(array $router): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $sessions = [];
            $rows = $conn->command($adapter::hotspotActiveFind());
            foreach ($rows as $r) {
                $a = $r['attrs'];
                $sessions[] = [
                    'name' => $a['name'] ?? '',
                    'address' => $a['address'] ?? null,
                    'mac-address' => $a['mac-address'] ?? null,
                    'uptime' => $a['uptime'] ?? null,
                    'bytes-in' => $a['bytes-in'] ?? null,
                    'bytes-out' => $a['bytes-out'] ?? null,
                    'idle-time' => $a['idle-time'] ?? null,
                    'session-time-left' => $a['session-time-left'] ?? null,
                ];
            }
            return $sessions;
        } finally {
            $conn->logout();
        }
    }

    /** Synchronize hotspot users from router to application (read-only). */
    public static function syncFromRouter(array $router): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $routerUsers = [];
            $rows = $conn->command($adapter::hotspotFind(''));
            foreach ($rows as $r) {
                $a = $r['attrs'];
                $routerUsers[] = [
                    'username' => $a['name'] ?? '',
                    'profile' => $a['profile'] ?? null,
                    'disabled' => ($a['disabled'] ?? 'false') === 'true',
                    'uptime_limit' => $a['uptime-limit'] ?? null,
                    'limit-bytes-total' => $a['limit-bytes-total'] ?? null,
                ];
            }
            return ['ok' => true, 'users' => $routerUsers, 'error' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'users' => [], 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    // ---------- private ----------

    private static function adapterFor(array $router): string
    {
        $v = $router['ros_version'] ?? 'unknown';
        return str_starts_with($v, '6') ? RouterOSv6Adapter::class : RouterOSv7Adapter::class;
    }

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

    private static function recordSync(int $routerId, ?int $connectionId, string $operation, bool $success, ?string $error, ?string $rosVersion): void
    {
        Database::insert('network_sync_history', [
            'router_id' => $routerId,
            'connection_id' => $connectionId,
            'operation' => $operation,
            'payload' => null,
            'success' => $success ? 1 : 0,
            'error_message' => $error,
            'router_response' => null,
            'executed_by' => null,
            'executed_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
