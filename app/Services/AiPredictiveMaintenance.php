<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

/**
 * Phase 3 — Predictive Maintenance & Health Scoring
 *
 * Analyzes historical data to predict:
 *   - Bandwidth exhaustion (router/link level)
 *   - Recurring network problems (flapping interfaces, repeated job failures)
 *   - Router health score (0-100)
 *   - Business health score (0-100)
 */
final class AiPredictiveMaintenance
{
    // ─────────────────────────── Public API ───────────────────────────

    public static function analyze(): array
    {
        $bandwidth = self::predictBandwidthExhaustion();
        $recurring = self::detectRecurringProblems();
        $routerScores = self::calculateRouterHealthScores();
        $businessScore = self::calculateBusinessHealthScore();

        return [
            'bandwidth_exhaustion' => $bandwidth,
            'recurring_problems'   => $recurring,
            'router_health'        => $routerScores,
            'business_health'      => $businessScore,
            'generated_at'         => date('Y-m-d H:i:s'),
        ];
    }

    public static function getRouterHealth(int $routerId): ?array
    {
        $all = self::calculateRouterHealthScores();
        foreach ($all as $r) {
            if ((int) $r['router_id'] === $routerId) {
                return $r;
            }
        }
        return null;
    }

    // ─────────────────────────── Bandwidth Exhaustion ───────────────────────────

    private static function predictBandwidthExhaustion(): array
    {
        $routers = Database::all('SELECT id, name, bandwidth_limit_mbps FROM routers WHERE is_active = 1 AND bandwidth_limit_mbps > 0');
        $results = [];

        foreach ($routers as $router) {
            $usage = Database::all(
                'SELECT AVG(rx_bytes + tx_bytes) / 1024 / 1024 AS avg_mbps
                 FROM router_traffic_logs
                 WHERE router_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)',
                [(int) $router['id']]
            );
            $avgMbps = (float) ($usage[0]['avg_mbps'] ?? 0);
            $limit = (float) $router['bandwidth_limit_mbps'];
            if ($limit <= 0) continue;

            $pct = $avgMbps / $limit * 100;
            $daysToExhaust = ($pct > 0 && $pct < 100) ? (int) ceil((100 - $pct) / ($pct / 7)) : null;

            $results[] = [
                'router_id'        => (int) $router['id'],
                'router_name'      => $router['name'],
                'current_avg_mbps' => round($avgMbps, 2),
                'limit_mbps'       => $limit,
                'utilization_pct'  => round($pct, 1),
                'trend'            => self::trendLabel($pct),
                'days_to_exhaust'  => $daysToExhaust,
                'severity'         => self::severityFromPct($pct),
            ];
        }

