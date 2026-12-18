<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Support\Money;

/**
 * Double-entry ledger. Entries are immutable; corrections are made with reversing entries.
 * Line format: ['account' => '1000', 'debit' => '100.00', 'credit' => '0.00', 'customer_id' => 5, 'memo' => '...']
 */
final class LedgerService
{
    public static function post(array $entry): int
    {
        $lines = $entry['lines'] ?? [];
        if (count($lines) < 2) {
            throw new \DomainException('A journal entry needs at least two lines');
        }
        $dr = $cr = 0;
        $prepared = [];
        foreach ($lines as $l) {
            $d = Money::toMinor($l['debit'] ?? '0');
            $c = Money::toMinor($l['credit'] ?? '0');
            if ($d < 0 || $c < 0 || ($d > 0) === ($c > 0)) {
                throw new \DomainException('Each journal line must have exactly one positive side');
            }
            $acc = Database::one('SELECT id FROM accounts WHERE code = ? AND is_active = 1', [$l['account']]);
            if (!$acc) {
                throw new \DomainException("Unknown or inactive account {$l['account']}");
            }
            $dr += $d;
            $cr += $c;
            $prepared[] = [(int) $acc['id'], $l['customer_id'] ?? null, Money::fromMinor($d), Money::fromMinor($c), $l['memo'] ?? null];
        }
        if ($dr !== $cr || $dr === 0) {
            throw new \DomainException(sprintf('Unbalanced journal entry: debit %s, credit %s', Money::fromMinor($dr), Money::fromMinor($cr)));
        }
        $date = $entry['date'] ?? date('Y-m-d');
        if (Database::value('SELECT COUNT(*) FROM fiscal_periods WHERE is_closed = 1 AND ? BETWEEN start_date AND end_date', [$date]) > 0) {
            throw new \DomainException('The accounting period for this date is closed');
        }

        return (int) Database::transaction(function () use ($entry, $prepared, $dr, $date) {
            $id = Database::insert('journal_entries', [
                'entry_no' => NumberSequence::next('journal', date('Y', strtotime($date))),
                'entry_date' => $date, 'description' => mb_substr($entry['description'], 0, 255),
                'source_type' => $entry['source_type'], 'source_id' => $entry['source_id'], 'source_event' => $entry['source_event'] ?? 'post',
                'total_debit' => Money::fromMinor($dr), 'total_credit' => Money::fromMinor($dr),
                'reverses_entry_id' => $entry['reverses_entry_id'] ?? null, 'created_by' => $entry['created_by'] ?? Auth::id(),
            ]);
            foreach ($prepared as [$accId, $cust, $d, $c, $memo]) {
                Database::insert('journal_lines', ['entry_id' => $id, 'account_id' => $accId, 'customer_id' => $cust, 'debit' => $d, 'credit' => $c, 'memo' => $memo]);
            }
            return $id;
        });
    }

    public static function reverse(int $entryId, string $reason): int
    {
        return (int) Database::transaction(function () use ($entryId, $reason) {
            $e = Database::one('SELECT * FROM journal_entries WHERE id = ? FOR UPDATE', [$entryId]);
            if (!$e || $e['status'] !== 'posted') {
                throw new \DomainException('Entry not found or already reversed');
            }
            $lines = Database::all('SELECT a.code, l.debit, l.credit, l.customer_id, l.memo FROM journal_lines l JOIN accounts a ON a.id = l.account_id WHERE l.entry_id = ?', [$entryId]);
            $swapped = array_map(fn($l) => ['account' => $l['code'], 'debit' => $l['credit'], 'credit' => $l['debit'], 'customer_id' => $l['customer_id'], 'memo' => 'Reversal: ' . $l['memo']], $lines);
            $id = self::post([
                'date' => date('Y-m-d'), 'description' => "Reversal of {$e['entry_no']}: $reason", 'source_type' => 'reversal',
                'source_id' => $entryId, 'source_event' => 'reverse', 'lines' => $swapped, 'reverses_entry_id' => $entryId,
            ]);
            Database::execute("UPDATE journal_entries SET status = 'reversed' WHERE id = ?", [$entryId]);
            AuditService::log('ledger.reverse', 'journal_entry', $entryId, null, ['reversal_id' => $id, 'reason' => $reason]);
            return $id;
        });
    }

    /** @return array{ok:bool,debit:string,credit:string,unbalanced_entries:int} */
    public static function integrityCheck(): array
    {
        $t = Database::one('SELECT COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c FROM journal_lines');
        $bad = (int) Database::value('SELECT COUNT(*) FROM (SELECT e.id FROM journal_entries e JOIN journal_lines l ON l.entry_id = e.id GROUP BY e.id, e.total_debit, e.total_credit HAVING SUM(l.debit) <> e.total_debit OR SUM(l.credit) <> e.total_credit) x');
        return ['ok' => Money::cmp((string) $t['d'], (string) $t['c']) === 0 && $bad === 0, 'debit' => (string) $t['d'], 'credit' => (string) $t['c'], 'unbalanced_entries' => $bad];
    }

    public static function trialBalance(string $from, string $to): array
    {
        return Database::all(
            'SELECT a.code, a.name, a.account_type, COALESCE(SUM(l.debit),0) debit, COALESCE(SUM(l.credit),0) credit
             FROM accounts a LEFT JOIN journal_lines l ON l.account_id = a.id LEFT JOIN journal_entries e ON e.id = l.entry_id AND e.entry_date BETWEEN ? AND ?
             GROUP BY a.id ORDER BY a.code', [$from, $to]);
    }
}
