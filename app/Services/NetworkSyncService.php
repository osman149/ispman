<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

/**
 * Decides WHEN network work is queued. Nothing automatic happens unless the global switch, the router switch and a passed
 * integration test are all in place ("test MikroTik integration before enabling automatic operations").
 */
final class NetworkSyncService
{
    public static function globalAutoEnabled(): bool { return SettingsService::get('network.auto_ops_enabled', '0') === '1'; }

    /** @return string|null null when the router may be operated, otherwise a short reason code */
    public static function routerBlock(array $router, bool $auto): ?string
    {
        if (!(int) $router['is_active']) { return 'inactive'; }
        if (!$router['agent_id']) { return 'no_agent'; }
        if (!Database::value('SELECT is_active FROM agents WHERE id = ?', [$router['agent_id']])) { return 'agent_disabled'; }
        if (!$router['integration_tested_at']) { return 'untested'; }
        if ($auto && (!self::globalAutoEnabled() || !(int) $router['auto_ops_enabled'])) { return 'auto_off'; }
        return null;
    }

    public static function jobTypeFor(string $connectionStatus, ?string $previousCustomerStatus = null): string
    {
        return match ($connectionStatus) {
            'suspended' => 'suspend', 'disabled' => 'remove',
            default => $previousCustomerStatus === 'suspended' ? 'reactivate' : 'provision',
        };
    }

    public static function queueConnection(int $connectionId, string $type = 'provision', bool $manual = false, int $delay = 0): ?int
    {
        $c = Database::one('SELECT co.id, co.status, co.router_id FROM connections co WHERE co.id = ?', [$connectionId]);
        if (!$c || $c['status'] === 'pending') { return null; }
        $router = Database::one('SELECT * FROM routers WHERE id = ?', [$c['router_id']]);
        if (!$router || self::routerBlock($router, !$manual) !== null) { return null; }
        if (NetworkJobService::hasOpenJob($connectionId)) { return null; }
        return NetworkJobService::enqueue((int) $c['router_id'], $type, [], $connectionId, null, $type === 'suspend' ? 3 : 5, $delay);
    }

    /** Never throws into the caller: a network problem must not roll back a billing or CRM change. */
    public static function queueCustomer(int $customerId, ?string $previousStatus = null, bool $manual = false): int
    {
        $n = 0;
        try {
            foreach (Database::all('SELECT id, status FROM connections WHERE customer_id = ?', [$customerId]) as $c) {
                if (self::queueConnection((int) $c['id'], self::jobTypeFor($c['status'], $previousStatus), $manual)) { $n++; }
            }
        } catch (\Throwable $e) { Logger::error('queueCustomer failed: ' . $e->getMessage(), ['customer' => $customerId]); }
        return $n;
    }

    /** Removes a secret that is no longer referenced by any connection (rename / router move). */
    public static function queueRemoval(int $routerId, string $username, string $authType): void
    {
        try {
            $router = Database::one('SELECT * FROM routers WHERE id = ?', [$routerId]);
            if ($router && self::routerBlock($router, true) === null) { NetworkJobService::enqueue($routerId, 'remove', ['username' => $username, 'auth_type' => $authType], null, 'orphan:' . $routerId . ':' . $username . ':' . date('YmdHi')); }
        } catch (\Throwable $e) { Logger::error('queueRemoval failed: ' . $e->getMessage()); }
    }

    /** Queues a job for every connection waiting to sync. $manual ignores the automatic-operation switches (operator pressed the button). */
    public static function reconcile(bool $manual = false, int $limit = 500): array
    {
        $states = $manual ? "('pending','failed')" : "('pending')";
        $rows = Database::all("SELECT co.id, co.status FROM connections co WHERE co.provision_state IN $states AND co.status <> 'pending' ORDER BY co.id LIMIT " . (int) $limit);
        $queued = 0; $skipped = 0;
        foreach ($rows as $c) {
            try {
                if ($manual) { Database::execute("UPDATE connections SET provision_state = 'pending' WHERE id = ? AND provision_state = 'failed'", [$c['id']]); }
                self::queueConnection((int) $c['id'], self::jobTypeFor($c['status']), $manual) ? $queued++ : $skipped++;
            } catch (\Throwable $e) { $skipped++; Logger::warning('reconcile skipped connection ' . $c['id'] . ': ' . $e->getMessage()); }
        }
        return ['queued' => $queued, 'skipped' => $skipped, 'considered' => count($rows)];
    }

    public static function queueProfileSync(int $routerId, bool $manual = false): ?int
    {
        $router = Database::one('SELECT * FROM routers WHERE id = ?', [$routerId]);
        if (!$router || self::routerBlock($router, !$manual) !== null) { return null; }
        if (Database::value("SELECT 1 FROM network_jobs WHERE router_id = ? AND job_type = 'sync_profiles' AND status IN ('queued','leased')", [$routerId])) { return null; }
        return NetworkJobService::enqueue($routerId, 'sync_profiles', [], null, null, 4);
    }

    /** A package's speed/profile changed: refresh profiles first, then re-sync its subscribers. */
    public static function onPackageChanged(int $packageId): void
    {
        try {
            foreach (Database::all('SELECT DISTINCT router_id FROM connections WHERE package_id = ?', [$packageId]) as $r) { self::queueProfileSync((int) $r['router_id']); }
            // Live sessions keep the old speed until they reconnect: queue a rate update per active subscriber, ~10 per second.
            $i = 0;
            foreach (Database::all("SELECT id FROM connections WHERE package_id = ? AND status = 'active' ORDER BY id", [$packageId]) as $c) { self::queueConnection((int) $c['id'], 'update_rate', false, intdiv($i++, 10)); }
            self::reconcile(false);
        } catch (\Throwable $e) { Logger::error('onPackageChanged failed: ' . $e->getMessage()); }
    }
}
