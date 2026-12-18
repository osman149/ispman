<?php
declare(strict_types=1);

namespace App\Network;

/**
 * RouterOS v7 API command adapter.
 *
 * RouterOS v7 uses the same API paths for PPP/Hotspot in most cases, but some
 * commands and attribute names differ. This adapter delegates to v6 where paths
 * are identical, and overrides where v7 requires different syntax.
 */
final class RouterOSv7Adapter
{
    /** Build PPPoE secret create words (v7). */
    public static function pppoeCreate(string $username, string $password, string $profile, ?string $staticIp, ?string $mac, array $limits): array
    {
        // v7 uses same /ppp/secret/add path with same attributes
        return RouterOSv6Adapter::pppoeCreate($username, $password, $profile, $staticIp, $mac, $limits);
    }

    /** Build PPPoE secret update words (v7). */
    public static function pppoeUpdate(string $username, array $changes): array
    {
        return RouterOSv6Adapter::pppoeUpdate($username, $changes);
    }

    /** Build PPPoE set enabled/disabled words (v7). */
    public static function pppoeSetEnabled(string $username, bool $enabled): array
    {
        return RouterOSv6Adapter::pppoeSetEnabled($username, $enabled);
    }

    /** Build PPPoE remove words (v7). */
    public static function pppoeRemove(string $username): array
    {
        return RouterOSv6Adapter::pppoeRemove($username);
    }

    /** Build PPPoE disconnect active session words (v7). */
    public static function pppoeDisconnect(string $username): array
    {
        return RouterOSv6Adapter::pppoeDisconnect($username);
    }

    /** Build PPPoE find words (v7). */
    public static function pppoeFind(string $username): array
    {
        return RouterOSv6Adapter::pppoeFind($username);
    }

    /** Build PPPoE active find words (v7). */
    public static function pppoeActiveFind(?string $username = null): array
    {
        return RouterOSv6Adapter::pppoeActiveFind($username);
    }

    /** Build PPPoE profile add words (v7). */
    public static function pppProfileCreate(string $name, array $profile): array
    {
        return RouterOSv6Adapter::pppProfileCreate($name, $profile);
    }

    /** Build PPPoE profile set words (v7). */
    public static function pppProfileSet(string $name, array $changes): array
    {
        return RouterOSv6Adapter::pppProfileSet($name, $changes);
    }

    /** Build PPPoE profile find words (v7). */
    public static function pppProfileFind(string $name): array
    {
        return RouterOSv6Adapter::pppProfileFind($name);
    }

    /** Build Hotspot user create words (v7). */
    public static function hotspotCreate(string $username, string $password, string $profile, array $limits): array
    {
        return RouterOSv6Adapter::hotspotCreate($username, $password, $profile, $limits);
    }

    /** Build Hotspot user update words (v7). */
    public static function hotspotUpdate(string $username, array $changes): array
    {
        return RouterOSv6Adapter::hotspotUpdate($username, $changes);
    }

    /** Build Hotspot set enabled/disabled words (v7). */
    public static function hotspotSetEnabled(string $username, bool $enabled): array
    {
        return RouterOSv6Adapter::hotspotSetEnabled($username, $enabled);
    }

    /** Build Hotspot remove words (v7). */
    public static function hotspotRemove(string $username): array
    {
        return RouterOSv6Adapter::hotspotRemove($username);
    }

    /** Build Hotspot disconnect active session words (v7). */
    public static function hotspotDisconnect(string $username): array
    {
        return RouterOSv6Adapter::hotspotDisconnect($username);
    }

    /** Build Hotspot find words (v7). */
    public static function hotspotFind(string $username): array
    {
        return RouterOSv6Adapter::hotspotFind($username);
    }

    /** Build Hotspot active find words (v7). */
    public static function hotspotActiveFind(?string $username = null): array
    {
        return RouterOSv6Adapter::hotspotActiveFind($username);
    }

    /** Build Hotspot profile add words (v7). */
    public static function hotspotProfileCreate(string $name, array $profile): array
    {
        return RouterOSv6Adapter::hotspotProfileCreate($name, $profile);
    }

    /** Build Hotspot profile set words (v7). */
    public static function hotspotProfileSet(string $name, array $changes): array
    {
        return RouterOSv6Adapter::hotspotProfileSet($name, $changes);
    }

    /** Build system identity print (v7). */
    public static function systemIdentity(): array
    {
        return ['/system/identity/print'];
    }

    /** Build system resource print (v7). */
    public static function systemResource(): array
    {
        return ['/system/resource/print'];
    }

    /** Build system health print (v7). */
    public static function systemHealth(): array
    {
        return ['/system/health/print'];
    }

    /** Build interface print (v7). */
    public static function interfacePrint(): array
    {
        return ['/interface/print'];
    }

    /** Convert kbps rx/tx to RouterOS rate-limit string (v7 same format). */
    public static function rateLimitString(int $rxKbps, int $txKbps): string
    {
        return RouterOSv6Adapter::rateLimitString($rxKbps, $txKbps);
    }

    /** Parse RouterOS rate-limit string into [rxKbps, txKbps] (v7 same format). */
    public static function parseRateLimit(string $rate): array
    {
        return RouterOSv6Adapter::parseRateLimit($rate);
    }

    /** Convert seconds to RouterOS time format (v7 same format). */
    public static function secondsToRosTime(int $seconds): string
    {
        return RouterOSv6Adapter::secondsToRosTime($seconds);
    }

    /** Parse RouterOS time string to seconds (v7 same format). */
    public static function rosTimeToSeconds(string $t): int
    {
        return RouterOSv6Adapter::rosTimeToSeconds($t);
    }
}
