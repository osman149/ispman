<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Session, View};
use App\Services\BillingEngine;
use App\Support\Money;

final class BillingController extends Controller
{
    public function index(): void
    {
        $this->view('billing/index', ['title' => __('nav.billing'), 'runs' => Database::all('SELECT r.*, u.name AS by_name FROM billing_runs r LEFT JOIN users u ON u.id = r.created_by ORDER BY r.id DESC LIMIT 25'),
            'counts' => array_column(Database::all("SELECT billing_mode, COUNT(*) n FROM customers WHERE status IN ('active','suspended') AND deleted_at IS NULL GROUP BY billing_mode"), 'n', 'billing_mode')]);
    }

    public function preview(): void
    {
        [$asOf, $mode] = $this->input();
        $plan = BillingEngine::plan($asOf, $mode);
        $total = Money::sum(array_column($plan, 'amount') ?: ['0.00']);
        echo View::partial('billing/_preview', ['plan' => $plan, 'total' => $total, 'asOf' => $asOf]);
    }

    public function run(): void
    {
        [$asOf, $mode] = $this->input();
        try {
            $r = BillingEngine::run($asOf, $mode);
            Session::flash($r['failed'] ? 'warning' : 'success', __('billing.run_done', ['c' => $r['created'], 's' => $r['skipped'], 'f' => $r['failed'], 't' => money($r['total']), 'x' => $r['suspended']]));
            foreach (array_slice($r['errors'], 0, 3) as $e) { Session::flash('danger', $e); }
        } catch (\DomainException $e) { Session::flash('danger', $e->getMessage()); }
        $this->redirect('/billing');
    }

    /** @return array{0:string,1:?string} */
    private function input(): array
    {
        $asOf = (string) $this->request->input('as_of', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOf) || $asOf > date('Y-m-d')) { $asOf = date('Y-m-d'); }
        $mode = (string) $this->request->input('mode', '');
        return [$asOf, in_array($mode, ['fixed_monthly', 'calendar', 'anniversary'], true) ? $mode : null];
    }
}
