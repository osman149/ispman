<?php
declare(strict_types=1);

namespace App\Network;

use App\Core\{Database, Logger};

/**
 * PPP/Hotspot profile synchronization via direct MikroTik API-SSL.
 *
 * Manages /ppp/profile and /ip/hotspot/user/profile on each router.
 */
final class ProfileManager
{
    /** Sync a PPP profile to the router (create or update). */
    public static function syncPppProfile(array $router, string $profileName, array $profile): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            // Check if profile exists
            $exists = $conn->command($adapter::pppProfileFind($profileName)) !== [];
            if ($exists) {
                $conn->command($adapter::pppProfileSet($profileName, $profile));
            } else {
                $conn->command($adapter::pppProfileCreate($profileName, $profile));
            }
            Logger::info('mikrotik.profile.sync_ppp', ['router' => $router['name'], 'profile' => $profileName]);
            return ['ok' => true, 'profile' => $profileName, 'error' => null];
        } catch (\Throwable $e) {
            Logger::warning('mikrotik.profile.sync_ppp.fail', ['router' => $router['name'], 'profile' => $profileName, 'error' => $e->getMessage()]);
            return ['ok' => false, 'profile' => $profileName, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** Sync a Hotspot profile to the router (create or update). */
    public static function syncHotspotProfile(array $router, string $profileName, array $profile): array
    {
        $adapter = self::adapterFor($router);
        $conn = self::openConnection($router);
        try {
            $conn->login();
            $exists = $conn->command($adapter::hotspotProfileFind($profileName)) !== [];
            if ($exists) {
                $conn->command($adapter::hotspotProfileSet($profileName, $profile));
            } else {
                $conn->command($adapter::hotspotProfileCreate($profileName, $profile));
            }
            Logger::info('mikrotik.profile.sync_hotspot', ['router' => $router['name'], 'profile' => $profileName]);
            return ['ok' => true, 'profile' => $profileName, 'error' => null];
        } catch (\Throwable $e) {
            Logger::warning('mikrotik.profile.sync_hotspot.fail', ['router' => $router['name'], 'profile' => $profileName, 'error' => $e->getMessage()]);
            return ['ok' => false, 'profile' => $profileName, 'error' => $e->getMessage()];
        } finally {
            $conn->logout();
        }
    }

    /** Sync all profiles for a package across all routers that support that auth type. */
    public static function syncPackageProfiles(int $packageId): array
    {
        $package = Database::one('SELECT * FROM packages WHERE id = ?', [$packageId]) ?? \App\Core\Response::abort(404);
        $routers = Database::all('SELECT * FROM routers WHERE is_active = 1 AND direct_api_enabled = 1 AND integration_tested_at IS NOT NULL ORDER BY name');
        $results = [];
        foreach ($routers as $router) {
            $supports = ($package['auth_type'] === 'pppoe' && (int) $router['supports_pppoe'])
                || ($package['auth_type'] === 'hotspot' && (int) $router['supports_hotspot'])
                || $package['auth_type'] === 'both';
            if (!$supports) {
                $results[$router['id']] = ['ok' => true, 'skipped' => true, 'router' => $router['name']];
                continue;
            }
            $profile = [
                'rate_limit_rx' => (int) $package['download_kbps'],
                'rate_limit_tx' => (int) $package['upload_kbps'],
                'burst_download_kbps' => $package['burst_download_kbps'] ?? null,
                'burst_upload_kbps' => $package['burst_upload_kbps'] ?? null,
                'comment' => 'BOL-' . $package['code'],
            ];
            $profileName = 'BOL-' . $package['code'];
            if ($package['auth_type'] === 'pppoe' || $package['auth_type'] === 'both') {
                $results[$router['id']] = self::syncPppProfile($router, $profileName, $profile);
            }
            if ($package['auth_type'] === 'hotspot' || $package['auth_type'] === 'both') {
                $results[$router['id']] = self::syncHotspotProfile($router, $profileName, $profile);
            }
        }
        return $results;
    }

    // ---------- private ----------

    private static function adapterFor(array $router): string
    {
        $v = $router['ros_version'] ?? 'unknown';
        return str_starts_with($v, '6') ? RouterOSv6Adapter::class : RouterOSv7Adapter::class;
    }

    private static function openConnection(array $router): RouterConnection
    {
        $transport = new ApiSslTransport(
            $router['lan_host'],
            (int) ($router['api_port'] ?? 8729),
            (int) ($router['api_timeout'] ?? 10),
            (int) ($router['command_timeout'] ?? 30),
            $router['certificate_fingerprint'] ?? null
        );
        return new RouterConnection($transport, $router['api_username'] ?? '', $router['api_password_enc'] ?? '');
    }
}
