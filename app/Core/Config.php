<?php
declare(strict_types=1);
namespace App\Core;

final class Config
{
    private static array $app = [];
    private static array $env = [];

    public static function load(): void
    {
        self::$app = require BASE_PATH . '/config/app.php';
        $file = getenv('BOL_ENV_FILE') ?: BASE_PATH . '/config/env.php';
        self::$env = is_file($file) ? (require $file) : [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::dot(self::$app, $key, $default);
    }

    public static function env(string $key, mixed $default = null): mixed
    {
        return self::dot(self::$env, $key, $default);
    }

    public static function installed(): bool
    {
        return is_file(getenv('BOL_LOCK_FILE') ?: BASE_PATH . '/storage/installed.lock') && !empty(self::$env['db']['name']);
    }

    public static function baseUrlOverride(): ?string
    {
        $u = self::env('base_url');
        return $u ? rtrim((string) $u, '/') : null;
    }

    private static function dot(array $arr, string $key, mixed $default): mixed
    {
        foreach (explode('.', $key) as $part) {
            if (!is_array($arr) || !array_key_exists($part, $arr)) {
                return $default;
            }
            $arr = $arr[$part];
        }
        return $arr;
    }
}
