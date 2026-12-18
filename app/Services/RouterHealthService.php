<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Services\UsageService;

final class RouterHealthService
{
    /** @return array{routers:int,sessions:int} */
    public static function ingest(array $agent, array $payload): array
    {
        $mine = array_map('intval', array_column(Database::all('SELECT id FROM routers WHERE agent_id = ?', [$agent['id']]), 'id'));
        $routers = 0; $sessions = 0;
        foreach ((array) ($payload['routers'] ?? []) as $h) {
            $rid = (int) ($h['router_id'] ?? 0);
            if (!in_array($rid, $mine, true)) { continue; }
            self::recordHealth($rid, $h);
            $routers++;
            if (array_key_exists('sessions', $h) && is_array($h['sessions']) && !empty($h['reachable'])) { $sessions += self::syncSessions($rid, $h['sessions']); }
            // Reconcile usage quotas for this router's connections whenever sessions are refreshed.
            try { UsageService::reconcileRouter($rid); } catch (\Throwable $e) { Logger::warning('usage reconcile failed for router ' . $rid . ': ' . $e->getMessage()); }
        }
        return ['routers' => $routers, 'sessions' => $sessions];
    }

    private static function recordHealth(int $rid, array $h): void
    {
        $reachable = !empty($h['reachable']);
        $now = date('Y-m-d H:i:s');
        $n = fn($k, $max) => isset($h[$k]) && is_numeric($h[$k]) ? max(0, min($max, (int) $h[$k])) : null;
        Database::transaction(function () use ($rid, $h, $reachable, $now, $n) {
            $r = Database::one('SELECT * FROM routers WHERE id = ? FOR UPDATE', [$rid]);
            Database::insert('router_health_logs', ['router_id' => $rid, 'cpu_load' => $n('cpu_load', 100), 'free_memory_mb' => $n('free_memory_mb', 4294967295), 'uptime_seconds' => $n('uptime_seconds', PHP_INT_MAX),
                'active_pppoe' => $n('active_pppoe', 4294967295), 'active_hotspot' => $n('active_hotspot', 4294967295), 'temperature_c' => isset($h['temperature_c']) && is_numeric($h['temperature_c']) ? max(-100, min(127, (int) $h['temperature_c'])) : null,
                'reachable' => $reachable ? 1 : 0, 'recorded_at' => $now]);
            $status = !$reachable ? 'offline' : ((($n('cpu_load', 100) ?? 0) >= 90) ? 'degraded' : 'online');
            $upd = ['status' => $status];
            if ($reachable) { $upd['last_seen_at'] = $now; $upd['offline_notified_at'] = null; }
            if ($reachable && !empty($h['ros_version']) && preg_match('/^(\d+)\./', (string) $h['ros_version'], $m) && in_array($m[1], ['6', '7'], true)) { $upd['ros_version'] = $m[1]; }
            Database::update('routers', $upd, 'id = ?', [$rid]);
            if (!$reachable && !$r['offline_notified_at']) {
                Database::update('routers', ['offline_notified_at' => $now], 'id = ?', [$rid]);
                NotificationService::push(null, __('net.router_offline', ['r' => $r['name']]), null, '/routers/' . $rid, 'danger');
            } elseif ($reachable && $r['offline_notified_at']) {
                NotificationService::push(null, __('net.router_online', ['r' => $r['name']]), null, '/routers/' . $rid, 'success');
            }
        });
    }

