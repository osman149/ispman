<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Config, Database, Request};

/** Bearer-token authentication for the BOL Network Agent. Tokens are random, shown once, stored only as SHA-256. */
final class AgentAuth
{
    public static function authenticate(Request $r): array
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        if (!$https && !Config::env('agent_allow_http', false)) { throw new ApiException('HTTPS is required', 403); }

        $raw = $r->header('X-BOL-Token') ?? '';
        if ($raw === '' && preg_match('/^Bearer\s+(\S+)$/i', (string) ($r->header('Authorization') ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''), $m)) { $raw = $m[1]; }
        $ip = $r->ip();
        if ((int) Database::value("SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND ip = ? AND username LIKE 'agent:%' AND created_at > (NOW() - INTERVAL 15 MINUTE)", [$ip]) >= 20) {
            throw new ApiException('Too many failed attempts', 429);
        }
        if (!preg_match('/^bolagent_([a-f0-9]{8})_([a-f0-9]{64})$/', $raw, $m)) { self::fail('?', $ip); }
        $agent = Database::one('SELECT * FROM agents WHERE token_prefix = ?', [$m[1]]);
        if (!$agent || !hash_equals((string) $agent['token_hash'], hash('sha256', $m[2]))) { self::fail($m[1], $ip); }
        if (!(int) $agent['is_active']) { throw new ApiException('Agent disabled', 403); }
        if ($agent['allowed_ips'] && !self::ipAllowed($ip, (string) $agent['allowed_ips'])) { AuditService::log('agent.ip_denied', 'agent', $agent['id'], null, ['ip' => $ip], null); throw new ApiException('IP not allowed', 403); }

        $ver = mb_substr((string) ($r->header('X-BOL-Agent-Version') ?? ''), 0, 20) ?: $agent['agent_version'];
        Database::update('agents', ['last_seen_at' => date('Y-m-d H:i:s'), 'last_seen_ip' => $ip, 'agent_version' => $ver], 'id = ?', [$agent['id']]);
        return $agent;
    }

    private static function fail(string $prefix, string $ip): never
    {
        Database::insert('login_attempts', ['username' => 'agent:' . $prefix, 'ip' => $ip, 'success' => 0]);
        throw new ApiException('Invalid agent token', 401);
    }

    public static function ipAllowed(string $ip, string $list): bool
    {
        foreach (array_filter(array_map('trim', explode(',', $list))) as $rule) {
            if (!str_contains($rule, '/')) { if ($rule === $ip) { return true; } continue; }
            [$net, $bits] = explode('/', $rule, 2);
            $a = @inet_pton($ip); $b = @inet_pton($net);
            if ($a === false || $b === false || strlen($a) !== strlen($b)) { continue; }
            $bits = (int) $bits; $full = intdiv($bits, 8); $rem = $bits % 8;
            if (substr($a, 0, $full) !== substr($b, 0, $full)) { continue; }
            if ($rem === 0) { return true; }
            $mask = (0xFF << (8 - $rem)) & 0xFF;
            if ((ord($a[$full]) & $mask) === (ord($b[$full]) & $mask)) { return true; }
        }
        return false;
    }
}
