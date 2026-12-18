<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response, Session};
use App\Network\NetworkJobManager;
use App\Support\Paginator;

/**
 * Network Job Queue management via direct API.
 */
final class DirectJobController extends Controller
{
    public function index(): void
    {
        $this->authorize('network.operate');
        $f = $this->request->queryAll(['status', 'type', 'router_id']);
        $w = ['1=1']; $p = [];
        if (in_array($f['status'] ?? '', ['queued', 'leased', 'succeeded', 'failed', 'dead', 'cancelled'], true)) { $w[] = 'j.status = ?'; $p[] = $f['status']; }
        if (($f['type'] ?? '') !== '') { $w[] = 'j.job_type = ?'; $p[] = $f['type']; }
        if (($f['router_id'] ?? '') !== '') { $w[] = 'j.router_id = ?'; $p[] = (int) $f['router_id']; }
        $jobs = Paginator::run('j.*, r.name AS router_name',
            'network_jobs j JOIN routers r ON r.id = j.router_id WHERE ' . implode(' AND ', $w),
            $p, 'j.id DESC', $this->page(), 25);
        $routers = Database::all('SELECT id, name FROM routers WHERE is_active = 1 ORDER BY name');
        $types = ['test_connection','health_check','sync_profiles','provision','update_rate','suspend','reactivate','remove','disconnect_session','collect_sessions'];
        $this->view('direct/jobs/index', [
            'title' => __('net.job_queue'),
            'active' => 'jobs',
            'jobs' => $jobs,
            'filters' => $f,
            'routers' => $routers,
            'types' => $types,
        ], 'layouts/direct');
    }

    public function process(): void
    {
        $this->authorize('network.operate');
        if (!$this->request->isAjax()) {
            Response::abort(403);
        }
        $result = NetworkJobManager::processAll(50);
        $this->json(['processed' => $result['processed']]);
    }

    public function retry(int $id): void
    {
        $this->authorize('network.operate');
        $job = Database::one('SELECT * FROM network_jobs WHERE id = ?', [$id]) ?? Response::abort(404);
        if ($job['status'] === 'failed' || $job['status'] === 'dead') {
            Database::update('network_jobs', [
                'status' => 'queued',
                'attempts' => 0,
                'run_after' => date('Y-m-d H:i:s'),
                'last_error' => null,
            ], 'id = ?', [$id]);
            Session::flash('success', __('net.job_retried'));
        }
        $this->redirect('/direct/jobs');
    }

    public function cancel(int $id): void
    {
        $this->authorize('network.operate');
        Database::update('network_jobs', ['status' => 'cancelled'], 'id = ?', [$id]);
        Session::flash('success', __('net.job_cancelled'));
        $this->redirect('/direct/jobs');
    }

    private function authorize(string $perm): void
    {
        if (!Auth::can($perm)) {
            Response::abort(403);
        }
    }
}