    /** Replaces the router's active-session table with the agent's authoritative snapshot; ended sessions go to history. */
    private static function syncSessions(int $rid, array $list): int
    {
        $list = array_slice($list, 0, 20000);
        $now = time();
        $conn = array_column(Database::all('SELECT id, username FROM connections WHERE router_id = ?', [$rid]), 'id', 'username');
        $existing = [];
        foreach (Database::all('SELECT * FROM active_sessions WHERE router_id = ?', [$rid]) as $e) { $existing[$e['auth_type'] . '|' . $e['username']] = $e; }

        $seen = []; $rows = [];
        foreach ($list as $s) {
            $user = mb_substr(trim((string) ($s['username'] ?? '')), 0, 80);
            if ($user === '') { continue; }
            $type = ($s['auth_type'] ?? 'pppoe') === 'hotspot' ? 'hotspot' : 'pppoe';
            $up = max(0, (int) ($s['uptime_seconds'] ?? 0));
            $key = $type . '|' . $user;
            $seen[$key] = true;
            $rows[] = [$rid, $conn[$user] ?? null, $user, $type, mb_substr((string) ($s['ip'] ?? ''), 0, 45) ?: null, mb_substr((string) ($s['mac'] ?? ''), 0, 17) ?: null, $up, max(0, (int) ($s['bytes_in'] ?? 0)), max(0, (int) ($s['bytes_out'] ?? 0)), date('Y-m-d H:i:s', $now - $up), date('Y-m-d H:i:s', $now)];
        }
        Database::transaction(function () use ($rid, $rows, $existing, $seen, $now) {
            foreach ($existing as $key => $e) { // ended, or re-connected between two snapshots
                $new = null;
                foreach ($rows as $r) { if ($r[3] . '|' . $r[2] === $key) { $new = $r; break; } }
                $ended = $new === null || abs(strtotime((string) $new[9]) - strtotime((string) $e['started_at'])) > 90;
                if ($ended) {
                    Database::insert('session_history', ['router_id' => $rid, 'connection_id' => $e['connection_id'], 'username' => $e['username'], 'ip_address' => $e['ip_address'], 'started_at' => $e['started_at'] ?: date('Y-m-d H:i:s', $now), 'ended_at' => date('Y-m-d H:i:s', $now), 'bytes_in' => $e['bytes_in'], 'bytes_out' => $e['bytes_out']]);
                    if ($new === null) { Database::execute('DELETE FROM active_sessions WHERE id = ?', [$e['id']]); }
                }
            }
            foreach (array_chunk($rows, 400) as $chunk) {
                $ph = implode(',', array_fill(0, count($chunk), '(?,?,?,?,?,?,?,?,?,?,?)'));
                Database::query("INSERT INTO active_sessions (router_id, connection_id, username, auth_type, ip_address, mac_address, uptime_seconds, bytes_in, bytes_out, started_at, updated_at) VALUES $ph
                    ON DUPLICATE KEY UPDATE connection_id = VALUES(connection_id), ip_address = VALUES(ip_address), mac_address = VALUES(mac_address), uptime_seconds = VALUES(uptime_seconds), bytes_in = VALUES(bytes_in), bytes_out = VALUES(bytes_out), started_at = VALUES(started_at), updated_at = VALUES(updated_at)", array_merge(...$chunk));
            }
        });
        return count($rows);
    }

    /** Routers that stopped reporting (agent down or router unreachable) are shown offline. */
    public static function markStale(): int
    {
        $after = max(60, (int) SettingsService::get('network.offline_after_seconds', 300));
        $rows = Database::all("SELECT id, name, offline_notified_at FROM routers WHERE is_active = 1 AND agent_id IS NOT NULL AND status IN ('online','degraded') AND (last_seen_at IS NULL OR last_seen_at < DATE_SUB(NOW(), INTERVAL ? SECOND))", [$after]);
        foreach ($rows as $r) {
            Database::update('routers', ['status' => 'offline', 'offline_notified_at' => $r['offline_notified_at'] ?: date('Y-m-d H:i:s')], 'id = ?', [$r['id']]);
            if (!$r['offline_notified_at']) { NotificationService::push(null, __('net.router_stale', ['r' => $r['name']]), null, '/routers/' . $r['id'], 'danger'); }
        }
        return count($rows);
    }

    public static function purge(): array
    {
        $d = fn($k, $def) => max(1, (int) SettingsService::get($k, $def));
        return [
            'health' => Database::execute('DELETE FROM router_health_logs WHERE recorded_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [$d('network.retention_health_days', 14)]),
            'sessions' => Database::execute('DELETE FROM session_history WHERE ended_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [$d('network.retention_session_days', 90)]),
            'jobs' => Database::execute("DELETE FROM network_jobs WHERE status IN ('succeeded','cancelled') AND finished_at < DATE_SUB(NOW(), INTERVAL ? DAY)", [$d('network.retention_jobs_days', 30)]),
        ];
    }
}
