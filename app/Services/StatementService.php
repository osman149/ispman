<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Support\Money;

/** Customer statement = the customer's Accounts Receivable ledger, so it can never disagree with the books. */
final class StatementService
{
    /** @return array{opening:string,rows:list<array>,closing:string,total_debit:string,total_credit:string} */
    public static function forCustomer(int $customerId, string $from, string $to): array
    {
        $base = "FROM journal_lines l JOIN journal_entries e ON e.id = l.entry_id JOIN accounts a ON a.id = l.account_id WHERE a.code = '1100' AND l.customer_id = ?";
        $opening = Money::toMinor((string) Database::value("SELECT COALESCE(SUM(l.debit - l.credit),0) $base AND e.entry_date < ?", [$customerId, $from]));
        $lines = Database::all("SELECT e.entry_date, e.entry_no, e.description, e.source_type, l.debit, l.credit $base AND e.entry_date BETWEEN ? AND ? ORDER BY e.entry_date, e.id, l.id", [$customerId, $from, $to]);
        $run = $opening; $dr = $cr = 0; $rows = [];
        foreach ($lines as $l) {
            $d = Money::toMinor($l['debit']); $c = Money::toMinor($l['credit']);
            $run += $d - $c; $dr += $d; $cr += $c;
            $rows[] = $l + ['balance' => Money::fromMinor($run)];
        }
        return ['opening' => Money::fromMinor($opening), 'rows' => $rows, 'closing' => Money::fromMinor($run), 'total_debit' => Money::fromMinor($dr), 'total_credit' => Money::fromMinor($cr)];
    }
}
