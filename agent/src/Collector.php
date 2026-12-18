<?php
declare(strict_types=1);

/** Reads health and live sessions from one router. */
final class Collector
{
    /** @return array<string,mixed> shaped for POST /api/agent/health */
    public function collect(RouterOs $ro, array $info): array
    {
        $res = $ro->command('/system/resource/print')[0] ?? [];
        $out = [
            'router_id' => (int) $info['id'], 'reachable' => true,
            'cpu_load' => (int) ($res['cpu-load'] ?? 0), 'free_memory_mb' => (int) floor(((int) ($res['free-memory'] ?? 0)) / 1048576),
            'uptime_seconds' => self::parseUptime((string) ($res['uptime'] ?? '')), 'ros_version' => $res['version'] ?? null,
            'temperature_c' => $this->temperature($ro),
        ];
        $sessions = [];
        foreach ($ro->find('/ppp/active', [], 'name,address,caller-id,uptime,service') as $a) {
            if (($a['service'] ?? 'pppoe') !== 'pppoe') { continue; }
            $sessions[] = ['username' => $a['name'] ?? '', 'auth_type' => 'pppoe', 'ip' => $a['address'] ?? '', 'mac' => $a['caller-id'] ?? '', 'uptime_seconds' => self::parseUptime((string) ($a['uptime'] ?? '')), 'bytes_in' => 0, 'bytes_out' => 0];
        }
        $out['active_pppoe'] = count($sessions);
        $hs = 0;
        if (!empty($info['supports_hotspot'])) {
            try {
                foreach ($ro->find('/ip/hotspot/active', [], 'user,address,mac-address,uptime,bytes-in,bytes-out') as $a) {
                    $sessions[] = ['username' => $a['user'] ?? '', 'auth_type' => 'hotspot', 'ip' => $a['address'] ?? '', 'mac' => $a['mac-address'] ?? '', 'uptime_seconds' => self::parseUptime((string) ($a['uptime'] ?? '')), 'bytes_in' => (int) ($a['bytes-in'] ?? 0), 'bytes_out' => (int) ($a['bytes-out'] ?? 0)];
                    $hs++;
                }
            } catch (RouterOsException $e) { if (!$e->trap) { throw $e; } } // hotspot package not installed
        }
        $out['active_hotspot'] = $hs;
        $out['sessions'] = $sessions;
        return $out;
    }

    private function temperature(RouterOs $ro): ?int
    {
        try {
            foreach ($ro->command('/system/health/print') as $r) {
                if (isset($r['temperature'])) { return (int) $r['temperature']; }                       // RouterOS 6 style
                if (($r['name'] ?? '') === 'temperature' && isset($r['value'])) { return (int) $r['value']; } // RouterOS 7 style
            }
        } catch (RouterOsException $e) { if (!$e->trap) { throw $e; } }
        return null;
    }

    /** RouterOS durations: "1w2d3h4m5s", "12:30:05", "45s". */
    public static function parseUptime(string $s): int
    {
        if ($s === '') { return 0; }
        if (preg_match('/^(?:(\d+)d)?(\d+):(\d+):(\d+)$/', $s, $m)) { return ((int) $m[1]) * 86400 + $m[2] * 3600 + $m[3] * 60 + $m[4]; }
        $t = 0;
        if (preg_match_all('/(\d+)(w|d|h|m|s)/', $s, $all, PREG_SET_ORDER)) {
            foreach ($all as [, $n, $u]) { $t += (int) $n * ['w' => 604800, 'd' => 86400, 'h' => 3600, 'm' => 60, 's' => 1][$u]; }
        }
        return $t;
    }
}
