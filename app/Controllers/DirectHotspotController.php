<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response, Session};
use App\Network\{HotspotManager, RouterManager};
use App\Services\NetworkJobService;
use App\Support\Paginator;

/**
 * Hotspot subscriber management via direct MikroTik API-SSL.
 */
final class DirectHotspotController extends Controller
{
    public function index(): void
    {
        $this->authorize('network.view');
        $f = $this->request->queryAll(['q', 'router_id', 'status']);
        $w = ['1=1']; $p = [];
        if (($f['q'] ?? '') !== '') {
            $l = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w[] = '(c.username LIKE ? OR cu.full_name LIKE ? OR cu.customer_code LIKE ?)';
            array_push($p, $l, $l, $l);
        }
        if (($f['router_id'] ?? '') !== '') { $w[] = 'c.router_id = ?'; $p[] = (int) $f['router_id']; }
        if (in_array($f['status'] ?? '', ['pending', 'active', 'suspended', 'disabled'], true)) {
            $w[] = 'c.status = ?'; $p[] = $f['status'];
        }
        $conns = Paginator::run('c.*, cu.full_name, cu.customer_code, r.name AS router_name, p.name AS package_name',
            'connections c JOIN customers cu ON cu.id = c.customer_id JOIN routers r ON r.id = c.router_id JOIN packages p ON p.id = c.package_id WHERE ' . implode(' AND ', $w),
            $p, 'c.id DESC', $this->page(), 25);
        $this->view('direct/hotspot/index', [
            'title' => __('net.hotspot'),
            'active' => 'hotspot',
            'connections' => $conns,
            'filters' => $f,
            'routers' => RouterManager::all(true),
        ], 'layouts/direct');
    }

    public function create(): void
    {
        $this->authorize('network.operate');
        $customers = Database::all('SELECT id, customer_code, full_name FROM customers WHERE status IN (\'active\',\'pending_install\') ORDER BY full_name');
        $routers = RouterManager::all(true);
        $packages = Database::all("SELECT * FROM packages WHERE is_active = 1 AND auth_type IN ('hotspot','both') ORDER BY name");
        $this->view('direct/hotspot/form', [
            'title' => __('net.add_hotspot'),
            'connection' => null,
            'customers' => $customers,
            'routers' => $routers,
            'packages' => $packages,
            'action' => '/direct/hotspot',
            'method' => 'POST',
        ]);
    }

    public function store(): void
    {
        $this->authorize('network.operate');
        $data = $this->request->all();
        $rules = [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'router_id' => ['required', 'integer', 'exists:routers,id'],
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'username' => ['required', 'max:80'],
            'password' => ['required', 'max:128'],
            'uptime_limit_seconds' => ['nullable', 'integer', 'min:0'],
            'data_limit_mb' => ['nullable', 'integer', 'min:0'],
        ];
        $validated = $this->validate($rules, $data, '/direct/hotspot/create');

        $pkg = Database::one('SELECT * FROM packages WHERE id = ?', [$validated['package_id']]);
        $router = RouterManager::find((int) $validated['router_id']) ?? Response::abort(404);

        $connId = (int) Database::transaction(function () use ($validated, $pkg, $router) {
            $id = Database::insert('connections', [
                'customer_id' => (int) $validated['customer_id'],
                'package_id' => (int) $validated['package_id'],
                'router_id' => (int) $validated['router_id'],
                'auth_type' => 'hotspot',
                'username' => $validated['username'],
                'password_enc' => $validated['password'],
                'static_ip' => null,
                'mac_address' => null,
                'status' => 'pending',
                'provision_state' => 'pending',
            ]);
            Database::update('customers', ['status' => 'active'], 'id = ?', [$validated['customer_id']]);
            return $id;
        });

        NetworkJobService::enqueue(
            (int) $validated['router_id'],
            'provision',
            [
                'connection_id' => $connId,
                'username' => $validated['username'],
                'password' => $validated['password'],
                'profile' => 'BOL-' . $pkg['code'],
                'uptime_limit_seconds' => (int) ($validated['uptime_limit_seconds'] ?? 0),
                'data_limit_mb' => (int) ($validated['data_limit_mb'] ?? 0),
                'download_kbps' => (int) $pkg['download_kbps'],
                'upload_kbps' => (int) $pkg['upload_kbps'],
            ],
            $connId,
            'hotspot:provision:' . $connId,
            8
        );

        Session::flash('success', __('net.hotspot_provision_queued'));
        $this->redirect("/direct/hotspot/$connId");
    }

