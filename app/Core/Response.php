<?php
declare(strict_types=1);
namespace App\Core;

final class Response
{
    public static function redirect(string $path): never
    {
        header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
        exit;
    }

    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function abort(int $status, string $message = ''): never
    {
        http_response_code($status);
        $titles = [403 => 'Access denied', 404 => 'Page not found', 419 => 'Session expired', 429 => 'Too many requests', 500 => 'Server error'];
        if ((new Request())->isAjax()) {
            self::json(['ok' => false, 'error' => $message ?: ($titles[$status] ?? 'Error')], $status);
        }
        echo View::render('errors/error', ['code' => $status, 'title' => $titles[$status] ?? 'Error', 'message' => $message], 'layouts/blank');
        exit;
    }
}
