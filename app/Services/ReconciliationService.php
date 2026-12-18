<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

/** Cross-checks the three views of the same money: ledger, invoices/wallets, and payment allocations. */
final class ReconciliationService
{
    /** Customers whose ledger A/R balance differs from the sum of their invoice dues. */
    public static function receivableMismatches(int $limit = 20): array
    {
        return Database::all(
            "SELECT cu.id, cu.customer_code, COALESCE(l.bal,0) AS ledger, COALESCE(i.due,0) AS invoices
             FROM customers cu
             LEFT JOIN (SELECT jl.customer_id, SUM(jl.debit - jl.credit) bal FROM journal_lines jl JOIN accounts a ON a.id = jl.account_id WHERE a.code = '1100' GROUP BY jl.customer_id) l ON l.customer_id = cu.id
             LEFT JOIN (SELECT customer_id, SUM(total - amount_paid - amount_credited) due FROM invoices WHERE status <> 'void' GROUP BY customer_id) i ON i.customer_id = cu.id
             WHERE COALESCE(l.bal,0) <> COALESCE(i.due,0) LIMIT " . (int) $limit);
    }

    /** Customers whose wallet balance differs from the wallet transaction history or the ledger's advance liability. */
    public static function advanceMismatches(int $limit = 20): array
    {
        return Database::all(
            "SELECT cu.id, cu.customer_code, COALESCE(w.advance_balance,0) AS wallet, COALESCE(t.bal,0) AS transactions, COALESCE(l.bal,0) AS ledger
             FROM customers cu
             LEFT JOIN customer_wallets w ON w.customer_id = cu.id
             LEFT JOIN (SELECT customer_id, SUM(IF(direction='credit', amount, -amount)) bal FROM wallet_transactions GROUP BY customer_id) t ON t.customer_id = cu.id
             LEFT JOIN (SELECT jl.customer_id, SUM(jl.credit - jl.debit) bal FROM journal_lines jl JOIN accounts a ON a.id = jl.account_id WHERE a.code = '2000' GROUP BY jl.customer_id) l ON l.customer_id = cu.id
             WHERE COALESCE(w.advance_balance,0) <> COALESCE(t.bal,0) OR COALESCE(w.advance_balance,0) <> COALESCE(l.bal,0) LIMIT " . (int) $limit);
    }

    /** Invoices whose amount_paid differs from the sum of payment allocations + advance applications. */
    public static function invoicePaidMismatches(int $limit = 20): array
    {
        return Database::all(
            "SELECT i.id, i.invoice_no, i.amount_paid,
                    COALESCE((SELECT SUM(amount) FROM payment_allocations WHERE invoice_id = i.id AND allocation_type = 'invoice'),0) + COALESCE((SELECT SUM(amount) FROM advance_applications WHERE invoice_id = i.id),0) AS computed
             FROM invoices i
             HAVING amount_paid <> computed LIMIT " . (int) $limit);
    }
}
