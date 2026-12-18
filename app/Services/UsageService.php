<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Models\Customer;

/**
 * Usage accounting & walled garden.
 *
 * Tracks per-connection data usage within a billing cycle and enforces package data quotas.
 * All money is BDT. Byte totals come from active_sessions (live, ever-increasing counters) plus
 * session_history (closed sessions). The usage_accounts table caches per-cycle totals so hot paths
 * (router health ingestion, portal usage lookups) never rescan history.
 */
final class UsageService
{
    public const CYCLE_PERIODS = ['calendar', 'anniversary', 'fixed_monthly'];
    private const ALERT_THRESHOLDS = [50, 75, 90, 100];

    /** Current cycle dates for a customer based on billing mode and (optional) day. */
    public static function cycleDates(string $mode, ?int $billingDay, ?string $anniversaryDate): array
    {
        $today = new \DateTimeImmutable();
        $now = $today->format('Y-m-d');
        $day = $billingDay ? max(1, min(28, (int) $billingDay)) : null;

        if ($mode === 'fixed_monthly' && $day) {
            $start = new \DateTimeImmutable($today->format('Y-m') . "-$day");
            if ($start > $today) { $start = $start->modify('-1 month'); }
            $end = clone $start; $end->modify('+1 month -1 day');
            return ['cycle_start' => $start->format('Y-m-d'), 'cycle_end' => $end->format('Y-m-d'), 'today' => $now];
        }
        if ($mode === 'anniversary' && $anniversaryDate) {
            $ann = \DateTimeImmutable::createFromFormat('Y-m-d', $anniversaryDate);
            $day2 = max(1, min(28, (int) $ann->format('d')));
            $mon = max(1, min(12, (int) $ann->format('m')));
            $start = new \DateTimeImmutable($today->format('Y') . "-$mon-$day2");
            if ($start > $today) { $start = $start->modify('-1 year'); }
            $end = clone $start; $end->modify('+1 year -1 day');
            return ['cycle_start' => $start->format('Y-m-d'), 'cycle_end' => $end->format('Y-m-d'), 'today' => $now];
        }
        // calendar: 1st -> last day of month
        $start = new \DateTimeImmutable("$today->format('Y-m') . '-01'");
        $end = clone $start; $end->modify('+1 month -1 day');
        return ['cycle_start' => $start->format('Y-m-d'), 'cycle_end' => $end->format('Y-m-d'), 'today' => $now];
    }

