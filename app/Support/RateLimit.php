<?php
declare(strict_types=1);
namespace App\Support;

final class RateLimit
{
    /**
     * MikroTik rate-limit string. RouterOS reads it from the router's side: "rx/tx" = client upload / client download.
     * With burst: "rx/tx burst-rx/burst-tx threshold-rx/threshold-tx time-rx/time-tx".
     */
    public static function mikrotik(array $pkg): string
    {
        $dl = (int) $pkg['download_kbps']; $ul = (int) $pkg['upload_kbps'];
        $s = "{$ul}k/{$dl}k";
        $bdl = (int) ($pkg['burst_download_kbps'] ?? 0); $bul = (int) ($pkg['burst_upload_kbps'] ?? 0);
        if ($bdl > $dl || $bul > $ul) {
            $bdl = max($bdl, $dl); $bul = max($bul, $ul);
            $pct = max(1, min(100, (int) ($pkg['burst_threshold_percent'] ?: 75)));
            $time = max(1, (int) ($pkg['burst_time_seconds'] ?: 10));
            $s .= " {$bul}k/{$bdl}k " . intdiv($ul * $pct, 100) . 'k/' . intdiv($dl * $pct, 100) . "k {$time}s/{$time}s";
        }
        return $s;
    }
}
