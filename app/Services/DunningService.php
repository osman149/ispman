<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Models\Customer;
use App\Support\Money;

/** Overdue marking, non-payment suspension and automatic reactivation (DB state; routers are synced by the agent in Phase 3). */
final class DunningService
{
    public static function markOverdue(): int
    {
        return Database::execute("UPDATE invoices SET status = 'overdue' WHERE status IN ('issued','partially_paid') AND due_date < CURDATE() AND (total - amount_paid - amount_credited) > 0");
    }

    /** Suspends active customers (auto_suspend=1) that have an invoice past due date + their grace days. */
    public static function suspendOverdue(string $asOf): int
    {
        $rows = Database::all(
            "SELECT DISTINCT cu.id FROM customers cu JOIN invoices i ON i.customer_id = cu.id
             WHERE cu.status = 'active' AND cu.auto_suspend = 1 AND cu.deleted_at IS NULL AND i.status IN ('issued','partially_paid','overdue')
               AND (i.total - i.amount_paid - i.amount_credited) > 0 AND DATE_ADD(i.due_date, INTERVAL cu.grace_days DAY) < ?", [$asOf]);
        foreach ($rows as $r) {
            Customer::setStatus((int) $r['id'], 'suspended', 'nonpayment');
            $due = InvoiceService::outstanding((int) $r['id']);
            SmsQueue::queue((int) $r['id'], 'suspended', ['amount' => $due]);
        }
        return count($rows);
    }

    /** Reactivates a customer suspended for non-payment once nothing is overdue beyond the grace period. */
    public static function reactivateIfClear(int $customerId): bool
    {
        $c = Database::one('SELECT status, suspension_reason, grace_days FROM customers WHERE id = ?', [$customerId]);
        if (!$c || $c['status'] !== 'suspended' || $c['suspension_reason'] !== 'nonpayment') { return false; }
        $blocking = (int) Database::value("SELECT COUNT(*) FROM invoices WHERE customer_id = ? AND status IN ('issued','partially_paid','overdue') AND (total - amount_paid - amount_credited) > 0 AND DATE_ADD(due_date, INTERVAL ? DAY) < CURDATE()", [$customerId, (int) $c['grace_days']]);
        if ($blocking > 0) { return false; }
        Customer::setStatus($customerId, 'active');
        SmsQueue::queue($customerId, 'reactivated', []);
        return true;
    }
}
