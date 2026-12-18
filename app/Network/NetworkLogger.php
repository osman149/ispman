<?php
declare(strict_types=1);

namespace App\Network;

use App\Core\Logger;

/**
 * Network audit logger that redacts router credentials and secrets.
 */
final class NetworkLogger
{
    private const SECRET_KEYS = ['api_password', 'api_password_enc', 'password', 'secret', 'passphrase', 'token'];

    /** Log a network event with secret redaction. */
    public static function log(string $level, string $message, array $context = []): void
    {
        Logger::write($level, $message, self::scrub($context));
    }

    public static function info(string $message, array $context = []): void { self::log('info', $message, $context); }
    public static function warning(string $message, array $context = []): void { self::log('warning', $message, $context); }
    public static function error(string $message, array $context = []): void { self::log('error', $message, $context); }

    /** Scrub secret-like keys from context. */
    public static function scrub(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $keyLower = strtolower((string) $k);
            if (self::isSecretKey($keyLower)) {
                $out[$k] = '***';
            } elseif (is_array($v)) {
                $out[$k] = self::scrub($v);
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    private static function isSecretKey(string $k): bool
    {
        foreach (self::SECRET_KEYS as $s) {
            if (str_contains($k, $s)) {
                return true;
            }
        }
        return false;
    }
}
