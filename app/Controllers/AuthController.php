<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Lang, Response, Session};
use App\Services\AuditService;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->view('auth/login', [], 'layouts/blank');
    }

    public function login(): void
    {
        $username = trim((string) $this->request->input('username', ''));
        $password = (string) $this->request->input('password', '');
        $res = Auth::attempt($username, $password, $this->request->ip());
        if (!$res['ok']) {
            AuditService::log('auth.login_failed', 'user', null, null, ['username' => mb_substr($username, 0, 60)], null);
            Session::flash('danger', $res['error']);
            Session::flashInput(['username' => $username]);
            $this->redirect('/login');
        }
        AuditService::log('auth.login', 'user', $res['user']['id']);
        $this->redirect('/');
    }

    public function logout(): void
    {
        $id = Auth::id();
        AuditService::log('auth.logout', 'user', $id);
        Auth::logout();
        Session::start();
        $this->redirect('/login');
    }

    public function locale(string $code): void
    {
        Lang::set($code);
        if (Auth::check()) {
            \App\Core\Database::update('users', ['locale' => Lang::locale()], 'id = ?', [Auth::id()]);
        }
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = parse_url($ref, PHP_URL_HOST);
        Response::redirect($host && $host === ($_SERVER['HTTP_HOST'] ?? '') ? $ref : '/');
    }
}
