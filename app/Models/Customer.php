<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\{Auth, Crypto, Database};
use App\Services\{AuditService, NetworkSyncService, NumberSequence};
use App\Support\Paginator;

final class Customer
{
    private const FROM = "customers cu
        LEFT JOIN areas ar ON ar.id = cu.area_id
        LEFT JOIN connections co ON co.id = (SELECT MIN(id) FROM connections WHERE customer_id = cu.id)
        LEFT JOIN packages pk ON pk.id = co.package_id
        LEFT JOIN routers rt ON rt.id = co.router_id";

    /** Reseller users only ever see their own customers. */
    private static function scope(array &$where, array &$params): void
    {
        $where[] = 'cu.deleted_at IS NULL';
        if (($rid = Auth::user()['reseller_id'] ?? null) !== null) {
            $where[] = 'cu.reseller_id = ?';
            $params[] = $rid;
        }
    }

    public static function search(array $f, int $page, ?int $perPage = null): array
    {
        $where = []; $params = [];
        self::scope($where, $params);
        if (($q = trim((string) ($f['q'] ?? ''))) !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(cu.full_name LIKE ? OR cu.customer_code LIKE ? OR cu.phone LIKE ? OR co.username LIKE ? OR cu.nid_number LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        foreach (['status' => 'cu.status', 'area_id' => 'cu.area_id', 'package_id' => 'co.package_id', 'router_id' => 'co.router_id', 'billing_mode' => 'cu.billing_mode'] as $key => $col) {
            if (($f[$key] ?? '') !== '') { $where[] = "$col = ?"; $params[] = $f[$key]; }
        }
        $sortable = ['name' => 'cu.full_name', 'code' => 'cu.customer_code', 'registered' => 'cu.registered_at', 'status' => 'cu.status'];
        $order = ($sortable[$f['sort'] ?? ''] ?? 'cu.id') . (($f['dir'] ?? 'desc') === 'asc' ? ' ASC' : ' DESC');
        return Paginator::run(
            'cu.*, ar.name AS area_name, co.username, co.status AS conn_status, co.provision_state, pk.name AS package_name, pk.price AS package_price, rt.name AS router_name',
            self::FROM . ' WHERE ' . implode(' AND ', $where), $params, $order, $page, $perPage
        );
    }

    public static function find(int $id): ?array
    {
        $where = ['cu.id = ?']; $params = [$id];
        self::scope($where, $params);
        return Database::one('SELECT cu.*, ar.name AS area_name FROM customers cu LEFT JOIN areas ar ON ar.id = cu.area_id WHERE ' . implode(' AND ', $where), $params);
    }

    public static function connections(int $customerId): array
    {
        return Database::all('SELECT co.*, pk.name AS package_name, pk.price, pk.download_kbps, pk.upload_kbps, rt.name AS router_name FROM connections co JOIN packages pk ON pk.id = co.package_id JOIN routers rt ON rt.id = co.router_id WHERE co.customer_id = ? ORDER BY co.id', [$customerId]);
    }

    public static function create(array $c, array $conn): int
    {
        $id = (int) Database::transaction(function () use ($c, $conn) {
            $c['customer_code'] = NumberSequence::next('customer');
            $c['created_by'] = Auth::id();
            if (($rid = Auth::user()['reseller_id'] ?? null) !== null) { $c['reseller_id'] = $rid; }
            $id = Database::insert('customers', $c);
            Database::insert('customer_wallets', ['customer_id' => $id]);
            $conn['customer_id'] = $id;
            if (($conn['username'] ?? '') === '') { $conn['username'] = strtolower(str_replace('-', '', $c['customer_code'])); }
            $conn['password_enc'] = Crypto::encrypt($conn['password']);
            unset($conn['password']);
            $conn['status'] = $c['status'] === 'active' ? 'active' : 'pending';
            $conn['activated_at'] = $c['status'] === 'active' ? date('Y-m-d H:i:s') : null;
            $connId = Database::insert('connections', $conn);
            AuditService::log('customer.create', 'customer', $id, null, $c + ['connection_id' => $connId, 'username' => $conn['username'], 'package_id' => $conn['package_id']]);
            return $id;
        });
        NetworkSyncService::queueCustomer($id);
        return $id;
    }

    public static function update(int $id, array $c, array $conn, ?string $newPassword): void
    {
        $ctx = ['changed' => false, 'prevStatus' => null, 'removeRouter' => null, 'removeUser' => null, 'removeAuth' => 'pppoe'];
        Database::transaction(function () use ($id, $c, $conn, $newPassword, &$ctx) {
            $old = Database::one('SELECT * FROM customers WHERE id = ? FOR UPDATE', [$id]);
            $ctx['prevStatus'] = $old['status']; $ctx['changed'] = $old['status'] !== $c['status'];
            if ($old['status'] !== $c['status']) {
                $c['suspension_reason'] = $c['status'] === 'suspended' ? 'manual' : null;
            }
            Database::update('customers', $c, 'id = ?', [$id]);
            if ($old['status'] !== $c['status']) { self::syncConnections($id, $c['status']); }
            $oldConn = Database::one('SELECT * FROM connections WHERE customer_id = ? ORDER BY id LIMIT 1 FOR UPDATE', [$id]);
            if ($oldConn) {
                $changed = $oldConn['package_id'] != $conn['package_id'] || $oldConn['router_id'] != $conn['router_id'] || $oldConn['username'] !== $conn['username'] || $newPassword !== null || ($oldConn['static_ip'] ?? null) !== ($conn['static_ip'] ?? null);
                if ($changed) { $ctx['changed'] = true; }
                if ($oldConn['router_id'] != $conn['router_id'] || $oldConn['username'] !== $conn['username']) { // the old secret would be orphaned on the router
                    $ctx['removeRouter'] = (int) $oldConn['router_id']; $ctx['removeUser'] = $oldConn['username']; $ctx['removeAuth'] = $oldConn['auth_type'];
                }
                if ($newPassword !== null) { $conn['password_enc'] = Crypto::encrypt($newPassword); }
                if ($changed) { $conn['provision_state'] = $oldConn['provision_state'] === 'not_required' ? 'not_required' : 'pending'; }
                Database::update('connections', $conn, 'id = ?', [$oldConn['id']]);
            }
            AuditService::log('customer.update', 'customer', $id, $old, $c + ['connection' => $conn, 'password_changed' => $newPassword !== null]);
        });
        if ($ctx['removeRouter'] !== null) { NetworkSyncService::queueRemoval($ctx['removeRouter'], $ctx['removeUser'], $ctx['removeAuth']); }
        if ($ctx['changed']) { NetworkSyncService::queueCustomer($id, $ctx['prevStatus']); }
    }

    /** @param string|null $reason 'manual' (default for suspensions) or 'nonpayment' (set by dunning) */
    public static function setStatus(int $id, string $status, ?string $reason = null, ?int $userId = null): void
    {
        $prev = null;
        Database::transaction(function () use ($id, $status, $reason, $userId, &$prev) {
            $old = Database::one('SELECT status, suspension_reason FROM customers WHERE id = ? FOR UPDATE', [$id]);
            $prev = $old['status'];
            Database::update('customers', ['status' => $status, 'suspension_reason' => $status === 'suspended' ? ($reason ?? 'manual') : null], 'id = ?', [$id]);
            self::syncConnections($id, $status);
            AuditService::log('customer.status', 'customer', $id, $old, ['status' => $status, 'reason' => $reason], $userId);
        });
        NetworkSyncService::queueCustomer($id, $prev);
    }

    private static function syncConnections(int $id, string $status): void
    {
        $connStatus = ['active' => 'active', 'suspended' => 'suspended', 'disconnected' => 'disabled', 'pending_install' => 'pending', 'prospect' => 'pending'][$status];
        Database::execute("UPDATE connections SET status = ?, provision_state = IF(provision_state = 'not_required', 'not_required', 'pending'), activated_at = IF(? = 'active' AND activated_at IS NULL, NOW(), activated_at) WHERE customer_id = ?", [$connStatus, $status, $id]);
    }

    public static function softDelete(int $id): void
    {
        Database::transaction(function () use ($id) {
            if ((int) Database::value('SELECT (SELECT COUNT(*) FROM invoices WHERE customer_id = ?) + (SELECT COUNT(*) FROM payments WHERE customer_id = ?)', [$id, $id]) > 0) {
                throw new \DomainException(__('customers.cannot_delete_financial'));
            }
            Database::update('customers', ['deleted_at' => date('Y-m-d H:i:s'), 'status' => 'disconnected'], 'id = ?', [$id]);
            Database::execute("UPDATE connections SET status = 'disabled', provision_state = IF(provision_state = 'not_required', 'not_required', 'pending') WHERE customer_id = ?", [$id]);
            AuditService::log('customer.delete', 'customer', $id);
        });
        NetworkSyncService::queueCustomer($id);
    }

    public static function stats(): array
    {
        $where = []; $params = [];
        self::scope($where, $params);
        $rows = Database::all('SELECT cu.status, COUNT(*) n FROM customers cu WHERE ' . implode(' AND ', $where) . ' GROUP BY cu.status', $params);
        return array_column($rows, 'n', 'status');
    }
}
