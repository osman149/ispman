<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Crypto, Database};
use App\Support\RateLimit;

/**
 * Builds the *desired state* of one connection at the moment a job is leased, so an agent never acts on stale data.
 * desired: enabled (active) | disabled (suspended) | absent (disconnected) | skip (not yet installed -> nothing to do)
 */
final class ConnectionSpec
{
    public static function build(int $connectionId): ?array
    {
        $r = Database::one(
            'SELECT co.*, cu.customer_code, cu.full_name, cu.status AS customer_status, pk.name AS package_name, pk.mikrotik_profile, pk.address_pool, pk.shared_users,
                    pk.download_kbps, pk.upload_kbps, pk.burst_download_kbps, pk.burst_upload_kbps, pk.burst_threshold_percent, pk.burst_time_seconds, pk.validity_days, pk.auth_type AS pkg_auth,
                    rt.id AS rid, rt.name AS router_name, rt.is_active AS router_active
             FROM connections co JOIN customers cu ON cu.id = co.customer_id JOIN packages pk ON pk.id = co.package_id JOIN routers rt ON rt.id = co.router_id WHERE co.id = ?', [$connectionId]);
        if (!$r) { return null; }
        $desired = ['active' => 'enabled', 'suspended' => 'disabled', 'disabled' => 'absent', 'pending' => 'skip'][$r['status']] ?? 'skip';
        $spec = [
            'connection_id' => (int) $r['id'], 'router_id' => (int) $r['rid'], 'auth_type' => $r['auth_type'], 'desired' => $desired,
            'username' => $r['username'], 'password' => Crypto::decrypt($r['password_enc']),
            'static_ip' => $r['static_ip'], 'mac_address' => $r['mac_address'],
            'comment' => 'BOL ' . $r['customer_code'] . ' ' . preg_replace('/[^\p{L}\p{N} .\-]/u', '', (string) $r['full_name']),
            'profile' => ['name' => $r['mikrotik_profile'], 'rate_limit' => RateLimit::mikrotik($r), 'pool' => $r['address_pool'], 'shared_users' => (int) $r['shared_users'], 'validity_days' => $r['validity_days'] ? (int) $r['validity_days'] : null],
        ];
        $spec['hash'] = hash('sha256', json_encode([$spec['router_id'], $spec['auth_type'], $desired, $spec['username'], $spec['password'], $spec['static_ip'], $spec['profile']]));
        return $spec;
    }

    public static function hash(int $connectionId): ?string
    {
        return self::build($connectionId)['hash'] ?? null;
    }

    /** Profiles for every package in use on a router (what "sync profiles" ensures exists). */
    public static function profilesForRouter(int $routerId): array
    {
        $rows = Database::all('SELECT DISTINCT pk.mikrotik_profile, pk.address_pool, pk.shared_users, pk.download_kbps, pk.upload_kbps, pk.burst_download_kbps, pk.burst_upload_kbps, pk.burst_threshold_percent, pk.burst_time_seconds, pk.auth_type
            FROM packages pk JOIN connections co ON co.package_id = pk.id WHERE co.router_id = ? AND pk.is_active = 1', [$routerId]);
        return array_map(fn($p) => ['name' => $p['mikrotik_profile'], 'auth_type' => $p['auth_type'], 'rate_limit' => RateLimit::mikrotik($p), 'pool' => $p['address_pool'], 'shared_users' => (int) $p['shared_users']], $rows);
    }
}
