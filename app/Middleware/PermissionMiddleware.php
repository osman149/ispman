<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\{Auth, Response};

final class PermissionMiddleware
{
    public static function require(string $permission): void
    {
        AuthMiddleware::requireLogin();
        if (!Auth::can($permission)) {
            \App\Services\AuditService::log('access.denied', null, null, null, ['permission' => $permission]);
            Response::abort(403, __('errors.forbidden'));
        }
    }
}