    public function show(int $id): void
    {
        $this->authorize('network.view');
        $conn = Database::one('SELECT c.*, cu.full_name, cu.customer_code, r.name AS router_name, r.lan_host, p.name AS package_name
            FROM connections c JOIN customers cu ON cu.id = c.customer_id JOIN routers r ON r.id = c.router_id JOIN packages p ON p.id = c.package_id WHERE c.id = ?', [$id]) ?? Response::abort(404);
        $sessions = Database::all('SELECT * FROM active_sessions WHERE router_id = ? AND username = ? AND auth_type = \'hotspot\' ORDER BY updated_at DESC LIMIT 5', [(int) $conn['router_id'], $conn['username']]);
        $this->view('direct/hotspot/show', [
            'title' => $conn['username'],
            'connection' => $conn,
            'sessions' => $sessions,
        ]);
    }

    public function edit(int $id): void
    {
        $this->authorize('network.operate');
        $conn = Database::one('SELECT * FROM connections WHERE id = ?', [$id]) ?? Response::abort(404);
        $packages = Database::all("SELECT * FROM packages WHERE is_active = 1 AND auth_type IN ('hotspot','both') ORDER BY name");
        $routers = RouterManager::all(true);
        $this->view('direct/hotspot/form', [
            'title' => __('net.edit_hotspot', ['user' => $conn['username']]),
            'connection' => $conn,
            'packages' => $packages,
            'routers' => $routers,
            'action' => "/direct/hotspot/$id",
            'method' => 'POST',
        ]);
    }

    public function update(int $id): void
    {
        $this->authorize('network.operate');
        $conn = Database::one('SELECT * FROM connections WHERE id = ?', [$id]) ?? Response::abort(404);
        $data = $this->request->all();
        $rules = [
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'username' => ['required', 'max:80'],
            'password' => ['nullable', 'max:128'],
            'uptime_limit_seconds' => ['nullable', 'integer', 'min:0'],
            'data_limit_mb' => ['nullable', 'integer', 'min:0'],
        ];
        $validated = $this->validate($rules, $data, "/direct/hotspot/$id/edit");

        $changes = [];
        if (isset($data['package_id']) && (int) $data['package_id'] !== (int) $conn['package_id']) {
            $pkg = Database::one('SELECT * FROM packages WHERE id = ?', [$data['package_id']]);
            Database::update('connections', ['package_id' => (int) $data['package_id']], 'id = ?', [$id]);
        }
        if (isset($data['username']) && $data['username'] !== $conn['username']) {
            $changes['username'] = $data['username'];
        }
        if (isset($data['password']) && $data['password'] !== '') {
            $changes['password'] = $data['password'];
        }

        Database::update('connections', [
            'username' => $validated['username'],
            'password_enc' => $validated['password'] ?? $conn['password_enc'],
        ], 'id = ?', [$id]);

        if ($changes !== [] || isset($data['uptime_limit_seconds']) || isset($data['data_limit_mb'])) {
            NetworkJobService::enqueue(
                (int) $conn['router_id'],
                'update_rate',
                ['connection_id' => $id, 'username' => $validated['username'], 'auth_type' => 'hotspot', 'uptime_limit_seconds' => (int) ($data['uptime_limit_seconds'] ?? 0), 'data_limit_mb' => (int) ($data['data_limit_mb'] ?? 0)],
                $id,
                'hotspot:update_rate:' . $id,
                5
            );
            Database::update('connections', ['provision_state' => 'pending'], 'id = ?', [$id]);
        }

        Session::flash('success', __('net.hotspot_updated'));
        $this->redirect("/direct/hotspot/$id");
    }

    public function status(int $id): void
    {
        $this->authorize('network.operate');
        $conn = Database::one('SELECT * FROM connections WHERE id = ?', [$id]) ?? Response::abort(404);
        $router = RouterManager::find((int) $conn['router_id']) ?? Response::abort(404);
        $enable = (string) ($this->request->input('enable') ?? '1') === '1';

        $result = HotspotManager::setEnabled($router, $conn['username'], $enable);
        Database::update('connections', ['status' => $enable ? 'active' : 'suspended'], 'id = ?', [$id]);
        Session::flash($result['ok'] ? 'success' : 'danger', $result['ok'] ? __('net.hotspot_status_updated') : __('net.hotspot_status_failed', ['error' => $result['error']]));
        $this->redirect("/direct/hotspot/$id");
    }

    public function destroy(int $id): void
    {
        $this->authorize('network.operate');
        $conn = Database::one('SELECT * FROM connections WHERE id = ?', [$id]) ?? Response::abort(404);
        $router = RouterManager::find((int) $conn['router_id']) ?? Response::abort(404);

        HotspotManager::remove($router, $conn['username']);
        Database::delete('connections', 'id = ?', [$id]);
        Session::flash('success', __('net.hotspot_removed'));
        $this->redirect('/direct/hotspot');
    }

    public function kick(int $id): void
    {
        $this->authorize('network.operate');
        $s = Database::one('SELECT * FROM active_sessions WHERE id = ?', [$id]) ?? Response::abort(404);
        $router = RouterManager::find((int) $s['router_id']) ?? Response::abort(404);
        $result = HotspotManager::disconnect($router, $s['username']);
        Session::flash($result['ok'] ? 'success' : 'danger', $result['ok'] ? __('net.kick_queued') : __('net.kick_failed', ['error' => $result['error']]));
        $this->redirect('/direct/hotspot');
    }

    private function authorize(string $perm): void
    {
        if (!Auth::can($perm)) {
            Response::abort(403);
        }
    }
}
