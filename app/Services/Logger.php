<?php
declare(strict_types=1);
namespace App\Services;

final class Logger
{
    public static function write(string $level, string $msg, array $ctx = []): void
    {
        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir) || !is_writable($dir)) { return; }
        $line = sprintf("[%s] %s: %s %s\n", date('Y-m-d H:i:s'), strtoupper($level), $msg, $ctx ? json_encode($ctx, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '');
        @file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
    public static function error(string $m, array $c = []): void { self::write('error', $m, $c); }
    public static function warning(string $m, array $c = []): void { self::write('warning', $m, $c); }
    public static function info(string $m, array $c = []): void { self::write('info', $m, $c); }
}
