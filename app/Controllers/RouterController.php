<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Response, Session};
use App\Models\RouterNode;
use App\Services\{AuditService, NetworkJobService};
use App\Validators\RouterValidator;

final class RouterController extends Controller
{
    private function agents(): array { return Database::all('SELECT id, name FROM agents WHERE is_active = 1 ORDER BY name'); }

    public function index(): void
    {
        $this->view('routers/index', ['title' => __('nav.routers'), 'routers' => RouterNode::all()]);
    }

    public function create(): void
    {
        $this->view('routers/form', ['title' => __('routers.add'), 'router' => null, 'agents' => $this->agents()]);
    }

    public function store(): void
    {
        $id = RouterNode::save(null, ...$this->collect(null, '/routers/create'));
        Session::flash('success', __('routers.saved'));
        $this->redirect("/routers/$id");
    }

    public function show(int $id): void
    {
        $r = RouterNode::find($id) ?? Response::abort(404);
        $this->view('routers/show', [
            'title' => $r['name'], 'router' => $r, 'jobs' => \App\Services\NetworkJobService::recentForRouter($id),
            'agent' => $r['agent_id'] ? Database::one('SELECT id, name, last_seen_at FROM agents WHERE id = ?', [$r['agent_id']]) : null,
            'health' => Database::one('SELECT * FROM router_health_logs WHERE router_id = ? ORDER BY id DESC LIMIT 1', [$id]),
            'connections' => (int) Database::value('SELECT COUNT(*) FROM connections WHERE router_id = ?', [$id]),
            'series' => array_reverse(Database::all('SELECT recorded_at, cpu_load, active_pppoe, active_hotspot, reachable FROM router_health_logs WHERE router_id = ? AND recorded_at > DATE_SUB(NOW(), INTERVAL 24 HOUR) ORDER BY id DESC LIMIT 288', [$id])),
            'sessionCount' => (int) Database::value('SELECT COUNT(*) FROM active_sessions WHERE router_id = ?', [$id]),
            'pendingSync' => (int) Database::value("SELECT COUNT(*) FROM connections WHERE router_id = ? AND provision_state IN ('pending','failed') AND status <> 'pending'", [$id]),
        ]);
    }

    public function edit(int $id): void
    {
        $r = RouterNode::find($id) ?? Response::abort(404);
        $this->view('routers/form', ['title' => __('routers.edit'), 'router' => $r, 'agents' => $this->agents()]);
    }

    public function update(int $id): void
    {
        RouterNode::find($id) ?? Response::abort(404);
        RouterNode::save($id, ...$this->collect($id, "/routers/$id/edit"));
        Session::flash('success', __('routers.saved'));
        $this->redirect("/routers/$id");
    }

    public function test(int $id): void
    {
        $r = RouterNode::find($id) ?? Response::abort(404);
        try {
            NetworkJobService::enqueue($id, 'test_connection', [], null, "test:$id:" . date('YmdHi'), 1);
            Session::flash('success', __('routers.test_queued'));
        } catch (\DomainException $e) {
            Session::flash('danger', $e->getMessage());
        }
        $this->redirect("/routers/$id");
    }

    /** Per-router automatic operations may only be enabled after a passed integration test. */
    public function toggleAutoOps(int $id): void
    {
        $r = RouterNode::find($id) ?? Response::abort(404);
        $enable = !(int) $r['auto_ops_enabled'];
        if ($enable && !$r['integration_tested_at']) {
            Session::flash('danger', __('routers.test_first'));
            $this->redirect("/routers/$id");
        }
        Database::update('routers', ['auto_ops_enabled' => $enable ? 1 : 0], 'id = ?', [$id]);
        AuditService::log('router.auto_ops', 'router', $id, ['auto_ops_enabled' => (int) $r['auto_ops_enabled']], ['auto_ops_enabled' => (int) $enable]);
        $this->redirect("/routers/$id");
    }

    public function toggle(int $id): void
    {
        RouterNode::find($id) ?? Response::abort(404);
        Database::execute('UPDATE routers SET is_active = 1 - is_active, auto_ops_enabled = 0 WHERE id = ?', [$id]);
        AuditService::log('router.toggle', 'router', $id);
        $this->redirect('/routers');
    }

    /** @return array{0:array,1:?string} */
    private function collect(?int $id, string $back): array
    {
        $in = $this->request->post();
        $this->validate(RouterValidator::rules($id, $id === null), $in, $back);
        $nz = fn($k) => ($v = trim((string) ($in[$k] ?? ''))) === '' ? null : $v;
        return [[
            'name' => trim($in['name']), 'lan_host' => trim($in['lan_host']), 'api_port' => (int) $in['api_port'], 'api_ssl' => !empty($in['api_ssl']) ? 1 : 0,
            'ros_version' => $in['ros_version'], 'credential_mode' => $in['credential_mode'], 'agent_id' => $nz('agent_id'), 'location' => $nz('location'),
            'api_username' => $nz('api_username'), 'supports_pppoe' => !empty($in['supports_pppoe']) ? 1 : 0, 'supports_hotspot' => !empty($in['supports_hotspot']) ? 1 : 0,
        ], $in['api_password'] ?? null];
    }
}
