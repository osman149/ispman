<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Response, Session};
use App\Services\UsageService;
use App\Support\Paginator;

/** Usage accounting and walled garden (data quota enforcement). */
final class UsageController extends Controller
{
    public function index(): void
    {
        $f = $this->request->queryAll(['q', 'router_id', 'exceeded']);
        $w = ['cu.deleted_at IS NULL']; $p = [];
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w[] = '(cu.full_name LIKE ? OR cu.customer_code LIKE ? OR cu.phone LIKE ? OR c.username LIKE ? OR c.ip_address LIKE ?)';
            $p = array_merge($p, [$like, $like, $like, $like, $like]);
        }
        if (($f['router_id'] ?? '') !== '') { $w[] = 'c.router_id = ?'; $p[] = (int) $f['router_id']; }
        if (in_array($f['exceeded'] ?? '', ['0', '1'], true)) { $w[] = 'u.quota_exceeded = ?'; $p[] = (int) $f['exceeded']; }
        $scope = \App\Support\Scope::customers('cu', $p);
        $sqlWhere = 'WHERE ' . implode(' AND ', array_merge($w, [$scope]));
        $res = Paginator::run('c.id, c.username, c.status, c.auth_type, cu.full_name, cu.customer_code, cu.phone,
            p.data_quota_mb, u.bytes_in, u.bytes_out, u.quota_exceeded, u.auto_suspended, u.cycle_start, u.cycle_end,
            r.name AS router_name',
            'connections c JOIN customers cu ON cu.id = c.customer_id
            JOIN packages p ON p.id = c.package_id
            LEFT JOIN routers r ON r.id = c.router_id
            LEFT JOIN usage_accounts u ON u.connection_id = c.id AND u.cycle_start = (SELECT MAX(cycle_start) FROM usage_accounts WHERE connection_id = c.id)
            ' . $sqlWhere,
            $p, 'cu.full_name ASC', $this->page());
        $this->view('usage/index', [
            'title' => __('nav.usage'), 'result' => $res, 'filters' => $f,
            'routers' => Database::all('SELECT id, name FROM routers WHERE is_active = 1 ORDER BY name'),
        ], 'layouts/main');
    }

    public function show(int $id): void
    {
        $c = Database::one("SELECT c.*, cu.full_name, cu.customer_code, cu.phone, cu.status AS cust_status, cu.auto_suspend,
            cu.billing_mode, cu.billing_day, cu.anniversary_date, p.data_quota_mb, p.name AS package_name, r.name AS router_name
            FROM connections c
            JOIN customers cu ON cu.id = c.customer_id
            JOIN packages p ON p.id = c.package_id
            LEFT JOIN routers r ON r.id = c.router_id
            WHERE c.id = ?", [$id]) ?? Response::abort(404);
        $scope = \App\Support\Scope::customers('cu', []);
        $owner = Database::one("SELECT 1 FROM customers cu WHERE cu.id = ? AND $scope", [(int) $c['customer_id']]);
        if (!$owner) { Response::abort(403); }

        $usage = UsageService::reconcileConnection((int) $id);
        $history = Database::all("SELECT started_at, ended_at, bytes_in, bytes_out FROM session_history WHERE connection_id = ? ORDER BY started_at DESC LIMIT 25", [$id]);
        $this->view('usage/show', [
            'title' => __('usage.connection') . ' — ' . $c['username'], 'c' => $c, 'usage' => $usage, 'history' => $history,
        ], 'layouts/main');
    }

    public function reconcile(int $id): void
    {
        $c = Database::one('SELECT id FROM connections WHERE id = ?', [$id]) ?? Response::abort(404);
        UsageService::reconcileConnection((int) $id);
        Session::flash('success', __('usage.reconciled'));
        $this->redirect("/usage/$id");
    }

    public function report(): void
    {
        $from = (string) ($this->request->query('from', date('Y-m-01')));
        $to   = (string) ($this->request->query('to', date('Y-m-t')));
        $summary = UsageService::systemUsage($from, $to);
        $this->view('usage/report', [
            'title' => __('usage.report'), 'from' => $from, 'to' => $to,
            'rows' => $summary['rows'], 'total_in_gb' => $summary['total_in_gb'],
            'total_out_gb' => $summary['total_out_gb'], 'total_gb' => $summary['total_gb'],
        ], 'layouts/main');
    }
}
