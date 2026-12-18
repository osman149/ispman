<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use App\Services\{AuditService, NetworkSyncService};

final class Package
{
    public static function all(bool $onlyActive = false): array
    {
        return Database::all('SELECT p.*, (SELECT COUNT(*) FROM connections c WHERE c.package_id = p.id) AS subscribers FROM packages p ' . ($onlyActive ? 'WHERE p.is_active = 1 ' : '') . 'ORDER BY p.auth_type, p.price');
    }
    public static function find(int $id): ?array { return Database::one('SELECT * FROM packages WHERE id = ?', [$id]); }

    public static function save(?int $id, array $d): int
    {
        $isUpdate = $id !== null;
        $saved = (int) Database::transaction(function () use ($id, $d) {
            if ($id) {
                $old = self::find($id);
                Database::update('packages', $d, 'id = ?', [$id]);
                // Existing connections must be re-synced if the speed profile changed.
                if ($old['download_kbps'] != $d['download_kbps'] || $old['upload_kbps'] != $d['upload_kbps'] || $old['mikrotik_profile'] !== $d['mikrotik_profile']) {
                    Database::execute("UPDATE connections SET provision_state = 'pending' WHERE package_id = ? AND provision_state <> 'not_required'", [$id]);
                }
                AuditService::log('package.update', 'package', $id, $old, $d);
                return $id;
            }
            $id = Database::insert('packages', $d);
            AuditService::log('package.create', 'package', $id, null, $d);
            return $id;
        });
        if ($isUpdate) { NetworkSyncService::onPackageChanged($saved); }
        return $saved;
    }

    public static function toggle(int $id): void
    {
        Database::execute('UPDATE packages SET is_active = 1 - is_active WHERE id = ?', [$id]);
        AuditService::log('package.toggle', 'package', $id);
    }
}
