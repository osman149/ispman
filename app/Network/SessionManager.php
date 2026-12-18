<?php
declare(strict_types=1);

namespace App\Network;

use App\Core\{Database, Logger};

/**
 * Session synchronization and monitoring via direct MikroTik API-SSL.
 *
 * Pulls active PPPoE/Hotspot sessions from routers and reconciles with
 * application records (active_sessions / session_history / network_sessions).
 */
final class SessionManager
{
    /** Sync active sessions from a router into the application. */
    public static function syncRouterSessions(array $router): array
    {
        $synced = 0;
        $errors = [];

        // PPPoE sessions
        if ((int) $router['supports_pppoe']) {
            try {
                $sessions = PPPoEManager::activeSessions($router);
                $synced += self::upsertSessions($router, $sessions, 'pppoe');
            } catch (\Throwable $e) {
                $errors[] = 'pppoe: ' . $e->getMessage();
            }
        }

        // Hotspot sessions
        if ((int) $router['supports_hotspot']) {
            try {
                $sessions = HotspotManager::activeSessions($router);
                $synced += self::upsertSessions($router, $sessions, 'hotspot');
            } catch (\Throwable $e) {
                $errors[] = 'hotspot: ' . $e->getMessage();
            }
        }

        // Move sessions not seen on router to history
        self::closeStaleSessions($router['id']);

        return ['synced' => $synced, 'errors' => $errors];
    }

    /** Sync sessions from all operational routers. */
    public static function syncAllRouters(): array
    {
        $routers = RouterManager::getOperationalRouters();
        $total = 0;
        $errors = [];
        foreach ($routers as $router) {
            $r = self::syncRouterSessions($router);
            $total += $r['synced'];
            foreach ($r['errors'] as $e) {
                $errors[] = $router['name'] . ': ' . $e;
            }
        }
        return ['synced' => $total, 'errors' => $errors, 'routers' => count($routers)];
    }

    /** Get reconciliation differences between application and router. */
    public static function reconcileRouter(array $router): array
    {
        $report = [
            'router' => $router['name'],
            'missing_on_router' => [],
            'extra_on_router' => [],
            'profile_mismatch' => [],
            'state_mismatch' => [],
        ];

        // Application connections for this router
        $appConns = Database::all('SELECT c.*, p.mikrotik_profile FROM connections c LEFT JOIN packages p ON p.id = c.package_id WHERE c.router_id = ?', [$router['id']]);
        $appByUser = [];
        foreach ($appConns as $c) {
            $appByUser[$c['username']] = $c;
        }

        // Router users (PPPoE + Hotspot)
        $routerUsers = [];
        if ((int) $router['supports_pppoe']) {
            try {
                $pppoe = PPPoEManager::syncFromRouter($router);
                if ($pppoe['ok']) {
                    foreach ($pppoe['users'] as $u) {
                        $routerUsers[$u['username']] = array_merge($u, ['auth_type' => 'pppoe']);
                    }
                }
            } catch (\Throwable $e) {
                $report['extra_on_router'][] = ['username' => 'pppoe_sync_error', 'reason' => $e->getMessage()];
            }
        }
        if ((int) $router['supports_hotspot']) {
            try {
                $hs = HotspotManager::syncFromRouter($router);
                if ($hs['ok']) {
                    foreach ($hs['users'] as $u) {
                        $routerUsers[$u['username']] = array_merge($u, ['auth_type' => 'hotspot']);
                    }
                }
            } catch (\Throwable $e) {
                $report['extra_on_router'][] = ['username' => 'hotspot_sync_error', 'reason' => $e->getMessage()];
            }
        }

        // App users missing on router
        foreach ($appByUser as $username => $conn) {
            if (!isset($routerUsers[$username])) {
                $report['missing_on_router'][] = [
                    'username' => $username,
                    'connection_id' => $conn['id'],
                    'customer_id' => $conn['customer_id'],
                    'profile' => $conn['mikrotik_profile'] ?? null,
                    'status' => $conn['status'],
                ];
            }
        }

        // Router users missing in app
        foreach ($routerUsers as $username => $ru) {
            if (!isset($appByUser[$username])) {
                $report['extra_on_router'][] = [
                    'username' => $username,
                    'profile' => $ru['profile'] ?? null,
                    'disabled' => $ru['disabled'] ?? false,
                    'auth_type' => $ru['auth_type'],
                ];
            }
        }

        // Profile mismatches and state mismatches for users in both
        foreach ($appByUser as $username => $conn) {
            if (!isset($routerUsers[$username])) {
                continue;
            }
            $ru = $routerUsers[$username];
            $appProfile = $conn['mikrotik_profile'] ?? null;
            $routerProfile = $ru['profile'] ?? null;
            if ($appProfile !== null && $routerProfile !== null && $appProfile !== $routerProfile) {
                $report['profile_mismatch'][] = [
                    'username' => $username,
                    'app_profile' => $appProfile,
                    'router_profile' => $routerProfile,
                ];
            }
            // State mismatch: app says suspended but router enabled, or vice versa
            $appSuspended = $conn['status'] === 'suspended';
            $routerDisabled = $ru['disabled'] ?? false;
            if ($appSuspended && !$routerDisabled) {
                $report['state_mismatch'][] = ['username' => $username, 'app' => 'suspended', 'router' => 'enabled'];
            }
            if (!$appSuspended && $routerDisabled) {
                $report['state_mismatch'][] = ['username' => $username, 'app' => 'active', 'router' => 'disabled'];
            }
        }

        return $report;
    }

