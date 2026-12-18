<?php
declare(strict_types=1);

namespace App\Network;

/**
 * RouterOS v6 API command adapter.
 *
 * Translates domain operations into RouterOS v6 API paths and attributes.
 * Uses /ppp/secret, /ppp/active, /ppp/profile, /ip/hotspot/user, etc.
 */
final class RouterOSv6Adapter
{
    /** Build PPPoE secret create words. */
    public static function pppoeCreate(string $username, string $password, string $profile, ?string $staticIp, ?string $mac, array $limits): array
    {
        $attrs = [
            'name' => $username,
            'password' => $password,
            'profile' => $profile,
        ];
        if ($staticIp !== null && $staticIp !== '') {
            $attrs['local-address'] = $staticIp;
            $attrs['remote-address'] = $staticIp;
        }
        if ($mac !== null && $mac !== '') {
            $attrs['caller-id'] = $mac;
        }
        if (isset($limits['rate_limit_rx'])) {
            $attrs['rate-limit'] = self::rateLimitString((int) $limits['rate_limit_rx'], (int) ($limits['rate_limit_tx'] ?? 0));
        }
        if (isset($limits['uptime_limit_seconds']) && $limits['uptime_limit_seconds'] > 0) {
            $attrs['limit-bytes-in'] = 0;
            $attrs['limit-bytes-out'] = 0;
        }
        return array_merge(['/ppp/secret/add'], $attrs);
    }

    /** Build PPPoE secret update words (disabled/enabled, password, profile). */
    public static function pppoeUpdate(string $username, array $changes): array
    {
        $words = ['/ppp/secret/set', '=?name=' . $username];
        foreach ($changes as $k => $v) {
            if ($v === null) { continue; }
            $words[] = '=' . $k . '=' . $v;
        }
        return $words;
    }

    /** Build PPPoE secret enable/disable words. */
    public static function pppoeSetEnabled(string $username, bool $enabled): array
    {
        return ['/ppp/secret/set', '=?name=' . $username, '=disabled=' . ($enabled ? 'false' : 'true')];
    }

    /** Build PPPoE secret remove words. */
    public static function pppoeRemove(string $username): array
    {
        return ['/ppp/secret/remove', '=?name=' . $username];
    }

    /** Build PPPoE disconnect active session words. */
    public static function pppoeDisconnect(string $username): array
    {
        return ['/ppp/active/remove', '=?name=' . $username];
    }

    /** Build /ppp/secret/print find words for a username. */
    public static function pppoeFind(string $username): array
    {
        return ['/ppp/secret/print', '?name=' . $username];
    }

    /** Build /ppp/active/print find words. */
    public static function pppoeActiveFind(?string $username = null): array
    {
        $words = ['/ppp/active/print'];
        if ($username !== null) {
            $words[] = '?name=' . $username;
        }
        return $words;
    }

    /** Build PPPoE profile add words. */
    public static function pppProfileCreate(string $name, array $profile): array
    {
        $attrs = ['name' => $name];
        if (isset($profile['rate_limit_rx']) || isset($profile['rate_limit_tx'])) {
            $attrs['rate-limit'] = self::rateLimitString((int) ($profile['rate_limit_rx'] ?? 0), (int) ($profile['rate_limit_tx'] ?? 0));
        }
        if (isset($profile['uptime_limit_seconds']) && $profile['uptime_limit_seconds'] > 0) {
            $attrs['only-one'] = 'yes';
        }
        if (isset($profile['local_address'])) {
            $attrs['local-address'] = $profile['local_address'];
        }
        if (isset($profile['remote_address'])) {
            $attrs['remote-address'] = $profile['remote_address'];
        }
        if (isset($profile['use_mppe']) && $profile['use_mppe']) {
            $attrs['use-mppe'] = 'yes';
        }
        if (isset($profile['comment'])) {
            $attrs['comment'] = $profile['comment'];
        }
        return array_merge(['/ppp/profile/add'], $attrs);
    }

    /** Build PPPoE profile set words. */
    public static function pppProfileSet(string $name, array $changes): array
    {
        $words = ['/ppp/profile/set', '=?name=' . $name];
        foreach ($changes as $k => $v) {
            if ($v === null) { continue; }
            $words[] = '=' . $k . '=' . $v;
        }
        return $words;
    }

    /** Build PPPoE profile find words. */
    public static function pppProfileFind(string $name): array
    {
        return ['/ppp/profile/print', '?name=' . $name];
    }

    /** Build Hotspot user create words. */
    public static function hotspotCreate(string $username, string $password, string $profile, array $limits): array
    {
        $attrs = [
            'name' => $username,
            'password' => $password,
            'profile' => $profile,
        ];
        if (isset($limits['uptime_limit_seconds']) && $limits['uptime_limit_seconds'] > 0) {
            $attrs['uptime-limit'] = self::secondsToRosTime((int) $limits['uptime_limit_seconds']);
        }
        if (isset($limits['data_limit_mb']) && $limits['data_limit_mb'] > 0) {
            $attrs['limit-bytes-total'] = (string) ((int) $limits['data_limit_mb'] * 1024 * 1024);
        }
        return array_merge(['/ip/hotspot/user/add'], $attrs);
    }

