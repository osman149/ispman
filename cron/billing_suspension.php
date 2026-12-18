#!/usr/bin/php
<?php
/**
 * Billing-driven suspension: suspend customers with overdue invoices past grace period.
 * Run every 5-15 minutes via cron according to billing policy.
 *
 * Example crontab:
 *   */10 * * * * /usr/local/bin/php /home/USER/bol/cron/billing_suspension.php
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__ . '/..');
require BASE_PATH . '/app/bootstrap.php';

use App\Core\Database;
use App\Network\NetworkJobManager;

try {
    $graceDays = (int) \App\Core\Config::env('billing.default_grace_days', 5);

    // Find active customers with overdue invoices past grace period
    $customers = Database::all("
        SELECT c.id, c.customer_code, c.full_name, c.status, c.grace_days, c.auto_suspend
        FROM customers c
        JOIN invoices i ON i.customer_id = c.id AND i.status = 'overdue'
        WHERE c.status = 'active'
          AND c.auto_suspend = 1
          AND i.due_date < DATE_SUB(NOW(), INTERVAL COALESCE(c.grace_days, ?) DAY)
        GROUP BY c.id
    ", [$graceDays]);

    $suspended = 0;
    foreach ($customers as $cust) {
        // Queue suspension jobs for all active connections
        $conns = Database::all('SELECT id, username, auth_type FROM connections WHERE customer_id = ? AND status = \'active\'', [$cust['id']]);
        foreach ($conns as $conn) {
            Database::insert('network_jobs', [
                'router_id' => 0, // will be resolved via connection->router
                'connection_id' => (int) $conn['id'],
                'job_type' => 'suspend',
                'payload' => json_encode(['username' => $conn['username'], 'auth_type' => $conn['auth_type']]),
                'status' => 'queued',
                'priority' => 8,
                'attempts' => 0,
                'max_attempts' => 5,
                'idempotency_key' => hash('sha256', 'suspend:' . $conn['id'] . ':' . date('Ymd')),
                'run_after' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        // Mark customer suspended
        Database::update('customers', ['status' => 'suspended', 'suspension_reason' => 'nonpayment'], 'id = ?', [$cust['id']]);
        Database::update('connections', ['status' => 'suspended'], 'customer_id = ? AND status = \'active\'', [$cust['id']]);
        $suspended++;
    }

    \App\Core\Logger::info('cron.billing_suspension', ['suspended' => $suspended]);
    echo "Suspended {$suspended} customers\n";
} catch (\Throwable $e) {
    \App\Core\Logger::error('cron.billing_suspension.error', ['error' => $e->getMessage()]);
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
