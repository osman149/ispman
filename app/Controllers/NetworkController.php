<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Response, Session};
use App\Models\{Customer, RouterNode};
use App\Services\{NetworkJobService, NetworkSyncService};
use App\Support\Paginator;

final class NetworkController extends Controller
{
    public function index(): void
    {
        $f = array_intersect_key($_GET, array_flip(['status', 'type', 'router_id']));
        $w = ['1=1']; $p = [];
        if (in_array($f['status'] ?? '', ['queued', 'leased', 'succeeded', 'dead', 'cancelled'], true)) { $w[] = 'j.status = ?'; $p[] = $f['status']; }
        if (($f['type'] ?? '') !== '') { $w[] = 'j.job_type = ?'; $p[] = $f['type']; }
        if (($f['router_id'] ?? '') !== '') { $w[] = 'j.router_id = ?'; $p[] = (int) $f['router_id']; }
        $jobs = Paginator::run('j.*, r.name AS router_name, cu.customer_code, cu.full_name', 'network_jobs j JOIN routers r ON r.id = j.router_id LEFT JOIN connections co ON co.id = j.connection_id LEFT JOIN customers cu ON cu.id = co.customer_id WHERE ' . implode(' AND ', $w), $p, 'j.id DESC', $this->page(), 25);
        $this->view('network/index', [
            'title' => __('nav.network'), 'jobs' => $jobs, 'filters' => $f, 'stats' => NetworkJobService::stats(),
            'routers' => Database::all("SELECT r.*, a.name AS agent_name, a.last_seen_at AS agent_seen, (SELECT COUNT(*) FROM active_sessions s WHERE s.router_id = r.id) AS sessions,
                (SELECT cpu_load FROM router_health_logs h WHERE h.router_id = r.id ORDER BY h.id DESC LIMIT 1) AS cpu FROM routers r LEFT JOIN agents a ON a.id = r.agent_id WHERE r.is_active = 1 ORDER BY r.name"),
            'pending' => (int) Database::value("SELECT COUNT(*) FROM connections WHERE provision_state = 'pending' AND status <> 'pending'"),
            'failed' => (int) Database::value("SELECT COUNT(*) FROM connections WHERE provision_state = 'failed'"),
            'auto' => NetworkSyncService::globalAutoEnabled(), 'types' => ['provision', 'update_rate', 'suspend', 'reactivate', 'remove', 'disconnect_session', 'sync_profiles', 'test_connection'],
        ]);
    }

    public function sync(): void
    {
        $r = NetworkSyncService::reconcile(true);
        Session::flash($r['queued'] ? 'success' : 'info', __('net.sync_result', ['q' => $r['queued'], 's' => $r['skipped']]));
        $this->redirect('/network');
    }

    public function retryJob(int $id): void { $this->act(fn() => NetworkJobService::retry($id), 'net.job_retried'); }
    public function cancelJob(int $id): void { $this->act(fn() => NetworkJobService::cancel($id), 'net.job_cancelled'); }

    public function sessions(): void
    {
        $f = array_intersect_key($_GET, array_flip(['q', 'router_id']));
        $w = ['1=1']; $p = [];
        if (($f['q'] ?? '') !== '') { $l = '%' . addcslashes($f['q'], '%_\\') . '%'; $w[] = '(s.username LIKE ? OR s.ip_address LIKE ? OR s.mac_address LIKE ? OR cu.full_name LIKE ? OR cu.customer_code LIKE ?)'; array_push($p, $l, $l, $l, $l, $l); }
        if (($f['router_id'] ?? '') !== '') { $w[] = 's.router_id = ?'; $p[] = (int) $f['router_id']; }
        $res = Paginator::run('s.*, r.name AS router_name, cu.id AS customer_id, cu.full_name, cu.customer_code', 'active_sessions s JOIN routers r ON r.id = s.router_id LEFT JOIN connections co ON co.id = s.connection_id LEFT JOIN customers cu ON cu.id = co.customer_id WHERE ' . implode(' AND ', $w), $p, 's.uptime_seconds DESC', $this->page(), 50);
        $this->view('network/sessions', ['title' => __('net.sessions'), 'result' => $res, 'filters' => $f, 'routers' => Database::all('SELECT id, name FROM routers ORDER BY name'), 'total' => (int) Database::value('SELECT COUNT(*) FROM active_sessions')]);
    }

    public function kick(int $id): void
    {
        $s = Database::one('SELECT * FROM active_sessions WHERE id = ?', [$id]) ?? Response::abort(404);
        $this->act(fn() => NetworkJobService::enqueue((int) $s['router_id'], 'disconnect_session', ['username' => $s['username'], 'auth_type' => $s['auth_type']], null, 'kick:' . $id . ':' . date('YmdHis'), 2), 'net.kick_queued', '/network/sessions');
    }

    public function syncProfiles(int $id): void
    {
        RouterNode::find($id) ?? Response::abort(404);
        $this->act(function () use ($id) { if (!NetworkSyncService::queueProfileSync($id, true)) { throw new \DomainException(__('net.cannot_queue')); } }, 'net.profiles_queued', "/routers/$id");
    }

    public function syncCustomer(int $id): void
    {
        Customer::find($id) ?? Response::abort(404);
        $n = NetworkSyncService::queueCustomer($id, null, true);
        Session::flash($n ? 'success' : 'warning', $n ? __('net.customer_sync_queued') : __('net.customer_sync_none'));
        $this->redirect("/customers/$id");
    }

    private function act(callable $fn, string $okKey, string $back = '/network'): never
    {
        try { $fn(); Session::flash('success', __($okKey)); } catch (\DomainException $e) { Session::flash('danger', $e->getMessage()); }
        $this->redirect($back);
    }
}
