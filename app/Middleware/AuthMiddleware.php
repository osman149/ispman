<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\{Auth, Request, Response};

final class AuthMiddleware
{
    public static function requireLogin(): void
    {
        if (!Auth::check()) {
            if ((new Request())->isAjax()) {
                Response::json(['ok' => false, 'error' => 'Unauthenticated'], 401);
            }
            Response::redirect('/login');
        }
    }

    public static function requireGuest(): void
    {
        if (Auth::check()) {
            Response::redirect('/');
        }
    }
}
