<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

/** Builds a read-only topology snapshot from existing routers, OLTs, NAS links, areas and connection counts. */
final class NetworkTopologyService
{
    public static function build(): array
    {
        $routers = [];
        try {
            $routers = Database::all("SELECT r.id, r.name, r.lan_host, r.status, r.agent_id, r.is_active, r.integration_tested_at, r.agent_seen, r.last_error, a.name AS agent_name, a.last_seen_at AS agent_seen_at,
                    (SELECT COUNT(*) FROM connections c WHERE c.router_id = r.id AND c.deleted_at IS NULL) AS connection_count,
                    (SELECT COUNT(*) FROM connections c WHERE c.router_id = r.id AND c.deleted_at IS NULL AND c.status = 'active') AS active_count
                FROM routers r LEFT JOIN agents a ON a.id = r.agent_id WHERE r.deleted_at IS NULL ORDER BY r.name ASC");
        } catch (\Throwable $e) { $routers = []; }

        $olts = [];
        try {
            $olts = Database::all("SELECT o.id, o.name, o.host, o.vendor, o.model, o.is_active,
                    (SELECT COUNT(*) FROM onu_devices d WHERE d.olt_id = o.id) AS onu_count
                FROM olts o WHERE o.deleted_at IS NULL ORDER BY o.name ASC");
        } catch (\Throwable $e) { $olts = []; }

        $links = [];
        try {
            $links = Database::all("SELECT n.router_id, n.olt_id, r.name AS router_name, o.name AS olt_name
                FROM router_nas_links n JOIN routers r ON r.id = n.router_id JOIN olts o ON o.id = n.olt_id
                WHERE r.deleted_at IS NULL AND o.deleted_at IS NULL ORDER BY r.name, o.name");
        } catch (\Throwable $e) { $links = []; }

        $areas = [];
        try {
            $areas = Database::all("SELECT a.id, a.name, z.name AS zone_name,
                    (SELECT COUNT(*) FROM connections c WHERE c.area_id = a.id AND c.deleted_at IS NULL) AS connection_count
                FROM areas a LEFT JOIN zones z ON z.id = a.zone_id ORDER BY a.name ASC LIMIT 200");
        } catch (\Throwable $e) { $areas = []; }

        $routerArea = [];
        try {
            $routerArea = Database::all("SELECT c.router_id, c.area_id, COUNT(*) AS c
                FROM connections c WHERE c.deleted_at IS NULL AND c.router_id IS NOT NULL AND c.area_id IS NOT NULL
                GROUP BY c.router_id, c.area_id");
        } catch (\Throwable $e) { $routerArea = []; }

        $nodes = [];
        $edges = [];
        $nodes[] = ['id' => 'core', 'label' => SettingsService::get('company.name', 'BOL'), 'kind' => 'core', 'meta' => __('net.topology_core')];

        foreach ($routers as $r) {
            $id = 'router:' . $r['id'];
            $nodes[] = [
                'id' => $id,
                'label' => (string) $r['name'],
                'kind' => 'router',
                'meta' => (string) ($r['lan_host'] ?? ''),
                'status' => (string) ($r['status'] ?? 'unknown'),
                'active' => (int) ($r['is_active'] ?? 0) === 1,
                'count' => (int) ($r['connection_count'] ?? 0),
                'active_count' => (int) ($r['active_count'] ?? 0),
            ];
            $edges[] = ['from' => 'core', 'to' => $id, 'kind' => 'core'];
        }
        foreach ($olts as $o) {
            $id = 'olt:' . $o['id'];
            $label = (string) $o['name'];
            $meta = trim((string) (($o['vendor'] ?? '') . ' ' . ($o['model'] ?? '')));
            $nodes[] = ['id' => $id, 'label' => $label, 'kind' => 'olt', 'meta' => $meta !== '' ? $meta : (string) ($o['host'] ?? ''), 'active' => (int) ($o['is_active'] ?? 0) === 1, 'count' => (int) ($o['onu_count'] ?? 0)];
        }
        $seenAreas = [];
        foreach ($routerArea as $ra) {
            $aid = 'area:' . $ra['area_id'];
            $seenAreas[(int) $ra['area_id']] = true;
            $edges[] = ['from' => 'router:' . $ra['router_id'], 'to' => $aid, 'kind' => 'area', 'label' => (string) $ra['c']];
        }
        foreach ($areas as $a) {
            if (!isset($seenAreas[(int) $a['id']]) && (int) $a['connection_count'] === 0) { continue; }
            $label = (string) $a['name'];
            $meta = $a['zone_name'] ? (string) $a['zone_name'] : '';
            $nodes[] = ['id' => 'area:' . $a['id'], 'label' => $label, 'kind' => 'area', 'meta' => $meta, 'count' => (int) ($a['connection_count'] ?? 0)];
        }
        $linkedOlts = [];
        foreach ($links as $l) {
            $edges[] = ['from' => 'router:' . $l['router_id'], 'to' => 'olt:' . $l['olt_id'], 'kind' => 'nas'];
            $linkedOlts[(int) $l['olt_id']] = true;
        }
        // Unlinked OLTs hang off core so they remain visible.
        foreach ($olts as $o) {
            if (!isset($linkedOlts[(int) $o['id']])) {
                $edges[] = ['from' => 'core', 'to' => 'olt:' . $o['id'], 'kind' => 'unlinked'];
            }
        }

        return [
            'nodes' => $nodes,
            'edges' => $edges,
            'stats' => [
                'routers' => count($routers),
                'olts' => count($olts),
                'areas' => count(array_filter($nodes, fn($n) => $n['kind'] === 'area')),
                'connections' => array_sum(array_map(fn($r) => (int) ($r['connection_count'] ?? 0), $routers)),
                'active_connections' => array_sum(array_map(fn($r) => (int) ($r['active_count'] ?? 0), $routers)),
            ],
            'routers' => $routers,
            'olts' => $olts,
        ];
    }
}
