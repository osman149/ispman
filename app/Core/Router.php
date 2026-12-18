<?php
declare(strict_types=1);
namespace App\Core;

use App\Middleware\AuthMiddleware;
use App\Middleware\PermissionMiddleware;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, array $handler, array $middleware = [], bool $csrf = true): void
    {
        $regex = preg_replace_callback('#\{(\w+)(?::([^}]+))?\}#', function ($m) {
            $re = $m[2] ?? ($m[1] === 'id' ? '\d+' : '[A-Za-z0-9_\-]+');
            return '(?P<' . $m[1] . '>' . $re . ')';
        }, $pattern);
        $this->routes[] = compact('method', 'regex', 'handler', 'middleware', 'csrf');
    }

    public function get(string $p, array $h, array $mw = []): void { $this->add('GET', $p, $h, $mw); }
    public function post(string $p, array $h, array $mw = [], bool $csrf = true): void { $this->add('POST', $p, $h, $mw, $csrf); }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();
        $allowed = false;

        foreach ($this->routes as $r) {
            if (!preg_match('#^' . $r['regex'] . '$#', $path, $m)) {
                continue;
            }
            if ($r['method'] !== $method) {
                $allowed = true;
                continue;
            }
            if ($method !== 'GET' && $r['csrf'] && !Csrf::verify($request)) {
                Response::abort(419, __('errors.csrf'));
            }
            foreach ($r['middleware'] as $mw) {
                $this->runMiddleware($mw, $request);
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $params = array_map(fn($v) => ctype_digit($v) ? (int) $v : $v, $params);
            [$class, $action] = $r['handler'];
            (new $class($request))->$action(...array_values($params));
            return;
        }
        Response::abort($allowed ? 405 : 404);
    }

    private function runMiddleware(string $mw, Request $request): void
    {
        [$name, $arg] = array_pad(explode(':', $mw, 2), 2, null);
        match ($name) {
            'auth'  => AuthMiddleware::requireLogin(),
            'guest' => AuthMiddleware::requireGuest(),
            'perm'  => PermissionMiddleware::require((string) $arg),
            default => throw new \RuntimeException("Unknown middleware $name"),
        };
    }
}
