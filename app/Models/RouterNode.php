<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\{Crypto, Database};
use App\Services\AuditService;

/** A MikroTik router record (named RouterNode to avoid clashing with the HTTP Router). */
final class RouterNode
{
    public static function all(): array
    {
        return Database::all('SELECT r.*, a.name AS agent_name, a.last_seen_at AS agent_seen,
            (SELECT COUNT(*) FROM connections c WHERE c.router_id = r.id AND c.status = \'active\') AS active_connections
            FROM routers r LEFT JOIN agents a ON a.id = r.agent_id ORDER BY r.name');
    }
    public static function find(int $id): ?array { return Database::one('SELECT * FROM routers WHERE id = ?', [$id]); }

    public static function save(?int $id, array $d, ?string $password): int
    {
        return (int) Database::transaction(function () use ($id, $d, $password) {
            if ($d['credential_mode'] === 'agent_local') {
                $d['api_username'] = null; $d['api_password_enc'] = null;
            } elseif ($password !== null && $password !== '') {
                $d['api_password_enc'] = Crypto::encrypt($password);
            }
            if ($id) {
                $old = self::find($id);
                // Any change to how the router is reached invalidates the integration test.
                foreach (['lan_host', 'api_port', 'api_ssl', 'ros_version', 'agent_id', 'credential_mode'] as $k) {
                    if ((string) $old[$k] !== (string) $d[$k]) { $d['integration_tested_at'] = null; $d['auto_ops_enabled'] = 0; break; }
                }
                Database::update('routers', $d, 'id = ?', [$id]);
                AuditService::log('router.update', 'router', $id, $old, $d);
                return $id;
            }
            $id = Database::insert('routers', $d);
            AuditService::log('router.create', 'router', $id, null, $d);
            return $id;
        });
    }
}
