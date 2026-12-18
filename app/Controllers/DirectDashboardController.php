<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response};
use App\Network\{RouterManager, SessionManager};

/**
 * MikroTik Direct API Network Dashboard.
 */
final class DirectDashboardController extends Controller
{
    public function index(): void
    {
        $this->authorize('network.view');

        $routers = RouterManager::all(true);
        $totalRouters = count($routers);
        $onlineRouters = 0;
        $offlineRouters = 0;
        $degradedRouters = 0;
        $totalCpu = 0;
        $totalMem = 0;
        $cpuCount = 0;

        foreach ($routers as $r) {
            switch ($r['status']) {
                case 'online': $onlineRouters++; break;
                case 'offline': $offlineRouters++; break;
                case 'degraded': $degradedRouters++; break;
            }
            $health = Database::one('SELECT cpu_load, free_memory_mb FROM router_health_logs WHERE router_id = ? ORDER BY id DESC LIMIT 1', [(int) $r['id']]);
            if ($health !== null) {
                if ($health['cpu_load'] !== null) { $totalCpu += (int) $health['cpu_load']; $cpuCount++; }
                if ($health['free_memory_mb'] !== null) { $totalMem += (int) $health['free_memory_mb']; }
            }
        }

        $totalPppoe = (int) Database::value("SELECT COUNT(*) FROM connections WHERE auth_type = 'pppoe'");
        $totalHotspot = (int) Database::value("SELECT COUNT(*) FROM connections WHERE auth_type = 'hotspot'");
        $activePppoe = (int) Database::value("SELECT COUNT(*) FROM connections WHERE auth_type = 'pppoe' AND status = 'active'");
        $activeHotspot = (int) Database::value("SELECT COUNT(*) FROM connections WHERE auth_type = 'hotspot' AND status = 'active'");
        $suspended = (int) Database::value("SELECT COUNT(*) FROM connections WHERE status = 'suspended'");
        $pendingJobs = (int) Database::value("SELECT COUNT(*) FROM network_jobs WHERE status = 'queued'");
        $failedJobs = (int) Database::value("SELECT COUNT(*) FROM network_jobs WHERE status IN ('failed', 'dead')");

        $avgCpu = $cpuCount > 0 ? round($totalCpu / $cpuCount, 1) : null;

        $this->view('direct/dashboard/index', [
            'title' => __('net.dashboard'),
            'active' => 'dashboard',
            'stats' => [
                'total_routers' => $totalRouters,
                'online_routers' => $onlineRouters,
                'offline_routers' => $offlineRouters,
                'degraded_routers' => $degradedRouters,
                'total_pppoe' => $totalPppoe,
                'total_hotspot' => $totalHotspot,
                'active_pppoe' => $activePppoe,
                'active_hotspot' => $activeHotspot,
                'suspended' => $suspended,
                'pending_jobs' => $pendingJobs,
                'failed_jobs' => $failedJobs,
                'avg_cpu' => $avgCpu,
                'total_memory_mb' => $totalMem,
            ],
            'routers' => $routers,
        ], 'layouts/direct');
    }

    /** AJAX: live stats refresh. */
    public function live(): void
    {
        $this->authorize('network.view');
        if (!$this->request->isAjax()) {
            Response::abort(403);
        }
        $routers = RouterManager::all(true);
        $online = 0; $offline = 0;
        foreach ($routers as $r) {
            if ($r['status'] === 'online') { $online++; } else { $offline++; }
        }
        $this->json([
            'online_routers' => $online,
            'offline_routers' => $offline,
            'total_routers' => count($routers),
            'active_pppoe' => (int) Database::value("SELECT COUNT(*) FROM connections WHERE auth_type = 'pppoe' AND status = 'active'"),
            'active_hotspot' => (int) Database::value("SELECT COUNT(*) FROM connections WHERE auth_type = 'hotspot' AND status = 'active'"),
            'pending_jobs' => (int) Database::value("SELECT COUNT(*) FROM network_jobs WHERE status = 'queued'"),
            'failed_jobs' => (int) Database::value("SELECT COUNT(*) FROM network_jobs WHERE status IN ('failed', 'dead')"),
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
    }

    private function authorize(string $perm): void
    {
        if (!Auth::can($perm)) {
            Response::abort(403);
        }
    }
}