    // ---------- private ----------

    private static function upsertSessions(array $router, array $sessions, string $authType): int
    {
        $now = date('Y-m-d H:i:s');
        $count = 0;
        $seen = [];
        foreach ($sessions as $s) {
            $username = $s['name'] ?? $s['username'] ?? '';
            if ($username === '') { continue; }
            $seen[$username] = true;
            $conn = Database::one('SELECT id FROM connections WHERE router_id = ? AND username = ?', [$router['id'], $username]);
            $uptime = self::parseUptime($s['uptime'] ?? null);
            Database::insert('network_sessions', [
                'router_id' => $router['id'],
                'connection_id' => $conn['id'] ?? null,
                'username' => $username,
                'auth_type' => $authType,
                'service' => $s['service'] ?? null,
                'caller_id' => $s['caller-id'] ?? $s['mac-address'] ?? null,
                'ip_address' => $s['address'] ?? null,
                'mac_address' => $s['mac-address'] ?? $s['caller-id'] ?? null,
                'uptime_seconds' => $uptime,
                'bytes_in' => isset($s['bytes-in']) ? (int) $s['bytes-in'] : 0,
                'bytes_out' => isset($s['bytes-out']) ? (int) $s['bytes-out'] : 0,
                'session_id' => $s['session-id'] ?? null,
                'synced_at' => $now,
            ]);
            // Also update active_sessions cache
            Database::query('INSERT INTO active_sessions (router_id, connection_id, username, auth_type, ip_address, mac_address, uptime_seconds, bytes_in, bytes_out, started_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE connection_id=VALUES(connection_id), ip_address=VALUES(ip_address), mac_address=VALUES(mac_address),
                    uptime_seconds=VALUES(uptime_seconds), bytes_in=VALUES(bytes_in), bytes_out=VALUES(bytes_out), updated_at=VALUES(updated_at)',
                [$router['id'], $conn['id'] ?? null, $username, $authType, $s['address'] ?? null, $s['mac-address'] ?? $s['caller-id'] ?? null, $uptime,
                 isset($s['bytes-in']) ? (int) $s['bytes-in'] : 0, isset($s['bytes-out']) ? (int) $s['bytes-out'] : 0, $now, $now]);
            $count++;
        }
        return $count;
    }

    private static function closeStaleSessions(int $routerId): void
    {
        // Sessions in active_sessions not seen in latest sync get moved to history
        // We mark by checking network_sessions synced_at within last 5 minutes
        $cutoff = date('Y-m-d H:i:s', time() - 300);
        $stale = Database::all("SELECT s.* FROM active_sessions s LEFT JOIN network_sessions n ON n.router_id = s.router_id AND n.username = s.username AND n.auth_type = s.auth_type AND n.synced_at > ? WHERE s.router_id = ? AND (n.id IS NULL OR n.synced_at <= ?)", [$cutoff, $routerId, $cutoff]);
        foreach ($stale as $s) {
            Database::insert('session_history', [
                'router_id' => $s['router_id'],
                'connection_id' => $s['connection_id'],
                'username' => $s['username'],
                'ip_address' => $s['ip_address'],
                'started_at' => $s['started_at'],
                'ended_at' => date('Y-m-d H:i:s'),
                'bytes_in' => $s['bytes_in'],
                'bytes_out' => $s['bytes_out'],
            ]);
            Database::delete('active_sessions', 'id = ?', [$s['id']]);
        }
    }

    private static function parseUptime(?string $uptime): int
    {
        if ($uptime === null || $uptime === '') { return 0; }
        return RouterOSv6Adapter::rosTimeToSeconds($uptime);
    }
}
