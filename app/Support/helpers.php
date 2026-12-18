<?php
declare(strict_types=1);

use App\Core\{Auth, Config, Csrf, Lang, Request, Session};
use App\Support\Money;

function e(mixed $v): string { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function __(string $key, array $repl = []): string { return Lang::get($key, $repl); }
function url(string $path = ''): string
{
    $base = Request::basePath();
    $origin = Config::baseUrlOverride();
    $p = '/' . ltrim($path, '/');
    return ($origin !== null ? preg_replace('#(https?://[^/]+).*#', '$1', $origin) : '') . $base . ($p === '/' ? '/' : $p);
}
function asset(string $path): string { return url('assets/' . ltrim($path, '/')) . '?v=' . e(Config::get('version')); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">'; }
function csrf_token(): string { return Csrf::token(); }
function old(array $old, string $key, mixed $default = ''): string { return e($old[$key] ?? $default); }
function can(string $perm): bool { return Auth::can($perm); }
function auth_user(): ?array { return Auth::user(); }
function money(string|int|float|null $v): string { return Money::format($v); }
function num(string|int|float|null $v): string { return Lang::digits((string) $v); }
function fmt_date(?string $d, string $f = 'd M Y'): string { return $d ? Lang::digits(date($f, strtotime($d))) : '—'; }
function fmt_datetime(?string $d): string { return fmt_date($d, 'd M Y, h:i A'); }
function err(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>' : '';
}
function is_invalid(array $errors, string $field): string { return isset($errors[$field]) ? ' is-invalid' : ''; }
function selected(mixed $a, mixed $b): string { return (string) $a === (string) $b ? ' selected' : ''; }
function checked(mixed $v): string { return $v ? ' checked' : ''; }
function kbps_label(int $k): string { return $k >= 1024 ? rtrim(rtrim(number_format($k / 1024, 1), '0'), '.') . ' Mbps' : $k . ' Kbps'; }
function status_badge(string $status): string
{
    $map = ['active' => 'success', 'online' => 'success', 'synced' => 'success', 'suspended' => 'warning', 'degraded' => 'warning',
            'pending' => 'info', 'pending_install' => 'info', 'prospect' => 'secondary', 'disconnected' => 'danger',
            'offline' => 'danger', 'failed' => 'danger', 'unknown' => 'secondary', 'disabled' => 'secondary', 'not_required' => 'secondary'];
    return '<span class="badge text-bg-' . ($map[$status] ?? 'secondary') . '">' . e(__('status.' . $status)) . '</span>';
}
function money_plain(string|int|float|null $v): string { return 'BDT ' . number_format((float) ($v ?? 0), 2, '.', ','); }
function due_of(array $inv): string { return \App\Support\Money::fromMinor(\App\Support\Money::toMinor($inv['total']) - \App\Support\Money::toMinor($inv['amount_paid']) - \App\Support\Money::toMinor($inv['amount_credited'])); }
function inv_badge(string $s): string
{
    $m = ['issued' => 'info', 'partially_paid' => 'warning', 'paid' => 'success', 'overdue' => 'danger', 'void' => 'secondary', 'written_off' => 'dark', 'completed' => 'success', 'reversed' => 'secondary',
          'requested' => 'info', 'approved' => 'primary', 'rejected' => 'secondary', 'credit_note' => 'success', 'debit_note' => 'warning'];
    return '<span class="badge text-bg-' . ($m[$s] ?? 'secondary') . '">' . e(__('inv.' . $s)) . '</span>';
}
function fmt_uptime(int $s): string { $d = intdiv($s, 86400); $h = intdiv($s % 86400, 3600); $m = intdiv($s % 3600, 60); return num(($d ? $d . 'd ' : '') . $h . 'h ' . $m . 'm'); }
