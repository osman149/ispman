#!/usr/bin/php
<?php
/**
 * Billing-driven reactivation: reactivate suspended customers whose invoices are paid.
 * Run every 5-15 minutes via cron according to billing policy.
 *
 * Example crontab:
 *   */10 * * * * /usr/local/bin/php /home/USER/bol/cron/billing_reactivation.php
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__ . '/..');
require BASE_PATH . '/app/bootstrap.php';

use App\Core\Database;

try {
    // Find suspended customers with no overdue invoices
    $customers = Database::all("
        SELECT c.id, c.customer_code, c.full_name
        FROM customers c
        WHERE c.status = 'suspended'
          AND c.suspension_reason = 'nonpayment'
          AND NOT EXISTS (
            SELECT 1 FROM invoices i
            WHERE i.customer_id = c.id AND i.status = 'overdue'
          )
    ");

    $reactivated = 0;
    foreach ($customers as $cust) {
        $conns = Database::all('SELECT id, username, auth_type, router_id FROM connections WHERE customer_id = ? AND status = \'suspended\'', [$cust['id']]);
        foreach ($conns as $conn) {
            // Look up router for direct API
            $router = \App\Core\Database::one('SELECT * FROM routers WHERE id = ? AND is_active = 1 AND direct_api_enabled = 1 AND integration_tested_at IS NOT NULL', [$conn['router_id']]);
            if ($router === null) {
                continue; // cannot reactivate without a direct-API router
            }
            Database::insert('network_jobs', [
                'router_id' => (int) $conn['router_id'],
                'connection_id' => (int) $conn['id'],
                'job_type' => 'reactivate',
                'payload' => json_encode(['username' => $conn['username'], 'auth_type' => $conn['auth_type']]),
                'status' => 'queued',
                'priority' => 8,
                'attempts' => 0,
                'max_attempts' => 5,
                'idempotency_key' => hash('sha256', 'reactivate:' . $conn['id'] . ':' . date('Ymd')),
                'run_after' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        Database::update('customers', ['status' => 'active', 'suspension_reason' => null], 'id = ?', [$cust['id']]);
        Database::update('connections', ['status' => 'active'], 'customer_id = ? AND status = \'suspended\'', [$cust['id']]);
        $reactivated++;
    }

    \App\Core\Logger::info('cron.billing_reactivation', ['reactivated' => $reactivated]);
    echo "Reactivated {$reactivated} customers\n";
} catch (\Throwable $e) {
    \App\Core\Logger::error('cron.billing_reactivation.error', ['error' => $e->getMessage()]);
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
