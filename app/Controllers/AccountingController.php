<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database};
use App\Services\{LedgerService, ReconciliationService};
use App\Support\{Money, Paginator};

/** Read-only accounting views. Postings are made only by services, never by hand. */
final class AccountingController extends Controller
{
    public function trialBalance(): void
    {
        $ok = fn($d, $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) ? $d : $def;
        $from = $ok($this->request->query('from', ''), date('Y-01-01')); $to = $ok($this->request->query('to', ''), date('Y-m-d'));
        $rows = LedgerService::trialBalance($from, $to);
        $this->view('accounting/trial_balance', ['title' => __('nav.accounting'), 'rows' => $rows, 'from' => $from, 'to' => $to,
            'dr' => Money::sum(array_column($rows, 'debit') ?: ['0']), 'cr' => Money::sum(array_column($rows, 'credit') ?: ['0']),
            'integrity' => LedgerService::integrityCheck(), 'arBad' => count(ReconciliationService::receivableMismatches()), 'advBad' => count(ReconciliationService::advanceMismatches())]);
    }

    public function journal(): void
    {
        $f = $this->request->queryAll(['q', 'from', 'to', 'source']);
        $w = ['1=1']; $p = [];
        if (($f['q'] ?? '') !== '') { $w[] = '(e.entry_no LIKE ? OR e.description LIKE ?)'; $l = '%' . addcslashes($f['q'], '%_\\') . '%'; array_push($p, $l, $l); }
        if (($f['from'] ?? '') !== '') { $w[] = 'e.entry_date >= ?'; $p[] = $f['from']; }
        if (($f['to'] ?? '') !== '') { $w[] = 'e.entry_date <= ?'; $p[] = $f['to']; }
        if (($f['source'] ?? '') !== '') { $w[] = 'e.source_type = ?'; $p[] = $f['source']; }
        $result = Paginator::run('e.*', 'journal_entries e WHERE ' . implode(' AND ', $w), $p, 'e.id DESC', $this->page(), 25);
        $lines = [];
        if ($result['rows']) {
            $ids = array_map('intval', array_column($result['rows'], 'id'));
            foreach (Database::all('SELECT l.*, a.code, a.name FROM journal_lines l JOIN accounts a ON a.id = l.account_id WHERE l.entry_id IN (' . implode(',', $ids) . ') ORDER BY l.id') as $l) { $lines[$l['entry_id']][] = $l; }
        }
        $this->view('accounting/journal', ['title' => __('accounting.journal'), 'result' => $result, 'filters' => $f, 'lines' => $lines,
            'sources' => array_column(Database::all('SELECT DISTINCT source_type FROM journal_entries ORDER BY 1'), 'source_type')]);
    }
}
