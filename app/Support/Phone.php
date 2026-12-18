<?php
declare(strict_types=1);
namespace App\Support;

final class Phone
{
    /** Normalises Bangladeshi mobile numbers to 01XXXXXXXXX. */
    public static function normalize(?string $p): ?string
    {
        if ($p === null || trim($p) === '') { return null; }
        $d = preg_replace('/[^\d]/', '', $p);
        if (str_starts_with($d, '880')) { $d = '0' . substr($d, 3); }
        return $d;
    }
}
