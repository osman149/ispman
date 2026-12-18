<?php
declare(strict_types=1);
namespace App\Core;

use App\Services\Logger;

final class App
{
    public static function run(): void
    {
        set_error_handler(static function (int $no, string $str, string $file, int $line): bool {
            if (!(error_reporting() & $no)) { return false; }
            throw new \ErrorException($str, 0, $no, $file, $line);
        });
        $request = new Request();
        try {
            $path = $request->path();
            $api = str_starts_with($path, '/api/');
            if (!$api) { Session::start(); }
            if (!Config::installed() && $api) { Response::json(['ok' => false, 'error' => 'Not installed'], 503); }
            if (!Config::installed() && !str_starts_with($path, '/install') && !str_starts_with($path, '/lang/')) {
                Response::redirect('/install');
            }
            if (Config::installed() && str_starts_with($path, '/install')) {
                Response::abort(404);
            }
            if (!$api) { Lang::init(); }
            $router = new Router();
            require BASE_PATH . '/app/routes.php';
            $router->dispatch($request);
        } catch (\Throwable $e) {
            Logger::error($e->getMessage(), ['file' => $e->getFile() . ':' . $e->getLine(), 'trace' => substr($e->getTraceAsString(), 0, 1500)]);
            if (ob_get_level() > 0) { @ob_end_clean(); }
            $debug = (bool) Config::env('debug', false);
            http_response_code(500);
            if ($request->isAjax() || str_starts_with($request->path(), '/api/')) {
                Response::json(['ok' => false, 'error' => $debug ? $e->getMessage() : __('errors.server')], 500);
            }
            echo View::render('errors/error', ['code' => 500, 'title' => __('errors.server_title'), 'message' => $debug ? $e->getMessage() : __('errors.server')], 'layouts/blank');
        }
    }
}
