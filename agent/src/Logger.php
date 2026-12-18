<?php
declare(strict_types=1);

final class Logger
{
    public function __construct(private ?string $file = null, private bool $verbose = false) {}

    public function log(string $level, string $msg): void
    {
        // Defence in depth: never write secrets to the log.
        $msg = preg_replace('/(password|token|secret)(["\']?\s*[:=]\s*["\']?)[^\s"\',}]+/i', '$1$2***', $msg);
        $line = sprintf("[%s] %-5s %s\n", date('Y-m-d H:i:s'), strtoupper($level), $msg);
        if ($this->file) { @file_put_contents($this->file, $line, FILE_APPEND | LOCK_EX); }
        if ($this->verbose || $level !== 'debug') { fwrite($level === 'error' ? STDERR : STDOUT, $line); }
    }
    public function info(string $m): void { $this->log('info', $m); }
    public function warn(string $m): void { $this->log('warn', $m); }
    public function error(string $m): void { $this->log('error', $m); }
    public function debug(string $m): void { $this->log('debug', $m); }
}