    /** Build Hotspot user update words. */
    public static function hotspotUpdate(string $username, array $changes): array
    {
        $words = ['/ip/hotspot/user/set', '=?name=' . $username];
        foreach ($changes as $k => $v) {
            if ($v === null) { continue; }
            $words[] = '=' . $k . '=' . $v;
        }
        return $words;
    }

    /** Build Hotspot user enable/disable words. */
    public static function hotspotSetEnabled(string $username, bool $enabled): array
    {
        return ['/ip/hotspot/user/set', '=?name=' . $username, '=disabled=' . ($enabled ? 'false' : 'true')];
    }

    /** Build Hotspot user remove words. */
    public static function hotspotRemove(string $username): array
    {
        return ['/ip/hotspot/user/remove', '=?name=' . $username];
    }

    /** Build Hotspot disconnect active session words. */
    public static function hotspotDisconnect(string $username): array
    {
        return ['/ip/hotspot/active/remove', '=?name=' . $username];
    }

    /** Build /ip/hotspot/user/print find words. */
    public static function hotspotFind(string $username): array
    {
        return ['/ip/hotspot/user/print', '?name=' . $username];
    }

    /** Build /ip/hotspot/active/print find words. */
    public static function hotspotActiveFind(?string $username = null): array
    {
        $words = ['/ip/hotspot/active/print'];
        if ($username !== null) {
            $words[] = '?name=' . $username;
        }
        return $words;
    }

    /** Build Hotspot profile add words. */
    public static function hotspotProfileCreate(string $name, array $profile): array
    {
        $attrs = ['name' => $name];
        if (isset($profile['rate_limit_rx']) || isset($profile['rate_limit_tx'])) {
            $attrs['rate-limit'] = self::rateLimitString((int) ($profile['rate_limit_rx'] ?? 0), (int) ($profile['rate_limit_tx'] ?? 0));
        }
        if (isset($profile['uptime_limit_seconds']) && $profile['uptime_limit_seconds'] > 0) {
            $attrs['uptime-limit'] = self::secondsToRosTime((int) $profile['uptime_limit_seconds']);
        }
        if (isset($profile['data_limit_mb']) && $profile['data_limit_mb'] > 0) {
            $attrs['limit-bytes-total'] = (string) ((int) $profile['data_limit_mb'] * 1024 * 1024);
        }
        if (isset($profile['comment'])) {
            $attrs['comment'] = $profile['comment'];
        }
        return array_merge(['/ip/hotspot/user/profile/add'], $attrs);
    }

    /** Build Hotspot profile set words. */
    public static function hotspotProfileSet(string $name, array $changes): array
    {
        $words = ['/ip/hotspot/user/profile/set', '=?name=' . $name];
        foreach ($changes as $k => $v) {
            if ($v === null) { continue; }
            $words[] = '=' . $k . '=' . $v;
        }
        return $words;
    }

    /** Build system identity print (for version detection). */
    public static function systemIdentity(): array
    {
        return ['/system/identity/print'];
    }

    /** Build system resource print (for health). */
    public static function systemResource(): array
    {
        return ['/system/resource/print'];
    }

    /** Build system health print (for temperature). */
    public static function systemHealth(): array
    {
        return ['/system/health/print'];
    }

    /** Build interface print (for traffic monitoring). */
    public static function interfacePrint(): array
    {
        return ['/interface/print'];
    }

    /** Convert kbps rx/tx to RouterOS rate-limit string (e.g. "1M/512k"). */
    public static function rateLimitString(int $rxKbps, int $txKbps): string
    {
        return self::kbpsToRos($rxKbps) . '/' . self::kbpsToRos($txKbps);
    }

    /** Parse RouterOS rate-limit string into [rxKbps, txKbps]. */
    public static function parseRateLimit(string $rate): array
    {
        $parts = explode('/', $rate, 2);
        return [(int) self::rosToKbps(trim($parts[0] ?? '0')), (int) self::rosToKbps(trim($parts[1] ?? '0'))];
    }

    private static function kbpsToRos(int $kbps): string
    {
        if ($kbps >= 1000000) { return ($kbps / 1000000) . 'M'; }
        if ($kbps >= 1000) { return ($kbps / 1000) . 'k'; }
        return (string) $kbps;
    }

    private static function rosToKbps(string $s): int
    {
        $s = strtoupper(trim($s));
        if (str_ends_with($s, 'M')) { return (int) (floatval(substr($s, 0, -1)) * 1000); }
        if (str_ends_with($s, 'K')) { return (int) floatval(substr($s, 0, -1)); }
        return (int) $s;
    }

    /** Convert seconds to RouterOS time format (e.g. "1h30m0s"). */
    public static function secondsToRosTime(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;
        $out = '';
        if ($h > 0) { $out .= $h . 'h'; }
        if ($m > 0 || $h > 0) { $out .= $m . 'm'; }
        $out .= $s . 's';
        return $out;
    }

    /** Parse RouterOS time string to seconds. */
    public static function rosTimeToSeconds(string $t): int
    {
        $total = 0;
        preg_match_all('/(\d+)([hms])/', $t, $m, PREG_SET_ORDER);
        foreach ($m as $match) {
            $val = (int) $match[1];
            switch ($match[2]) {
                case 'h': $total += $val * 3600; break;
                case 'm': $total += $val * 60; break;
                case 's': $total += $val; break;
            }
        }
        return $total;
    }
}
