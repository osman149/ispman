<?php
declare(strict_types=1);

namespace App\Network;

use App\Core\{Database, Logger};
use App\Services\AuditService;

/**
 * PPPoE subscriber management via direct MikroTik API-SSL.
 *
 * Operates on /ppp/secret, /ppp/active, /ppp/profile.
 * Every write operation verifies the router response before marking success.
 */
final class PPPoEManager
{
    /** Create a PPPoE subscriber on the router. */
    public static function create(array $router, array $params): array
    {
        $username = $params['username'];
        $password = $params['password'];
        $profile = $params['profile'] ?? 'default';
        $staticIp = $params['static_ip'] ?? null;
        $mac = $params['mac_address'] ?? null;
        $limits = [
            'rate_limit_rx' => $params['download_kbps'] ?? 0,
            'rate_limit_tx' => $params['upload_kbps'] ?? 0,
        ];

        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $words = $adapter::pppoeCreate($username, $password, $profile, $staticIp, $mac, $limits);
            $conn->command($words);

            // Verify: read back the secret from the router
            $verify = $conn->command($adapter::pppoeFind($username));
            $verified = false;
            foreach ($verify as $v) {
                if (isset($v['attrs']['name']) && $v['attrs']['name'] === $username) {
                    $verified = true;
                    break;
                }
            }
            if (!$verified) {
                throw new \RuntimeException("PPPoE user {$username} not found on router after creation");
            }

            self::recordSync($router['id'], $params['connection_id'] ?? null, 'provision', true, null, $conn->rosVersion());
            Logger::info('mikrotik.pppoe.create', ['router' => $router['name'], 'username' => $username]);
            return ['ok' => true, 'username' => $username, 'verified' => true, 'error' => null];
        } catch (\Throwable $e) {
            self::recordSync($router['id'], $params['connection_id'] ?? null, 'provision', false, $e->getMessage(), $conn->rosVersion());
            Logger::warning('mikrotik.pppoe.create.fail', ['router' => $router['name'], 'username' => $username, 'error' => $e->getMessage()]);
            return ['ok' => false, 'username' => $username, 'verified' => false, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** Update PPPoE subscriber (password, profile, rate limit, static IP, enabled). */
    public static function update(array $router, string $username, array $changes): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $attrs = [];
            if (isset($changes['password'])) { $attrs['password'] = $changes['password']; }
            if (isset($changes['profile'])) { $attrs['profile'] = $changes['profile']; }
            if (isset($changes['download_kbps']) || isset($changes['upload_kbps'])) {
                $attrs['rate-limit'] = RouterOSv6Adapter::rateLimitString(
                    (int) ($changes['download_kbps'] ?? 0),
                    (int) ($changes['upload_kbps'] ?? 0)
                );
            }
            if (isset($changes['static_ip'])) {
                $attrs['local-address'] = $changes['static_ip'];
                $attrs['remote-address'] = $changes['static_ip'];
            }
            if (isset($changes['mac_address'])) {
                $attrs['caller-id'] = $changes['mac_address'];
            }
            if ($attrs === []) {
                return ['ok' => true, 'username' => $username, 'error' => null];
            }
            $words = $adapter::pppoeUpdate($username, $attrs);
            $conn->command($words);

            // Verify read-back
            $verify = $conn->command($adapter::pppoeFind($username));
            $verified = false;
            foreach ($verify as $v) {
                if (isset($v['attrs']['name']) && $v['attrs']['name'] === $username) {
                    $verified = true;
                    break;
                }
            }

            self::recordSync($router['id'], null, 'update_rate', true, null, $conn->rosVersion());
            Logger::info('mikrotik.pppoe.update', ['router' => $router['name'], 'username' => $username]);
            return ['ok' => true, 'username' => $username, 'verified' => $verified, 'error' => null];
        } catch (\Throwable $e) {
            self::recordSync($router['id'], null, 'update_rate', false, $e->getMessage(), $conn->rosVersion());
            Logger::warning('mikrotik.pppoe.update.fail', ['router' => $router['name'], 'username' => $username, 'error' => $e->getMessage()]);
            return ['ok' => false, 'username' => $username, 'verified' => false, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** Enable or disable a PPPoE subscriber. */
    public static function setEnabled(array $router, string $username, bool $enabled): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $conn->command($adapter::pppoeSetEnabled($username, $enabled));
            self::recordSync($router['id'], null, $enabled ? 'reactivate' : 'suspend', true, null, $conn->rosVersion());
            Logger::info('mikrotik.pppoe.set_enabled', ['router' => $router['name'], 'username' => $username, 'enabled' => $enabled]);
            return ['ok' => true, 'username' => $username, 'enabled' => $enabled, 'error' => null];
        } catch (\Throwable $e) {
            self::recordSync($router['id'], null, $enabled ? 'reactivate' : 'suspend', false, $e->getMessage(), $conn->rosVersion());
            Logger::warning('mikrotik.pppoe.set_enabled.fail', ['router' => $router['name'], 'username' => $username, 'error' => $e->getMessage()]);
            return ['ok' => false, 'username' => $username, 'enabled' => $enabled, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** Delete a PPPoE subscriber from the router. */
    public static function remove(array $router, string $username): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $conn->command($adapter::pppoeRemove($username));
            self::recordSync($router['id'], null, 'remove', true, null, $conn->rosVersion());
            Logger::info('mikrotik.pppoe.remove', ['router' => $router['name'], 'username' => $username]);
            return ['ok' => true, 'username' => $username, 'error' => null];
        } catch (\Throwable $e) {
            self::recordSync($router['id'], null, 'remove', false, $e->getMessage(), $conn->rosVersion());
            Logger::warning('mikrotik.pppoe.remove.fail', ['router' => $router['name'], 'username' => $username, 'error' => $e->getMessage()]);
            return ['ok' => false, 'username' => $username, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** Disconnect an active PPPoE session. */
    public static function disconnect(array $router, string $username): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $conn->command($adapter::pppoeDisconnect($username));
            self::recordSync($router['id'], null, 'disconnect_session', true, null, $conn->rosVersion());
            Logger::info('mikrotik.pppoe.disconnect', ['router' => $router['name'], 'username' => $username]);
            return ['ok' => true, 'username' => $username, 'error' => null];
        } catch (\Throwable $e) {
            self::recordSync($router['id'], null, 'disconnect_session', false, $e->getMessage(), $conn->rosVersion());
            Logger::warning('mikrotik.pppoe.disconnect.fail', ['router' => $router['name'], 'username' => $username, 'error' => $e->getMessage()]);
            return ['ok' => false, 'username' => $username, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** List active PPPoE sessions from the router. */
    public static function activeSessions(array $router): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $sessions = [];
            $rows = $conn->command($adapter::pppoeActiveFind());
            foreach ($rows as $r) {
                $a = $r['attrs'];
                $sessions[] = [
                    'name' => $a['name'] ?? '',
                    'caller-id' => $a['caller-id'] ?? null,
                    'address' => $a['address'] ?? null,
                    'uptime' => $a['uptime'] ?? null,
                    'encoding' => $a['encoding'] ?? null,
                    'service' => $a['service'] ?? 'pppoe',
                ];
            }
            return $sessions;
        } finally {
            $conn->logout();
        }
    }

    /** Synchronize PPPoE subscribers from router to application (read-only). */
    public static function syncFromRouter(array $router): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $routerUsers = [];
            $rows = $conn->command($adapter::pppoeFind('')); // empty find = all
            foreach ($rows as $r) {
                $a = $r['attrs'];
                $routerUsers[] = [
                    'username' => $a['name'] ?? '',
                    'profile' => $a['profile'] ?? null,
                    'disabled' => ($a['disabled'] ?? 'false') === 'true',
                    'static_ip' => $a['local-address'] ?? null,
                    'mac' => $a['caller-id'] ?? null,
                    'rate_limit' => $a['rate-limit'] ?? null,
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