    /** Reconcile one connection's usage for its current cycle and enforce quota. Returns the usage row. */
    public static function reconcileConnection(int $connectionId): ?array
    {
        $conn = Database::one('SELECT c.*, cu.id AS customer_id, cu.full_name, cu.status AS cust_status, cu.auto_suspend,
            p.data_quota_mb, cu.billing_mode, cu.billing_day, cu.anniversary_date
            FROM connections c
            JOIN customers cu ON cu.id = c.customer_id
            JOIN packages p ON p.id = c.package_id
            WHERE c.id = ?', [$connectionId]);
        if (!$conn) { return null; }

        $dates = self::cycleDates($conn['billing_mode'], $conn['billing_day'], $conn['anniversaryDate'] ?? null);
        $cycleStart = $dates['cycle_start']; $cycleEnd = $dates['cycle_end']; $today = $dates['today'];

        // Total bytes ever seen for this connection within the cycle: live counter + closed history.
        $live = Database::one("SELECT COALESCE(SUM(bytes_in),0) bi, COALESCE(SUM(bytes_out),0) bo FROM active_sessions WHERE connection_id = ?", [$connectionId]);
        $hist = Database::one("SELECT COALESCE(SUM(bytes_in),0) bi, COALESCE(SUM(bytes_out),0) bo FROM session_history WHERE connection_id = ? AND started_at >= ? AND (ended_at IS NULL OR ended_at <= ?)", [$connectionId, $cycleStart . ' 00:00:00', $cycleEnd . ' 23:59:59']);
        $bytesIn  = (int) ($live['bi'] ?? 0) + (int) ($hist['bi'] ?? 0);
        $bytesOut = (int) ($live['bo'] ?? 0) + (int) ($hist['bo'] ?? 0);
        $totalMb  = (int) round(($bytesIn + $bytesOut) / 1048576);

        $quotaMb = (int) ($conn['data_quota_mb'] ?? 0);
        $exceeded = $quotaMb > 0 && $totalMb >= $quotaMb;
        $autoSuspended = $exceeded && (int) $conn['auto_suspend'] === 1 && in_array($conn['cust_status'], ['active', 'suspended'], true);

        // Idempotent upsert of the usage cache row.
        $existing = Database::one('SELECT id FROM usage_accounts WHERE connection_id = ? AND cycle_start = ?', [$connectionId, $cycleStart]);
        if ($existing) {
            Database::update('usage_accounts', [
                'bytes_in' => $bytesIn, 'bytes_out' => $bytesOut, 'quota_mb' => $quotaMb,
                'quota_exceeded' => (int) $exceeded, 'auto_suspended' => (int) $autoSuspended,
                'last_reconciled_at' => date('Y-m-d H:i:s'), 'cycle_end' => $cycleEnd,
            ], 'id = ?', [(int) $existing['id']]);
            $usageId = (int) $existing['id'];
        } else {
            $usageId = (int) Database::insert('usage_accounts', [
                'connection_id' => $connectionId, 'cycle_start' => $cycleStart, 'cycle_end' => $cycleEnd,
                'bytes_in' => $bytesIn, 'bytes_out' => $bytesOut, 'quota_mb' => $quotaMb,
                'quota_exceeded' => (int) $exceeded, 'auto_suspended' => (int) $autoSuspended,
                'last_reconciled_at' => date('Y-m-d H:i:s'),
            ]);
        }

        // Enforce walled garden: suspend connections that exceeded quota this cycle.
        if ($autoSuspended && $conn['cust_status'] === 'active') {
            Customer::setStatus((int) $conn['customer_id'], 'suspended', 'quota_exceeded', Auth::id());
        }

        // Alert at configured thresholds (idempotent per threshold per cycle).
        if ($quotaMb > 0) {
            $pct = (int) (($totalMb / $quotaMb) * 100);
            foreach (self::ALERT_THRESHOLDS as $th) {
                if ($pct >= $th && $pct < $th + 1) {
                    $already = Database::value('SELECT COUNT(*) FROM usage_alerts WHERE connection_id = ? AND threshold_percent = ? AND DATE(sent_at) = ?',
                        [$connectionId, $th, $today]);
                    if ((int) $already === 0) {
                        Database::insert('usage_alerts', [
                            'connection_id' => $connectionId, 'customer_id' => (int) $conn['customer_id'],
                            'threshold_percent' => $th, 'sent_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }
        }

        return Database::one('SELECT * FROM usage_accounts WHERE id = ?', [$usageId]);
    }

    /** Reconcile every active connection with a data quota on this router (called by network ingest). */
    public static function reconcileRouter(int $routerId): array
    {
        $rows = Database::all("SELECT c.id FROM connections c JOIN customers cu ON cu.id = c.customer_id
            WHERE c.router_id = ? AND cu.deleted_at IS NULL AND cu.status IN ('active','suspended')", [$routerId]);
        $n = 0;
        foreach ($rows as $r) { self::reconcileConnection((int) $r['id']); $n++; }
        return ['connections' => $n];
    }

    /** Per-customer usage summary for the current cycle. */
    public static function customerSummary(int $customerId, string $cycleStart): array
    {
        $conns = Database::all("SELECT c.id, c.username, p.data_quota_mb, c.status, u.bytes_in, u.bytes_out, u.quota_exceeded, u.auto_suspended
            FROM connections c JOIN packages p ON p.id = c.package_id
            LEFT JOIN usage_accounts u ON u.connection_id = c.id AND u.cycle_start = ?
            WHERE c.customer_id = ? ORDER BY c.id", [$cycleStart, $customerId]);
        $totalIn = $totalOut = 0;
        foreach ($conns as $c) {
            $c['bytes_in']  = (int) ($c['bytes_in'] ?? 0);
            $c['bytes_out'] = (int) ($c['bytes_out'] ?? 0);
            $totalIn += $c['bytes_in']; $totalOut += $c['bytes_out'];
        }
        return ['connections' => $conns, 'bytes_in' => $totalIn, 'bytes_out' => $totalOut];
    }

    /** System-wide usage for a cycle window (for the usage report). */
    public static function systemUsage(string $from, string $to): array
    {
        $rows = Database::all("SELECT cu.id AS customer_id, cu.full_name, cu.customer_code, cu.reseller_id,
            SUM(u.bytes_in) bytes_in, SUM(u.bytes_out) bytes_out, COUNT(DISTINCT c.id) conns
            FROM usage_accounts u
            JOIN connections c ON c.id = u.connection_id
            JOIN customers cu ON cu.id = c.customer_id
            WHERE u.cycle_start BETWEEN ? AND ? AND cu.deleted_at IS NULL
            GROUP BY cu.id ORDER BY (SUM(u.bytes_in) + SUM(u.bytes_out)) DESC", [$from, $to]);
        $gb = fn($b) => number_format(($b ?? 0) / 1073741824, 2);
        $totalIn = $totalOut = 0;
        foreach ($rows as $r) {
            $r['bytes_in']  = (int) ($r['bytes_in'] ?? 0);
            $r['bytes_out'] = (int) ($r['bytes_out'] ?? 0);
            $totalIn += $r['bytes_in']; $totalOut += $r['bytes_out'];
            $r['total_gb'] = $gb($r['bytes_in'] + $r['bytes_out']);
        }
        return ['rows' => $rows, 'total_in_gb' => $gb($totalIn), 'total_out_gb' => $gb($totalOut), 'total_gb' => $gb($totalIn + $totalOut)];
    }

    /** MB used by a connection in its current cycle (for the portal). */
    public static function connectionUsage(int $connectionId): array
    {
        $row = Database::one("SELECT u.bytes_in, u.bytes_out, u.quota_mb, u.quota_exceeded, u.auto_suspended, u.cycle_start, u.cycle_end
            FROM usage_accounts u JOIN connections c ON c.id = u.connection_id WHERE u.connection_id = ? ORDER BY u.id DESC LIMIT 1", [$connectionId]);
        if (!$row) { return ['bytes_in' => 0, 'bytes_out' => 0, 'quota_mb' => 0, 'used_mb' => 0, 'quota_exceeded' => false, 'auto_suspended' => false, 'cycle_start' => null, 'cycle_end' => null]; }
        $used = (int) round(((int) ($row['bytes_in'] ?? 0) + (int) ($row['bytes_out'] ?? 0)) / 1048576);
        return ['bytes_in' => (int) ($row['bytes_in'] ?? 0), 'bytes_out' => (int) ($row['bytes_out'] ?? 0),
            'quota_mb' => (int) ($row['quota_mb'] ?? 0), 'used_mb' => $used,
            'quota_exceeded' => (int) $row['quota_exceeded'] === 1, 'auto_suspended' => (int) $row['auto_suspended'] === 1,
            'cycle_start' => $row['cycle_start'], 'cycle_end' => $row['cycle_end']];
    }
}
