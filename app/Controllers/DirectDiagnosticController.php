<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response};

/**
 * Hosting connectivity diagnostic for direct MikroTik API-SSL.
 *
 * Verifies the cPanel server can reach routers via outbound TCP/SSL,
 * PHP OpenSSL/sockets are available, and cron CLI works.
 */
final class DirectDiagnosticController extends Controller
{
    public function index(): void
    {
        $this->authorize('settings.manage');
        $results = [
            'php_version' => $this->checkPhpVersion(),
            'openssl' => $this->checkOpenSsl(),
            'sockets' => $this->checkSockets(),
            'pdo_mysql' => $this->checkPdoMysql(),
            'cli_available' => $this->checkCli(),
            'outbound_tcp' => $this->checkOutboundTcp(),
            'outbound_ssl' => $this->checkOutboundSsl(),
            'routers_reachable' => $this->checkRouters(),
        ];
        $allPass = !array_filter($results, fn($r) => $r['status'] !== 'pass');
        $this->view('direct/diagnostic/index', [
            'title' => __('net.diagnostic'),
            'results' => $results,
            'all_pass' => $allPass,
        ], 'layouts/direct');
    }

    /** AJAX: test connection to a specific router host:port. */
    public function testRouter(): void
    {
        $this->authorize('settings.manage');
        if (!$this->request->isAjax()) {
            Response::abort(403);
        }
        $host = (string) ($this->request->input('host') ?? '');
        $port = (int) ($this->request->input('port') ?? 8729);
        $timeout = (int) ($this->request->input('timeout') ?? 5);

        $start = microtime(true);
        $ok = false;
        $error = null;
        $fp = @stream_socket_client('tls://' . $host . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
        if ($fp !== false) {
            $ok = true;
            @fclose($fp);
        } else {
            $error = "{$errstr} ({$errno})";
        }
        $this->json([
            'ok' => $ok,
            'host' => $host,
            'port' => $port,
            'latency_ms' => round((microtime(true) - $start) * 1000, 1),
            'error' => $error,
        ]);
    }

    private function checkPhpVersion(): array
    {
        $v = PHP_VERSION;
        $pass = version_compare($v, '8.2.0', '>=');
        return ['name' => 'PHP Version', 'status' => $pass ? 'pass' : 'fail', 'detail' => $v, 'required' => '>= 8.2.0'];
    }

    private function checkOpenSsl(): array
    {
        $pass = extension_loaded('openssl');
        return ['name' => 'OpenSSL Extension', 'status' => $pass ? 'pass' : 'fail', 'detail' => $pass ? 'loaded' : 'not loaded', 'required' => 'required for API-SSL'];
    }

    private function checkSockets(): array
    {
        $pass = extension_loaded('sockets') || function_exists('stream_socket_client');
        return ['name' => 'Socket Streams', 'status' => $pass ? 'pass' : 'fail', 'detail' => $pass ? 'available' : 'not available', 'required' => 'required for TCP connections'];
    }

    private function checkPdoMysql(): array
    {
        $pass = extension_loaded('pdo_mysql');
        return ['name' => 'PDO MySQL', 'status' => $pass ? 'pass' : 'fail', 'detail' => $pass ? 'loaded' : 'not loaded', 'required' => 'required for database'];
    }

    private function checkCli(): array
    {
        $pass = PHP_SAPI === 'cli' || is_executable('/usr/local/bin/php') || is_executable('/usr/bin/php') || is_executable('C:\xampp\php\php.exe');
        return ['name' => 'PHP CLI', 'status' => $pass ? 'pass' : 'warn', 'detail' => $pass ? 'available' : 'not found', 'required' => 'required for cron jobs'];
    }

    private function checkOutboundTcp(): array
    {
        // Try a known public DNS to test outbound TCP (port 53)
        $start = microtime(true);
        $fp = @stream_socket_client('tcp://8.8.8.8:53', $errno, $errstr, 5, STREAM_CLIENT_CONNECT);
        $ok = $fp !== false;
        if ($fp !== false) { @fclose($fp); }
        return ['name' => 'Outbound TCP', 'status' => $ok ? 'pass' : 'fail', 'detail' => $ok ? 'reachable' : $errstr, 'latency_ms' => round((microtime(true) - $start) * 1000, 1), 'required' => 'required to reach routers'];
    }

    private function checkOutboundSsl(): array
    {
        $start = microtime(true);
        $ctx = stream_context_create(['ssl' => ['verify_peer' => false]]);
        $fp = @stream_socket_client('tls://8.8.8.8:443', $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $ctx);
        $ok = $fp !== false;
        if ($fp !== false) { @fclose($fp); }
        return ['name' => 'Outbound SSL (443)', 'status' => $ok ? 'pass' : 'fail', 'detail' => $ok ? 'reachable' : $errstr, 'latency_ms' => round((microtime(true) - $start) * 1000, 1), 'required' => 'required for API-SSL (8729)'];
    }

    private function checkRouters(): array
    {
        $routers = Database::all('SELECT id, name, lan_host, api_port FROM routers WHERE is_active = 1 LIMIT 5');
        $results = [];
        foreach ($routers as $r) {
            $fp = @stream_socket_client('tls://' . $r['lan_host'] . ':' . (int) $r['api_port'], $errno, $errstr, 3, STREAM_CLIENT_CONNECT);
            $results[] = [
                'router' => $r['name'],
                'host' => $r['lan_host'] . ':' . $r['api_port'],
                'reachable' => $fp !== false,
                'error' => $fp === false ? $errstr : null,
            ];
            if ($fp !== false) { @fclose($fp); }
        }
        return ['name' => 'Router Reachability', 'status' => count($results) === 0 ? 'warn' : 'pass', 'detail' => $results, 'required' => 'direct API-SSL to routers'];
    }

    private function authorize(string $perm): void
    {
        if (!Auth::can($perm)) {
            Response::abort(403);
        }
    }
}
