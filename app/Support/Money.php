<?php
declare(strict_types=1);
namespace App\Support;

/**
 * All money arithmetic is done on integer minor units (paisa) to avoid float drift.
 * Database columns are DECIMAL(14,2) strings; PHP never does float math on them.
 */
final class Money
{
    public static function toMinor(string|int|float $amount): int
    {
        $s = trim((string) $amount);
        if (!preg_match('/^-?\d+(\.\d{1,2})?$/', $s)) {
            if (is_numeric($s)) {
                return (int) round(((float) $s) * 100); // tolerate 3+ decimals from user input; rounded once, half away from zero
            }
            throw new \InvalidArgumentException("Invalid money amount: $s");
        }
        $neg = str_starts_with($s, '-');
        $s = ltrim($s, '-');
        [$whole, $frac] = array_pad(explode('.', $s, 2), 2, '0');
        $minor = ((int) $whole) * 100 + (int) str_pad($frac, 2, '0');
        return $neg ? -$minor : $minor;
    }

    public static function fromMinor(int $minor): string
    {
        $neg = $minor < 0;
        $minor = abs($minor);
        return ($neg ? '-' : '') . intdiv($minor, 100) . '.' . str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function add(string $a, string $b): string { return self::fromMinor(self::toMinor($a) + self::toMinor($b)); }
    public static function sub(string $a, string $b): string { return self::fromMinor(self::toMinor($a) - self::toMinor($b)); }
    public static function cmp(string $a, string $b): int { return self::toMinor($a) <=> self::toMinor($b); }

    /** Proportional amount: round(amount * numerator / denominator) in minor units, half-up, computed in integers. */
    public static function prorate(string $amount, int $numerator, int $denominator): string
    {
        if ($denominator <= 0) { throw new \InvalidArgumentException('Denominator must be positive'); }
        $m = self::toMinor($amount) * $numerator;
        return self::fromMinor(intdiv(2 * $m + $denominator, 2 * $denominator));
    }

    /** unit price x quantity (quantity has at most 2 decimals), half-up, integer arithmetic. */
    public static function mulQty(string $unit, string|int|float $qty): string
    {
        $q = (int) round(((float) $qty) * 100);
        return self::fromMinor(intdiv(self::toMinor($unit) * $q + ($q >= 0 ? 50 : -50), 100));
    }

    public static function sum(array $amounts): string
    {
        return self::fromMinor(array_sum(array_map([self::class, 'toMinor'], $amounts)));
    }

    public static function isPositive(string $a): bool { return self::toMinor($a) > 0; }

    public static function format(string|int|float|null $amount): string
    {
        $v = number_format((float) ($amount ?? 0), 2, '.', ',');
        return \App\Core\Lang::digits(\App\Core\Config::get('currency_symbol', '৳') . $v);
    }
}
