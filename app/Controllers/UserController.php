<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response, Session};
use App\Services\AuditService;
use App\Validators\UserValidator;

final class UserController extends Controller
{
    private function roles(): array
    {
        // Only a super administrator may hand out the super_admin role.
        $sql = 'SELECT id, name, slug FROM roles ' . (Auth::user()['role_slug'] === 'super_admin' ? '' : "WHERE slug <> 'super_admin' ") . 'ORDER BY id';
        return Database::all($sql);
    }

    public function index(): void
    {
        $users = Database::all('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.name');
        $this->view('users/index', ['title' => __('nav.users'), 'users' => $users]);
    }

    public function create(): void { $this->view('users/form', ['title' => __('users.add'), 'u' => null, 'roles' => $this->roles()]); }

    public function store(): void
    {
        $d = $this->collect(null, '/users/create');
        $d['password_hash'] = password_hash((string) $this->request->input('password'), PASSWORD_DEFAULT);
        $id = Database::transaction(function () use ($d) {
            $id = Database::insert('users', $d);
            AuditService::log('user.create', 'user', $id, null, $d);
            return $id;
        });
        Session::flash('success', __('users.saved'));
        $this->redirect('/users');
    }

    public function edit(int $id): void
    {
        $u = $this->mustFind($id);
        $this->view('users/form', ['title' => __('users.edit'), 'u' => $u, 'roles' => $this->roles()]);
    }

    public function update(int $id): void
    {
        $old = $this->mustFind($id);
        $d = $this->collect($id, "/users/$id/edit");
        if ($id === Auth::id() && (int) $d['role_id'] !== (int) $old['role_id']) {
            Session::flash('danger', __('users.no_self_role')); $this->redirect("/users/$id/edit");
        }
        if (($pw = (string) $this->request->input('password', '')) !== '') { $d['password_hash'] = password_hash($pw, PASSWORD_DEFAULT); }
        Database::transaction(function () use ($id, $d, $old) {
            Database::update('users', $d, 'id = ?', [$id]);
            AuditService::log('user.update', 'user', $id, $old, $d);
        });
        Auth::user(); // refreshed on next request cycle for the edited user
        Session::flash('success', __('users.saved'));
        $this->redirect('/users');
    }

    public function toggle(int $id): void
    {
        $this->mustFind($id);
        if ($id === Auth::id()) { Session::flash('danger', __('users.no_self_disable')); $this->redirect('/users'); }
        Database::execute('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [$id]);
        AuditService::log('user.toggle', 'user', $id);
        $this->redirect('/users');
    }

    private function mustFind(int $id): array
    {
        $u = Database::one('SELECT u.*, r.slug AS role_slug FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?', [$id]) ?? Response::abort(404);
        if ($u['role_slug'] === 'super_admin' && Auth::user()['role_slug'] !== 'super_admin') { Response::abort(403, __('errors.forbidden')); }
        return $u;
    }

    private function collect(?int $id, string $back): array
    {
        $in = $this->request->post();
        $in['phone'] = \App\Support\Phone::normalize($in['phone'] ?? '') ?? '';
        $this->validate(UserValidator::rules($id), $in, $back);
        $role = Database::one('SELECT slug FROM roles WHERE id = ?', [(int) $in['role_id']]);
        if ($role['slug'] === 'super_admin' && Auth::user()['role_slug'] !== 'super_admin') { Response::abort(403, __('errors.forbidden')); }
        $nz = fn($k) => ($v = trim((string) ($in[$k] ?? ''))) === '' ? null : $v;
        return ['name' => trim($in['name']), 'username' => trim($in['username']), 'email' => $nz('email'), 'phone' => $nz('phone'), 'role_id' => (int) $in['role_id'], 'locale' => $in['locale']];
    }
}
