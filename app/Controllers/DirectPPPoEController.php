<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response, Session};
use App\Network\{PPPoEManager, RouterManager};
use App\Services\NetworkJobService;
use App\Support\Paginator;

/**
 * PPPoE subscriber management via direct MikroTik API-SSL.
 */
final class DirectPPPoEController extends Controller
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
        $conns = Paginator::run('c.*, cu.full_name, cu.customer_code, r.name AS router_name, p.name AS package_name, p.download_kbps, p.upload_kbps',
            'connections c JOIN customers cu ON cu.id = c.customer_id JOIN routers r ON r.id = c.router_id JOIN packages p ON p.id = c.package_id WHERE ' . implode(' AND ', $w),
            $p, 'c.id DESC', $this->page(), 25);
        $this->view('direct/pppoe/index', [
            'title' => __('net.pppoe'),
            'active' => 'pppoe',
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
        $packages = Database::all("SELECT * FROM packages WHERE is_active = 1 AND auth_type = 'pppoe' ORDER BY name");
        $this->view('direct/pppoe/form', [
            'title' => __('net.add_pppoe'),
            'active' => 'pppoe',
            'connection' => null,
            'customers' => $customers,
            'routers' => $routers,
            'packages' => $packages,
            'action' => '/direct/pppoe',
            'method' => 'POST',
        ], 'layouts/direct');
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
            'static_ip' => ['nullable', 'max:45'],
            'mac_address' => ['nullable', 'max:17'],
        ];
        $validated = $this->validate($rules, $data, '/direct/pppoe/create');

        // Create connection record
        $pkg = Database::one('SELECT * FROM packages WHERE id = ?', [$validated['package_id']]);
        $router = RouterManager::find((int) $validated['router_id']) ?? Response::abort(404);

        $connId = (int) Database::transaction(function () use ($validated, $pkg, $router) {
            $id = Database::insert('connections', [
                'customer_id' => (int) $validated['customer_id'],
                'package_id' => (int) $validated['package_id'],
                'router_id' => (int) $validated['router_id'],
                'auth_type' => 'pppoe',
                'username' => $validated['username'],
                'password_enc' => $validated['password'],
                'static_ip' => $validated['static_ip'] ?? null,
                'mac_address' => $validated['mac_address'] ?? null,
                'status' => 'pending',
                'provision_state' => 'pending',
            ]);
            Database::update('customers', ['status' => 'active'], 'id = ?', [$validated['customer_id']]);
            return $id;
        });

        // Queue provision job via direct API
        NetworkJobService::enqueue(
            (int) $validated['router_id'],
            'provision',
            [
                'connection_id' => $connId,
                'username' => $validated['username'],
                'password' => $validated['password'],
                'profile' => 'BOL-' . $pkg['code'],
                'static_ip' => $validated['static_ip'] ?? null,
                'mac_address' => $validated['mac_address'] ?? null,
                'download_kbps' => (int) $pkg['download_kbps'],
                'upload_kbps' => (int) $pkg['upload_kbps'],
            ],
            $connId,
            'pppoe:provision:' . $connId,
            8
        );

        Session::flash('success', __('net.pppoe_provision_queued'));
        $this->redirect("/direct/pppoe/$connId");
    }

    public function show(int $id): void
    {
        $this->authorize('network.view');
        $conn = Database::one('SELECT c.*, cu.full_name, cu.customer_code, r.name AS router_name, r.lan_host, r.api_port, p.name AS package_name, p.download_kbps, p.upload_kbps
            FROM connections c JOIN customers cu ON cu.id = c.customer_id JOIN routers r ON r.id = c.router_id JOIN packages p ON p.id = c.package_id WHERE c.id = ?', [$id]) ?? Response::abort(404);
        $sessions = Database::all('SELECT * FROM active_sessions WHERE router_id = ? AND username = ? AND auth_type = \'pppoe\' ORDER BY updated_at DESC LIMIT 5', [(int) $conn['router_id'], $conn['username']]);
        $history = Database::all('SELECT * FROM session_history WHERE router_id = ? AND username = ? ORDER BY started_at DESC LIMIT 10', [(int) $conn['router_id'], $conn['username']]);
        $this->view('direct/pppoe/show', [
            'title' => $conn['username'],
            'active' => 'pppoe',
            'connection' => $conn,
            'sessions' => $sessions,
            'history' => $history,
        ], 'layouts/direct');
    }

    public function edit(int $id): void
    {
        $this->authorize('network.operate');
        $conn = Database::one('SELECT * FROM connections WHERE id = ?', [$id]) ?? Response::abort(404);
        $packages = Database::all("SELECT * FROM packages WHERE is_active = 1 AND auth_type = 'pppoe' ORDER BY name");
        $routers = RouterManager::all(true);
        $this->view('direct/pppoe/form', [
            'title' => __('net.edit_pppoe', ['user' => $conn['username']]),
            'active' => 'pppoe',
            'connection' => $conn,
            'packages' => $packages,
            'routers' => $routers,
            'action' => "/direct/pppoe/$id",
            'method' => 'POST',
        ], 'layouts/direct');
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
            'static_ip' => ['nullable', 'max:45'],
            'mac_address' => ['nullable', 'max:17'],
        ];
        $validated = $this->validate($rules, $data, "/direct/pppoe/$id/edit");

        $changes = [];
        if (isset($data['package_id']) && (int) $data['package_id'] !== (int) $conn['package_id']) {
            $pkg = Database::one('SELECT * FROM packages WHERE id = ?', [$data['package_id']]);
            $changes['download_kbps'] = (int) $pkg['download_kbps'];
            $changes['upload_kbps'] = (int) $pkg['upload_kbps'];
            $changes['profile'] = 'BOL-' . $pkg['code'];
            Database::update('connections', ['package_id' => (int) $data['package_id']], 'id = ?', [$id]);
        }
        if (isset($data['username']) && $data['username'] !== $conn['username']) {
            $changes['username'] = $data['username'];
        }
        if (isset($data['password']) && $data['password'] !== '') {
            $changes['password'] = $data['password'];
        }
        if (isset($data['static_ip'])) {
            $changes['static_ip'] = $data['static_ip'] ?? null;
        }
        if (isset($data['mac_address'])) {
            $changes['mac_address'] = $data['mac_address'] ?? null;
        }

        Database::update('connections', [
            'username' => $validated['username'],
            'static_ip' => $validated['static_ip'] ?? null,
            'mac_address' => $validated['mac_address'] ?? null,
            'password_enc' => $validated['password'] ?? $conn['password_enc'],
        ], 'id = ?', [$id]);

        // Queue update_rate job if rate changed
        if ($changes !== []) {
            NetworkJobService::enqueue(
                (int) $conn['router_id'],
                'update_rate',
                ['connection_id' => $id, 'username' => $validated['username'], 'download_kbps' => $changes['download_kbps'] ?? (int) $conn['download_kbps'] ?? 0, 'upload_kbps' => $changes['upload_kbps'] ?? (int) $conn['upload_kbps'] ?? 0],
                $id,
                'pppoe:update_rate:' . $id,
                5
            );
            Database::update('connections', ['provision_state' => 'pending'], 'id = ?', [$id]);
        }

        Session::flash('success', __('net.pppoe_updated'));
        $this->redirect("/direct/pppoe/$id");
    }

    public function status(int $id): void
    {
        $this->authorize('network.operate');
        $conn = Database::one('SELECT * FROM connections WHERE id = ?', [$id]) ?? Response::abort(404);
        $router = RouterManager::find((int) $conn['router_id']) ?? Response::abort(404);
        $enable = (string) ($this->request->input('enable') ?? '1') === '1';

        if ($conn['auth_type'] === 'pppoe') {
            $result = PPPoEManager::setEnabled($router, $conn['username'], $enable);
        } else {
            $result = ['ok' => false, 'error' => 'Use hotspot controller for hotspot connections'];
        }

        Database::update('connections', ['status' => $enable ? 'active' : 'suspended'], 'id = ?', [$id]);
        Session::flash($result['ok'] ? 'success' : 'danger', $result['ok'] ? __('net.pppoe_status_updated') : __('net.pppoe_status_failed', ['error' => $result['error']]));
        $this->redirect("/direct/pppoe/$id");
    }

    public function destroy(int $id): void
    {
        $this->authorize('network.operate');
        $conn = Database::one('SELECT * FROM connections WHERE id = ?', [$id]) ?? Response::abort(404);
        $router = RouterManager::find((int) $conn['router_id']) ?? Response::abort(404);

        // Remove from router first
        PPPoEManager::remove($router, $conn['username']);
        Database::delete('connections', 'id = ?', [$id]);
        Session::flash('success', __('net.pppoe_removed'));
        $this->redirect('/direct/pppoe');
    }

    public function kick(int $id): void
    {
        $this->authorize('network.operate');
        $s = Database::one('SELECT * FROM active_sessions WHERE id = ?', [$id]) ?? Response::abort(404);
        $router = RouterManager::find((int) $s['router_id']) ?? Response::abort(404);
        $result = PPPoEManager::disconnect($router, $s['username']);
        Session::flash($result['ok'] ? 'success' : 'danger', $result['ok'] ? __('net.kick_queued') : __('net.kick_failed', ['error' => $result['error']]));
        $this->redirect('/direct/pppoe');
    }

    private function authorize(string $perm): void
    {
        if (!Auth::can($perm)) {
            Response::abort(403);
        }
    }
}
