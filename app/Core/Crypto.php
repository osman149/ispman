<?php
declare(strict_types=1);
namespace App\Core;

/** AES-256-GCM authenticated encryption for stored credentials. Key = config/env.php app_key (base64, 32 bytes). */
final class Crypto
{
    private static function key(): string
    {
        $k = base64_decode((string) Config::env('app_key', ''), true);
        if ($k === false || strlen($k) !== 32) {
            throw new \RuntimeException('app_key is missing or invalid in config/env.php');
        }
        return $k;
    }

    public static function generateKey(): string { return base64_encode(random_bytes(32)); }

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct === false) {
            throw new \RuntimeException('Encryption failed');
        }
        return 'v1:' . base64_encode($iv . $tag . $ct);
    }

    public static function decrypt(string $blob): string
    {
        if (!str_starts_with($blob, 'v1:')) {
            throw new \RuntimeException('Unknown ciphertext format');
        }
        $raw = base64_decode(substr($blob, 3), true);
        if ($raw === false || strlen($raw) < 29) {
            throw new \RuntimeException('Corrupt ciphertext');
        }
        $pt = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($pt === false) {
            throw new \RuntimeException('Decryption failed (wrong key or tampered data)');
        }
        return $pt;
    }
}
