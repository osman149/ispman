<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\Auth;

/**
 * Phase 4 — AI Rate Limiting & Usage Quotas
 *
 * Enforces per-user, per-provider, and global limits:
 *   - Requests per minute/hour/day
 *   - Token quotas per day/month
 *   - Cost ceilings (USD)
 *   - Automatic fallback to local engine when limits exceeded
 */
final class AiRateLimiter
{
    // Default limits (can be overridden via ai_settings)
    public const DEFAULT_LIMITS = [
        'requests_per_minute'   => 20,
        'requests_per_hour'     => 100,
        'requests_per_day'      => 500,
        'tokens_per_day'        => 100_000,
        'tokens_per_month'      => 1_000_000,
        'cost_usd_per_day'      => 5.00,
        'cost_usd_per_month'    => 50.00,
    ];

    /** Check if request is allowed; returns [allowed, reason, retry_after_sec]. */
    public static function check(array $cfg, int $estimatedTokens = 0): array
    {
        $limits = self::getEffectiveLimits($cfg);
        $userId = Auth::id() ?? 0;
        $provider = $cfg['provider'] ?? 'local';

        // Skip limiting for local engine
        if ($provider === 'local') {
            return [true, null, 0];
        }

        $now = time();
        $minuteKey = "ai_rl:{$provider}:{$userId}:min:" . (int)($now / 60);
        $hourKey   = "ai_rl:{$provider}:{$userId}:hr:" . (int)($now / 3600);
        $dayKey    = "ai_rl:{$provider}:{$userId}:day:" . (int)($now / 86400);
        $monthKey  = "ai_rl:{$provider}:{$userId}:mon:" . (int)($now / 2592000);

        // Check request rate limits
        $minuteCount = (int) (self::getCounter($minuteKey) ?? 0);
        if ($minuteCount >= $limits['requests_per_minute']) {
            return [false, 'rate_limit_minute', 60 - ($now % 60)];
        }
        $hourCount = (int) (self::getCounter($hourKey) ?? 0);
        if ($hourCount >= $limits['requests_per_hour']) {
            return [false, 'rate_limit_hour', 3600 - ($now % 3600)];
        }
        $dayCount = (int) (self::getCounter($dayKey) ?? 0);
        if ($dayCount >= $limits['requests_per_day']) {
            return [false, 'rate_limit_day', 86400 - ($now % 86400)];
        }

        // Check token quotas (from ai_usage_logs)
        $tokenDay = self::getTokenUsage($userId, $provider, 'day');
        if ($tokenDay + $estimatedTokens > $limits['tokens_per_day']) {
            return [false, 'token_quota_day', 86400 - ($now % 86400)];
        }
        $tokenMonth = self::getTokenUsage($userId, $provider, 'month');
        if ($tokenMonth + $estimatedTokens > $limits['tokens_per_month']) {
            return [false, 'token_quota_month', 2592000 - ($now % 2592000)];
        }

        // Check cost ceilings
        $costDay = self::getCostUsage($userId, $provider, 'day');
        if ($costDay >= $limits['cost_usd_per_day']) {
            return [false, 'cost_ceiling_day', 86400 - ($now % 86400)];
        }
        $costMonth = self::getCostUsage($userId, $provider, 'month');
        if ($costMonth >= $limits['cost_usd_per_month']) {
            return [false, 'cost_ceiling_month', 2592000 - ($now % 2592000)];
        }

        return [true, null, 0];
    }

    /** Increment counters after a successful request. */
    public static function record(array $cfg, int $tokens = 0, float $costUsd = 0.0): void
    {
        $provider = $cfg['provider'] ?? 'local';
        if ($provider === 'local') return;

        $userId = Auth::id() ?? 0;
        $now = time();

        $minuteKey = "ai_rl:{$provider}:{$userId}:min:" . (int)($now / 60);
        $hourKey   = "ai_rl:{$provider}:{$userId}:hr:" . (int)($now / 3600);
        $dayKey    = "ai_rl:{$provider}:{$userId}:day:" . (int)($now / 86400);
        $monthKey  = "ai_rl:{$provider}:{$userId}:mon:" . (int)($now / 2592000);

        self::incrCounter($minuteKey, 60);
        self::incrCounter($hourKey, 3600);
        self::incrCounter($dayKey, 86400);
        self::incrCounter($monthKey, 2592000);

        // Persist token/cost usage to DB for quota tracking
        if ($tokens > 0 || $costUsd > 0) {
            try {
                Database::insert('ai_usage_quotas', [
                    'user_id'      => $userId ?: null,
                    'provider'     => $provider,
                    'date'         => date('Y-m-d'),
                    'month'        => date('Y-m'),
                    'tokens_used'  => $tokens,
                    'cost_usd'     => $costUsd,
                ]);
            } catch (\Throwable $e) {
                // Non-blocking
            }
        }
    }

