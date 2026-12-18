<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Crypto, Database};

final class SettingsService
{
    private static ?array $cache = null;

    private static function load(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Database::all('SELECT setting_key, setting_value, is_encrypted FROM settings') as $r) {
                self::$cache[$r['setting_key']] = (int) $r['is_encrypted'] && $r['setting_value'] ? Crypto::decrypt($r['setting_value']) : $r['setting_value'];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed { return self::load()[$key] ?? $default; }
    public static function all(string $prefix = ''): array
    {
        return array_filter(self::load(), fn($k) => $prefix === '' || str_starts_with($k, $prefix), ARRAY_FILTER_USE_KEY);
    }

    public static function set(string $key, ?string $value, bool $encrypt = false): void
    {
        $stored = $encrypt && $value !== null && $value !== '' ? Crypto::encrypt($value) : $value;
        Database::query('INSERT INTO settings (setting_key, setting_value, is_encrypted) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), is_encrypted = VALUES(is_encrypted)', [$key, $stored, $encrypt ? 1 : 0]);
        self::$cache = null;
    }
}
