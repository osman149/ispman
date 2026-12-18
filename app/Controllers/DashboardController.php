<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database};
use App\Models\Customer;

final class DashboardController extends Controller
{
    public function index(): void
    {
        // ---- Customer stats ----
        $stats = Customer::stats();
        $active   = (int) ($stats['active'] ?? 0);
        $suspended= (int) ($stats['suspended'] ?? 0);
        $pending  = (int) ($stats['pending_install'] ?? 0);
        $discon   = (int) ($stats['disconnected'] ?? 0);
        $prospect = (int) ($stats['prospect'] ?? 0);
        $total    = $active + $suspended + $pending + $discon + $prospect;

        // New subscribers last 6 months
        $months = [];
        for ($i = 5; $i >= 0; $i--) { $months[date('Y-m', strtotime("first day of -$i month"))] = 0; }
        foreach (Database::all("SELECT DATE_FORMAT(registered_at, '%Y-%m') m, COUNT(*) n FROM customers WHERE deleted_at IS NULL AND registered_at >= ? GROUP BY m", [date('Y-m-01', strtotime('-5 month'))]) as $r) {
            if (isset($months[$r['m']])) { $months[$r['m']] = (int) $r['n']; }
        }
        $newThisMonth = (int) Database::value("SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL AND registered_at >= ?", [date('Y-m-01')]);

        // ---- Financial ----
        $collectedToday = (string) Database::value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'completed' AND DATE(received_at) = ?", [date('Y-m-d')]);
        $collectedThisMonth = (string) Database::value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'completed' AND received_at >= ?", [date('Y-m-01')]);
        $outstanding = (string) Database::value("SELECT COALESCE(SUM(total - amount_paid - amount_credited),0) FROM invoices WHERE status IN ('issued','partially_paid','overdue')");
        $overdue = (string) Database::value("SELECT COALESCE(SUM(total - amount_paid - amount_credited),0) FROM invoices WHERE status = 'overdue'");
        $overdueCount = (int) Database::value("SELECT COUNT(*) FROM invoices WHERE status = 'overdue'");

        // Expenses this month
        $expensesThisMonth = (string) Database::value("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date >= ?", [date('Y-m-01')]);
        $netProfit = bcsub($collectedThisMonth, $expensesThisMonth, 2);

        // ---- Network ----
        $onlineSessions = (int) Database::value('SELECT COUNT(*) FROM active_sessions');
        $unsynced = (int) Database::value("SELECT COUNT(*) FROM connections WHERE provision_state IN ('pending','failed') AND status <> 'pending'");
        $openJobs = (int) Database::value("SELECT COUNT(*) FROM network_jobs WHERE status IN ('queued','leased')");
        $deadJobs = (int) Database::value("SELECT COUNT(*) FROM network_jobs WHERE status = 'dead'");

        // Router status distribution
        $routers = array_column(Database::all('SELECT status, COUNT(*) n FROM routers WHERE is_active = 1 GROUP BY status'), 'n', 'status');

        // ---- Support tickets ----
        $pendingTickets = (int) Database::value("SELECT COUNT(*) FROM tickets WHERE status IN ('open','in_progress','waiting_customer')");
        $urgentTickets = (int) Database::value("SELECT COUNT(*) FROM tickets WHERE priority = 'urgent' AND status <> 'closed'");

        // ---- Upcoming renewals (invoices due in next 7 days) ----
        $upcomingRenewals = (int) Database::value("SELECT COUNT(*) FROM invoices WHERE status IN ('issued','partially_paid') AND due_date BETWEEN ? AND ?", [date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))]);

        // ---- Charts data ----
        $byPackage = Database::all("SELECT p.name, COUNT(*) n FROM connections c JOIN packages p ON p.id = c.package_id JOIN customers cu ON cu.id = c.customer_id WHERE cu.deleted_at IS NULL GROUP BY p.id ORDER BY n DESC LIMIT 8");

        // Revenue last 6 months
        $revMonths = [];
        for ($i = 5; $i >= 0; $i--) { $revMonths[date('Y-m', strtotime("first day of -$i month"))] = 0.00; }
        foreach (Database::all("SELECT DATE_FORMAT(received_at, '%Y-%m') m, COALESCE(SUM(amount),0) n FROM payments WHERE status = 'completed' AND received_at >= ? GROUP BY m", [date('Y-m-01', strtotime('-5 month'))]) as $r) {
            if (isset($revMonths[$r['m']])) { $revMonths[$r['m']] = (float) $r['n']; }
        }

        $this->view('dashboard/index', [
            'title'              => __('nav.dashboard'),
            'stats'              => $stats,
            'total'              => $total,
            'active'             => $active,
            'suspended'          => $suspended,
            'pending'            => $pending,
            'disconnected'       => $discon,
            'prospect'           => $prospect,
            'routers'            => $routers,
            'monthLabels'        => array_map(fn($m) => date('M Y', strtotime($m . '-01')), array_keys($months)),
            'monthData'          => array_values($months),
            'pkgLabels'          => array_column($byPackage, 'name'),
            'pkgData'            => array_map('intval', array_column($byPackage, 'n')),
            'revLabels'          => array_map(fn($m) => date('M Y', strtotime($m . '-01')), array_keys($revMonths)),
            'revData'            => array_values($revMonths),
            'collectedToday'     => $collectedToday,
            'collectedThisMonth' => $collectedThisMonth,
            'outstanding'        => $outstanding,
            'overdue'            => $overdue,
            'overdueCount'       => $overdueCount,
            'expensesThisMonth'  => $expensesThisMonth,
            'netProfit'          => $netProfit,
            'onlineSessions'     => $onlineSessions,
            'unsynced'           => $unsynced,
            'openJobs'           => $openJobs,
            'deadJobs'           => $deadJobs,
            'newThisMonth'       => $newThisMonth,
            'pendingTickets'     => $pendingTickets,
            'urgentTickets'      => $urgentTickets,
            'upcomingRenewals'   => $upcomingRenewals,
            'recent'             => can('audit.view') ? Database::all('SELECT a.action, a.entity_type, a.entity_id, a.created_at, u.name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 8') : [],
        ]);
    }
}