        usort($results, fn($a, $b) => $b['utilization_pct'] <=> $a['utilization_pct']);
        return $results;
    }

    // ─────────────────────────── Recurring Problems ───────────────────────────

    private static function detectRecurringProblems(): array
    {
        $problems = [];

        // 1. Router flapping (repeated up/down in 24h)
        $flaps = Database::all(
            'SELECT r.id, r.name, COUNT(*) cnt
             FROM router_health_logs h
             JOIN routers r ON r.id = h.router_id
             WHERE h.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
               AND h.status IN ("down","up")
             GROUP BY r.id, r.name
             HAVING cnt >= 5'
        );
        foreach ($flaps as $f) {
            $problems[] = [
                'type'        => 'router_flapping',
                'router_id'   => (int) $f['id'],
                'router_name' => $f['name'],
                'count'       => (int) $f['cnt'],
                'window'      => '24h',
                'severity'    => (int) $f['cnt'] >= 10 ? 'high' : 'medium',
                'detail'      => "Router flapped {$f['cnt']} times in 24h",
            ];
        }

        // 2. Repeated job failures (agent jobs)
        $failures = Database::all(
            'SELECT r.id, r.name, COUNT(*) cnt
             FROM router_jobs j
             JOIN routers r ON r.id = j.router_id
             WHERE j.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
               AND j.status = "failed"
             GROUP BY r.id, r.name
             HAVING cnt >= 3'
        );
        foreach ($failures as $f) {
            $problems[] = [
                'type'        => 'repeated_job_failures',
                'router_id'   => (int) $f['id'],
                'router_name' => $f['name'],
                'count'       => (int) $f['cnt'],
                'window'      => '24h',
                'severity'    => (int) $f['cnt'] >= 10 ? 'high' : 'medium',
                'detail'      => "{$f['cnt']} agent job failures in 24h",
            ];
        }

        // 3. PPPoE/Hotspot repeated disconnects (radius logs if available)
        $pppoeDisc = Database::all(
            'SELECT r.id, r.name, COUNT(*) cnt
             FROM router_pppoe_logs h
             JOIN routers r ON r.id = h.router_id
             WHERE h.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
               AND h.action IN ("disconnect","timeout")
             GROUP BY r.id, r.name
             HAVING cnt >= 10'
        );
        foreach ($pppoeDisc as $f) {
            $problems[] = [
                'type'        => 'pppoe_disconnects',
                'router_id'   => (int) $f['id'],
                'router_name' => $f['name'],
                'count'       => (int) $f['cnt'],
                'window'      => '24h',
                'severity'    => (int) $f['cnt'] >= 50 ? 'high' : 'medium',
                'detail'      => "{$f['cnt']} PPPoE disconnects in 24h",
            ];
        }

        usort($problems, fn($a, $b) => ['high' => 3, 'medium' => 2, 'low' => 1][$b['severity']] <=> ['high' => 3, 'medium' => 2, 'low' => 1][$a['severity']]);
        return $problems;
    }

    // ─────────────────────────── Router Health Score ───────────────────────────

    private static function calculateRouterHealthScores(): array
    {
        $routers = Database::all('SELECT id, name FROM routers WHERE is_active = 1');
        $scores = [];

        foreach ($routers as $r) {
            $id = (int) $r['id'];

            // Factors (each 0-100)
            $uptime      = self::uptimeScore($id);
            $cpu         = self::resourceScore($id, 'cpu');
            $memory      = self::resourceScore($id, 'memory');
            $temperature = self::temperatureScore($id);
            $jobs        = self::jobSuccessScore($id);
            $traffic     = self::trafficAnomalyScore($id);

            // Weighted average
            $weights = [
                'uptime'      => 30,
                'cpu'         => 15,
                'memory'      => 15,
                'temperature' => 10,
                'jobs'        => 20,
                'traffic'     => 10,
            ];
            $totalWeight = array_sum($weights);
            $weightedSum =
                $uptime * $weights['uptime'] +
                $cpu * $weights['cpu'] +
                $memory * $weights['memory'] +
                $temperature * $weights['temperature'] +
                $jobs * $weights['jobs'] +
                $traffic * $weights['traffic'];

            $score = (int) round($weightedSum / $totalWeight);

            $scores[] = [
                'router_id'      => $id,
                'router_name'    => $r['name'],
                'health_score'   => $score,
                'health_label'   => self::healthLabel($score),
                'factors'        => compact('uptime', 'cpu', 'memory', 'temperature', 'jobs', 'traffic'),
                'last_checked'   => date('Y-m-d H:i:s'),
            ];
        }

        usort($scores, fn($a, $b) => $a['health_score'] <=> $b['health_score']); // worst first
        return $scores;
    }

    private static function uptimeScore(int $routerId): int
    {
        $logs = Database::all(
            'SELECT status, created_at FROM router_health_logs
             WHERE router_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
             ORDER BY created_at',
            [$routerId]
        );
        if (!$logs) return 100;

        $downCount = 0;
        $total = count($logs);
        foreach ($logs as $l) {
            if ($l['status'] === 'down') $downCount++;
        }
        $upPct = ($total - $downCount) / $total * 100;
        return (int) round($upPct);
    }

    private static function resourceScore(int $routerId, string $metric): int
    {
        $col = $metric === 'cpu' ? 'cpu_load' : 'memory_usage';
        $avg = Database::one(
            "SELECT AVG($col) avg_val FROM router_health_logs
             WHERE router_id = ? AND $col IS NOT NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
            [$routerId]
        );
        $val = (float) ($avg['avg_val'] ?? 0);
        if ($val <= 0) return 100;
        if ($val >= 90) return 20;
        if ($val >= 75) return 50;
        if ($val >= 60) return 75;
        return 100;
    }

    private static function temperatureScore(int $routerId): int
    {
        $avg = Database::one(
            'SELECT AVG(temperature) avg_val FROM router_health_logs
             WHERE router_id = ? AND temperature IS NOT NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)',
            [$routerId]
        );
        $val = (float) ($avg['avg_val'] ?? 0);
        if ($val <= 0) return 100;
        if ($val >= 70) return 30;
        if ($val >= 60) return 60;
        return 100;
    }

    private static function jobSuccessScore(int $routerId): int
    {
        $stats = Database::one(
            'SELECT COUNT(*) total, SUM(status = "success") ok FROM router_jobs
             WHERE router_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)',
            [$routerId]
        );
        $total = (int) ($stats['total'] ?? 0);
        if ($total === 0) return 100;
        $ok = (int) ($stats['ok'] ?? 0);
        return (int) round($ok / $total * 100);
    }

    private static function trafficAnomalyScore(int $routerId): int
    {
        // Check for sudden drops/spikes in last hour vs 7-day avg
        $recent = Database::one(
            'SELECT AVG(rx_bytes + tx_bytes) avg_val FROM router_traffic_logs
             WHERE router_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)',
            [$routerId]
        );
        $baseline = Database::one(
            'SELECT AVG(rx_bytes + tx_bytes) avg_val FROM router_traffic_logs
             WHERE router_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
               AND created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)',
            [$routerId]
        );
        $r = (float) ($recent['avg_val'] ?? 0);
        $b = (float) ($baseline['avg_val'] ?? 0);
        if ($b <= 0 || $r <= 0) return 100;
        $ratio = $r / $b;
        if ($ratio < 0.3 || $ratio > 3.0) return 40; // anomalous
        if ($ratio < 0.5 || $ratio > 2.0) return 70;
        return 100;
    }

    // ─────────────────────────── Business Health Score ───────────────────────────

    private static function calculateBusinessHealthScore(): array
    {
        $factors = [];

        // Revenue trend (30%)
        $rev = self::revenueTrendFactor();
        $factors['revenue_trend'] = $rev;

        // Collection rate (25%)
        $coll = self::collectionRateFactor();
        $factors['collection_rate'] = $coll;

        // Churn risk (20%)
        $churn = self::churnRiskFactor();
        $factors['churn_risk'] = $churn;

        // Network health (15%)
        $net = self::networkHealthFactor();
        $factors['network_health'] = $net;

        // Ticket resolution (10%)
        $tix = self::ticketResolutionFactor();
        $factors['ticket_resolution'] = $tix;

        $weights = [
            'revenue_trend'     => 30,
            'collection_rate'   => 25,
            'churn_risk'        => 20,
            'network_health'    => 15,
            'ticket_resolution' => 10,
        ];
        $totalWeight = array_sum($weights);
        $weightedSum = 0;
        foreach ($weights as $k => $w) {
            $weightedSum += $factors[$k]['score'] * $w;
        }
        $score = (int) round($weightedSum / $totalWeight);

        return [
            'score'        => $score,
            'label'        => self::healthLabel($score),
            'factors'      => $factors,
            'calculated_at'=> date('Y-m-d H:i:s'),
        ];
    }

    private static function revenueTrendFactor(): array
    {
        $months = Database::all(
            'SELECT DATE_FORMAT(created_at, "%Y-%m") m, SUM(amount) total
             FROM payments
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
             GROUP BY m
             ORDER BY m'
        );
        if (count($months) < 2) return ['score' => 70, 'detail' => 'Insufficient data'];

        $vals = array_column($months, 'total');
        $slope = self::linearSlope($vals);
        $score = 50;
        if ($slope > 0.05) $score = 90;
        elseif ($slope > 0) $score = 75;
        elseif ($slope > -0.05) $score = 60;
        elseif ($slope > -0.15) $score = 40;
        else $score = 20;

        return ['score' => $score, 'detail' => 'Revenue trend slope: ' . round($slope, 4)];
    }

    private static function collectionRateFactor(): array
    {
        $data = Database::one(
            'SELECT
                SUM(CASE WHEN status = "paid" THEN amount ELSE 0 END) paid,
                SUM(amount) total
             FROM invoices
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)'
        );
        $total = (float) ($data['total'] ?? 0);
        if ($total <= 0) return ['score' => 70, 'detail' => 'No invoices'];
        $rate = (float) ($data['paid'] ?? 0) / $total * 100;
        $score = (int) min(100, max(0, $rate * 1.2)); // 83% -> 100
        return ['score' => $score, 'detail' => "Collection rate: {$rate}%"];
    }

    private static function churnRiskFactor(): array
    {
        $high = Database::one(
            'SELECT COUNT(*) c FROM customers
             WHERE status = "active"
               AND (overdue_amount > monthly_charge * 2 OR DATEDIFF(NOW(), last_payment_date) > 60)'
        );
        $total = Database::one('SELECT COUNT(*) c FROM customers WHERE status = "active"');
        $highCnt = (int) ($high['c'] ?? 0);
        $totalCnt = (int) ($total['c'] ?? 1);
        $pct = $highCnt / $totalCnt * 100;
        $score = (int) max(0, 100 - $pct * 2);
        return ['score' => $score, 'detail' => "High-risk customers: {$pct}%"];
    }

    private static function networkHealthFactor(): array
    {
        $routers = Database::all('SELECT COUNT(*) c FROM routers WHERE is_active = 1');
        $online = Database::all('SELECT COUNT(*) c FROM routers WHERE is_active = 1 AND last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)');
        $total = (int) ($routers[0]['c'] ?? 1);
        $onCnt = (int) ($online[0]['c'] ?? 0);
        $pct = $total > 0 ? $onCnt / $total * 100 : 100;
        return ['score' => (int) $pct, 'detail' => "Routers online: {$onCnt}/{$total}"];
    }

    private static function ticketResolutionFactor(): array
    {
        $data = Database::one(
            'SELECT COUNT(*) total, SUM(status = "resolved") resolved
             FROM tickets
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'
        );
        $total = (int) ($data['total'] ?? 0);
        if ($total === 0) return ['score' => 80, 'detail' => 'No tickets'];
        $rate = (int) ($data['resolved'] ?? 0) / $total * 100;
        return ['score' => (int) min(100, $rate * 1.25), 'detail' => "Resolution rate: {$rate}%"];
    }

    // ─────────────────────────── Helpers ───────────────────────────

    private static function linearSlope(array $y): float
    {
        $n = count($y);
        $x = range(1, $n);
        $sumX = array_sum($x);
        $sumY = array_sum($y);
        $sumXY = 0;
        $sumX2 = 0;
        for ($i = 0; $i < $n; $i++) {
            $sumXY += $x[$i] * $y[$i];
            $sumX2 += $x[$i] * $x[$i];
        }
        $denom = $n * $sumX2 - $sumX * $sumX;
        if ($denom === 0) return 0;
        return ($n * $sumXY - $sumX * $sumY) / $denom;
    }

    private static function trendLabel(float $pct): string
    {
        if ($pct >= 80) return 'critical';
        if ($pct >= 60) return 'rising';
        if ($pct >= 40) return 'stable';
        return 'low';
    }

    private static function severityFromPct(float $pct): string
    {
        if ($pct >= 90) return 'critical';
        if ($pct >= 75) return 'high';
        if ($pct >= 50) return 'medium';
        return 'low';
    }

    private static function healthLabel(int $score): string
    {
        if ($score >= 90) return 'Excellent';
        if ($score >= 75) return 'Good';
        if ($score >= 60) return 'Fair';
        if ($score >= 40) return 'Poor';
        return 'Critical';
    }
}