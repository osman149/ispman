<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Response, Session};
use App\Services\AuditService;

/** Registers BOL Network Agents. Only a SHA-256 of the token is stored; the token is shown once. */
final class AgentController extends Controller
{
    public function index(): void
    {
        $agents = Database::all('SELECT a.*, (SELECT COUNT(*) FROM routers r WHERE r.agent_id = a.id) AS router_count FROM agents a ORDER BY a.name');
        $this->view('agents/index', ['title' => __('nav.agents'), 'agents' => $agents, 'newToken' => Session::get('_new_agent_token')]);
        Session::forget('_new_agent_token');
    }

    public function store(): void
    {
        $name = trim((string) $this->request->input('name', ''));
        $ips = trim((string) $this->request->input('allowed_ips', ''));
        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) { $errors['name'] = __('validation.required'); }
        foreach (array_filter(array_map('trim', explode(',', $ips))) as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP)) { $errors['allowed_ips'] = __('validation.ip'); }
        }
        if ($errors) { Session::flashInput($this->request->post(), $errors); Session::flash('danger', __('errors.fix_form')); $this->redirect('/agents'); }
        $this->issue(null, $name, $ips);
        $this->redirect('/agents');
    }

    public function rotate(int $id): void
    {
        $a = Database::one('SELECT * FROM agents WHERE id = ?', [$id]) ?? Response::abort(404);
        $this->issue($id, $a['name'], (string) $a['allowed_ips']);
        $this->redirect('/agents');
    }

    public function toggle(int $id): void
    {
        Database::one('SELECT id FROM agents WHERE id = ?', [$id]) ?? Response::abort(404);
        Database::execute('UPDATE agents SET is_active = 1 - is_active WHERE id = ?', [$id]);
        AuditService::log('agent.toggle', 'agent', $id);
        $this->redirect('/agents');
    }

    private function issue(?int $id, string $name, string $ips): void
    {
        $isNew = $id === null;
        $prefix = bin2hex(random_bytes(4));
        $secret = bin2hex(random_bytes(32));
        $row = ['name' => $name, 'token_prefix' => $prefix, 'token_hash' => hash('sha256', $secret), 'allowed_ips' => $ips !== '' ? $ips : null];
        if ($id) { Database::update('agents', $row, 'id = ?', [$id]); } else { $id = Database::insert('agents', $row); }
        AuditService::log($isNew ? 'agent.create' : 'agent.token_issued', 'agent', $id, null, ['name' => $name, 'prefix' => $prefix]);
        Session::set('_new_agent_token', "bolagent_{$prefix}_{$secret}");
        Session::flash('success', __('agents.token_created'));
    }
}
