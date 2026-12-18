<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response, Session};
use App\Network\{RouterManager, NetworkLogger};
use App\Validators\RouterValidator;
use App\Services\SettingsService;

/**
 * MikroTik Direct API Router Management.
 *
 * Manages routers through direct PHP-to-MikroTik API-SSL connections.
 * No Network Agent involved.
 */
final class DirectRouterController extends Controller
{
    public function index(): void
    {
        $this->authorize('routers.view');
        $routers = RouterManager::all(true);
        $this->view('direct/routers/index', [
            'title' => __('routers.index'),
            'active' => 'routers',
            'routers' => $routers,
            'autoOps' => SettingsService::get('network.auto_ops_enabled', '0') === '1',
        ], 'layouts/direct');
    }

    public function create(): void
    {
        $this->authorize('routers.manage');
        $this->view('direct/routers/form', [
            'title' => __('routers.add'),
            'active' => 'routers',
            'router' => null,
            'action' => '/direct/routers',
            'method' => 'POST',
        ], 'layouts/direct');
    }

    public function store(): void
    {
        $this->authorize('routers.manage');
        $data = $this->validate(RouterValidator::rules(null, true), $this->request->all(), '/direct/routers/create');
        $password = $data['api_password'] ?? null;
        unset($data['api_password']);
        $id = RouterManager::create($data, (int) Auth::id());
        Session::flash('success', __('routers.saved'));
        $this->redirect("/direct/routers/$id");
    }

    public function show(int $id): void
    {
        $this->authorize('routers.view');
        $router = RouterManager::find($id) ?? Response::abort(404);
        $health = Database::one('SELECT * FROM router_health_logs WHERE router_id = ? ORDER BY id DESC LIMIT 1', [$id]);
        $conns = (int) Database::value('SELECT COUNT(*) FROM connections WHERE router_id = ? AND status = \'active\'', [$id]);
        $jobs = Database::all('SELECT * FROM network_jobs WHERE router_id = ? ORDER BY created_at DESC LIMIT 10', [$id]);
        $this->view('direct/routers/show', [
            'title' => $router['name'],
            'active' => 'routers',
            'router' => $router,
            'health' => $health,
            'active_connections' => $conns,
            'recent_jobs' => $jobs,
        ], 'layouts/direct');
    }

    public function edit(int $id): void
    {
        $this->authorize('routers.manage');
        $router = RouterManager::find($id) ?? Response::abort(404);
        $this->view('direct/routers/form', [
            'title' => __('routers.edit', ['name' => $router['name']]),
            'active' => 'routers',
            'router' => $router,
            'action' => "/direct/routers/$id",
            'method' => 'POST',
        ], 'layouts/direct');
    }

    public function update(int $id): void
    {
        $this->authorize('routers.manage');
        $router = RouterManager::find($id) ?? Response::abort(404);
        $data = $this->validate(RouterValidator::rules($id, false), $this->request->all(), "/direct/routers/$id/edit");
        $password = $data['api_password'] ?? null;
        unset($data['api_password']);
        RouterManager::update($id, $data, $password, (int) Auth::id());
        Session::flash('success', __('routers.saved'));
        $this->redirect("/direct/routers/$id");
    }

    public function destroy(int $id): void
    {
        $this->authorize('routers.manage');
        RouterManager::delete($id, (int) Auth::id());
        Session::flash('success', __('routers.deleted'));
        $this->redirect('/direct/routers');
    }

    public function toggle(int $id): void
    {
        $this->authorize('routers.manage');
        $router = RouterManager::find($id) ?? Response::abort(404);
        $enable = !(int) $router['is_active'];
        RouterManager::toggle($id, $enable, (int) Auth::id());
        Session::flash('success', $enable ? __('routers.enabled') : __('routers.disabled'));
        $this->redirect('/direct/routers');
    }

    public function test(int $id): void
    {
        $this->authorize('routers.manage');
        $result = RouterManager::testConnection($id);
        if ($result['ok']) {
            Session::flash('success', __('routers.test_ok', ['ros' => $result['ros_version']]));
        } else {
            Session::flash('danger', __('routers.test_fail', ['error' => $result['error']]));
        }
        $this->redirect("/direct/routers/$id");
    }

    public function health(int $id): void
    {
        $this->authorize('routers.view');
        $router = RouterManager::find($id) ?? Response::abort(404);
        $result = RouterManager::checkHealth($id);
        if ($this->request->isAjax()) {
            $this->json($result);
        }
        if ($result['ok']) {
            Session::flash('success', __('routers.health_ok'));
        } else {
            Session::flash('danger', __('routers.health_fail', ['error' => $result['error']]));
        }
        $this->redirect("/direct/routers/$id");
    }

    /** AJAX: get router status for dashboard polling. */
    public function status(int $id): void
    {
        $this->authorize('routers.view');
        $router = RouterManager::find($id) ?? Response::abort(404);
        $health = Database::one('SELECT * FROM router_health_logs WHERE router_id = ? ORDER BY id DESC LIMIT 1', [$id]);
        $this->json([
            'id' => (int) $router['id'],
            'name' => $router['name'],
            'status' => $router['status'],
            'last_seen_at' => $router['last_seen_at'],
            'direct_api_error' => $router['direct_api_error'],
            'cpu_load' => $health['cpu_load'] ?? null,
            'free_memory_mb' => $health['free_memory_mb'] ?? null,
            'uptime_seconds' => $health['uptime_seconds'] ?? null,
        ]);
    }

    /** AJAX: list all routers with status. */
    public function list(): void
    {
        $this->authorize('routers.view');
        $routers = RouterManager::all(true);
        $out = [];
        foreach ($routers as $r) {
            $out[] = [
                'id' => (int) $r['id'],
                'name' => $r['name'],
                'lan_host' => $r['lan_host'],
                'status' => $r['status'],
                'is_active' => (int) $r['is_active'],
                'direct_api_enabled' => (int) $r['direct_api_enabled'],
                'integration_tested_at' => $r['integration_tested_at'],
                'last_seen_at' => $r['last_seen_at'],
                'direct_api_error' => $r['direct_api_error'],
                'active_connections' => (int) ($r['active_connections'] ?? 0),
            ];
        }
        $this->json($out);
    }

    private function authorize(string $perm): void
    {
        if (!\App\Core\Auth::can($perm)) {
            Response::abort(403);
        }
    }
}
