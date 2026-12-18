<?php
declare(strict_types=1);
namespace App\Validators;

/** Reusable closure rules shared by the validators. */
final class Rules
{
    public static function ip(): \Closure
    {
        return fn($v) => filter_var($v, FILTER_VALIDATE_IP) ? null : __('validation.ip');
    }
    public static function mac(): \Closure
    {
        return fn($v) => preg_match('/^([0-9A-Fa-f]{2}[:\-]){5}[0-9A-Fa-f]{2}$/', (string) $v) ? null : __('validation.mac');
    }
    public static function host(): \Closure
    {
        return fn($v) => (filter_var($v, FILTER_VALIDATE_IP) || preg_match('/^(?=.{1,120}$)([A-Za-z0-9]([A-Za-z0-9\-]{0,61}[A-Za-z0-9])?\.)*[A-Za-z0-9]([A-Za-z0-9\-]{0,61}[A-Za-z0-9])?$/', (string) $v)) ? null : __('validation.host');
    }
    public static function password(): \Closure
    {
        return fn($v) => (mb_strlen((string) $v) >= 10 && preg_match('/[A-Za-z]/', (string) $v) && preg_match('/\d/', (string) $v)) ? null : __('validation.password_policy');
    }
    public static function profileName(): \Closure
    {
        return fn($v) => preg_match('/^[A-Za-z0-9._\-]{1,60}$/', (string) $v) ? null : __('validation.profile');
    }
    public static function money(): \Closure
    {
        return fn($v) => preg_match('/^\d{1,10}(\.\d{1,2})?$/', (string) $v) ? null : __('validation.money');
    }
}