    /** Get remaining quota info for UI. */
    public static function getRemaining(array $cfg): array
    {
        $limits = self::getEffectiveLimits($cfg);
        $userId = Auth::id() ?? 0;
        $provider = $cfg['provider'] ?? 'local';

        if ($provider === 'local') {
            return ['unlimited' => true];
        }

        $now = time();
        $minuteKey = "ai_rl:{$provider}:{$userId}:min:" . (int)($now / 60);
        $hourKey   = "ai_rl:{$provider}:{$userId}:hr:" . (int)($now / 3600);
        $dayKey    = "ai_rl:{$provider}:{$userId}:day:" . (int)($now / 86400);
        $monthKey  = "ai_rl:{$provider}:{$userId}:mon:" . (int)($now / 2592000);

        return [
            'unlimited'         => false,
            'requests' => [
                'minute' => ['used' => (int) (self::getCounter($minuteKey) ?? 0), 'limit' => $limits['requests_per_minute']],
                'hour'   => ['used' => (int) (self::getCounter($hourKey) ?? 0), 'limit' => $limits['requests_per_hour']],
                'day'    => ['used' => (int) (self::getCounter($dayKey) ?? 0), 'limit' => $limits['requests_per_day']],
            ],
            'tokens' => [
                'day'   => ['used' => self::getTokenUsage($userId, $provider, 'day'), 'limit' => $limits['tokens_per_day']],
                'month' => ['used' => self::getTokenUsage($userId, $provider, 'month'), 'limit' => $limits['tokens_per_month']],
            ],
            'cost_usd' => [
                'day'   => ['used' => self::getCostUsage($userId, $provider, 'day'), 'limit' => $limits['cost_usd_per_day']],
                'month' => ['used' => self::getCostUsage($userId, $provider, 'month'), 'limit' => $limits['cost_usd_per_month']],
            ],
        ];
    }

    // ─────────────────────────── Internals ───────────────────────────

    private static function getEffectiveLimits(array $cfg): array
    {
        $limits = self::DEFAULT_LIMITS;
        // Allow overrides from ai_settings (JSON in setting_value)
        $custom = SettingsService::get('ai.rate_limits', '');
        if ($custom) {
            $decoded = json_decode($custom, true);
            if (is_array($decoded)) {
                $limits = array_merge($limits, $decoded);
            }
        }
        // Role-based multipliers
        $user = Auth::user();
        if ($user && in_array($user['role'] ?? '', ['admin', 'superadmin'], true)) {
            $limits = array_map(fn($v) => $v * 5, $limits); // 5x for admins
        }
        return $limits;
    }

    private static function getCounter(string $key): ?int
    {
        // Use APCu if available, else fallback to file-based
        if (function_exists('apcu_fetch')) {
            return apcu_fetch($key);
        }
        $file = sys_get_temp_dir() . '/' . md5($key) . '.cnt';
        if (file_exists($file)) {
            $data = @json_decode(file_get_contents($file), true);
            if ($data && $data['expires'] > time()) {
                return $data['value'];
            }
        }
        return 0;
    }

    private static function incrCounter(string $key, int $ttl): void
    {
        if (function_exists('apcu_inc')) {
            apcu_inc($key, 1, $success);
            if (!$success) {
                apcu_add($key, 1, $ttl);
            } else {
                apcu_store($key, apcu_fetch($key), $ttl); // refresh TTL
            }
            return;
        }
        $file = sys_get_temp_dir() . '/' . md5($key) . '.cnt';
        $data = ['value' => 1, 'expires' => time() + $ttl];
        if (file_exists($file)) {
            $existing = @json_decode(file_get_contents($file), true);
            if ($existing && $existing['expires'] > time()) {
                $data['value'] = $existing['value'] + 1;
            }
        }
        @file_put_contents($file, json_encode($data), LOCK_EX);
    }

    private static function getTokenUsage(int $userId, string $provider, string $period): int
    {
        if ($period === 'day') {
            $row = Database::one(
                'SELECT COALESCE(SUM(tokens_used),0) total FROM ai_usage_quotas
                 WHERE user_id = ? AND provider = ? AND date = CURDATE()',
                [$userId ?: null, $provider]
            );
        } else {
            $row = Database::one(
                'SELECT COALESCE(SUM(tokens_used),0) total FROM ai_usage_quotas
                 WHERE user_id = ? AND provider = ? AND month = DATE_FORMAT(CURDATE(), "%Y-%m")',
                [$userId ?: null, $provider]
            );
        }
        return (int) ($row['total'] ?? 0);
    }

    private static function getCostUsage(int $userId, string $provider, string $period): float
    {
        if ($period === 'day') {
            $row = Database::one(
                'SELECT COALESCE(SUM(cost_usd),0) total FROM ai_usage_quotas
                 WHERE user_id = ? AND provider = ? AND date = CURDATE()',
                [$userId ?: null, $provider]
            );
        } else {
            $row = Database::one(
                'SELECT COALESCE(SUM(cost_usd),0) total FROM ai_usage_quotas
                 WHERE user_id = ? AND provider = ? AND month = DATE_FORMAT(CURDATE(), "%Y-%m")',
                [$userId ?: null, $provider]
            );
        }
        return (float) ($row['total'] ?? 0);
    }
}