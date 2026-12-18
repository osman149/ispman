<?php
declare(strict_types=1);

final class ServerApiException extends RuntimeException
{
    public int $status = 0;
}

/** HTTPS client for the BOL server (streams only: no cURL dependency; certificate verification ON by default). */
final class ServerApi
{
    public function __construct(private string $baseUrl, private string $token, private string $version, private array $opts = []) {}

    /** @return array<string,mixed> decoded JSON body */
    public function call(string $method, string $path, ?array $body = null): array
    {
        $url = rtrim($this->baseUrl, '/') . $path;
        if (stripos($url, 'https://') !== 0 && empty($this->opts['allow_insecure_http'])) {
            throw new ServerApiException('Refusing to talk to the server over plain HTTP (set allow_insecure_http only for local testing)');
        }
        $headers = ['Content-Type: application/json', 'Accept: application/json', 'X-BOL-Token: ' . $this->token, 'X-BOL-Agent-Version: ' . $this->version, 'User-Agent: BOL-Agent/' . $this->version];
        $http = ['method' => $method, 'header' => implode("\r\n", $headers), 'timeout' => (int) ($this->opts['timeout'] ?? 30), 'ignore_errors' => true];
        if ($body !== null) { $http['content'] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
        $ssl = ['verify_peer' => true, 'verify_peer_name' => true];
        if (!empty($this->opts['ca_file'])) { $ssl['cafile'] = $this->opts['ca_file']; }
        $raw = @file_get_contents($url, false, stream_context_create(['http' => $http, 'ssl' => $ssl]));
        if ($raw === false) { throw new ServerApiException('Cannot reach server: ' . (error_get_last()['message'] ?? 'unknown error')); }
        $status = 0;
        foreach ($http_response_header ?? [] as $h) { if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) { $status = (int) $m[1]; } }
        $json = json_decode($raw, true);
        if (!is_array($json)) { $e = new ServerApiException("Server returned HTTP $status with a non-JSON body"); $e->status = $status; throw $e; }
        if ($status >= 400 || empty($json['ok'])) { $e = new ServerApiException(($json['error'] ?? 'Server error') . " (HTTP $status)"); $e->status = $status; throw $e; }
        return $json;
    }

    public function poll(array $routerIds, int $max): array { return $this->call('POST', '/api/agent/poll', ['routers' => $routerIds, 'max_jobs' => $max]); }

    public function result(int $jobId, string $leaseToken, array $outcome): array
    {
        return $this->call('POST', "/api/agent/jobs/$jobId/result", ['lease_token' => $leaseToken, 'success' => $outcome['success'], 'result' => $outcome['result'] ?? new stdClass(), 'error' => $outcome['error'] ?? null, 'permanent' => $outcome['permanent'] ?? false]);
    }

    public function health(array $routers): array { return $this->call('POST', '/api/agent/health', ['routers' => $routers]); }
    public function ping(): array { return $this->call('GET', '/api/agent/ping'); }
}
