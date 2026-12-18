<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Support\{BillingCalendar, Money};
use DateTimeImmutable as D;

/**
 * Generates subscription invoices (issued in advance, on the first day of each period).
 * plan() is pure/read-only so it can be previewed; run() executes the same plan.
 */
final class BillingEngine
{
    private const MAX_CATCHUP_PERIODS = 3;

    /** @return list<array<string,mixed>> */
    public static function plan(string $asOf, ?string $mode = null, ?int $customerId = null): array
    {
        $as = new D($asOf);
        $where = ["cu.deleted_at IS NULL", "cu.status IN ('active','suspended')", "co.status IN ('active','suspended')", "co.activated_at IS NOT NULL", "pk.auth_type = 'pppoe'", "pk.price > 0"];
        $params = [];
        if ($mode && in_array($mode, ['fixed_monthly', 'calendar', 'anniversary'], true)) { $where[] = 'cu.billing_mode = ?'; $params[] = $mode; }
        if ($customerId) { $where[] = 'cu.id = ?'; $params[] = $customerId; }
        $rows = Database::all(
            'SELECT cu.id AS customer_id, cu.customer_code, cu.full_name, cu.billing_mode, cu.billing_day, cu.anniversary_date, co.id AS connection_id, co.activated_at,
                    pk.name AS package_name, pk.price, (SELECT MAX(i.period_end) FROM invoices i WHERE i.connection_id = co.id) AS last_end
             FROM customers cu JOIN connections co ON co.customer_id = cu.id JOIN packages pk ON pk.id = co.package_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY cu.id, co.id', $params);

        $plan = [];
        foreach ($rows as $r) {
            $activation = substr((string) $r['activated_at'], 0, 10);
            $anchor = $r['anniversary_date'] ?: $activation;
            $day = match ($r['billing_mode']) { 'calendar' => 1, 'fixed_monthly' => max(1, min(28, (int) $r['billing_day'])), default => (int) date('j', strtotime($anchor)) };
            $start = $r['last_end'] ? (new D($r['last_end']))->modify('+1 day') : new D($activation);
            for ($n = 0; $n < self::MAX_CATCHUP_PERIODS && $start <= $as; $n++) {
                $p = BillingCalendar::periodFrom($start, $day);
                $amount = $p['full'] ? Money::fromMinor(Money::toMinor((string) $r['price'])) : Money::prorate((string) $r['price'], $p['days'], $p['cycle_days']);
                if (Money::toMinor($amount) > 0) {
                    $label = $r['package_name'] . ' — ' . $p['start']->format('d M Y') . ' to ' . $p['end']->format('d M Y');
                    $plan[] = [
                        'customer_id' => (int) $r['customer_id'], 'connection_id' => (int) $r['connection_id'], 'customer_code' => $r['customer_code'], 'full_name' => $r['full_name'],
                        'billing_mode' => $r['billing_mode'], 'period_start' => $p['start']->format('Y-m-d'), 'period_end' => $p['end']->format('Y-m-d'),
                        'prorated' => !$p['full'], 'days' => $p['days'], 'cycle_days' => $p['cycle_days'], 'amount' => $amount,
                        'type' => $p['full'] ? 'subscription' : 'proration', 'description' => $label . ($p['full'] ? '' : " (pro-rated {$p['days']}/{$p['cycle_days']} days)"),
                    ];
                }
                $start = $p['end']->modify('+1 day');
            }
        }
        return $plan;
    }

    /** @return array{run_id:int,created:int,skipped:int,failed:int,total:string,errors:list<string>,suspended:int} */
    public static function run(string $asOf, ?string $mode = null, ?int $userId = null): array
    {
        if (!Database::value("SELECT GET_LOCK('bol_billing_run', 0)")) { throw new \DomainException(__('billing.run_in_progress')); }
        try {
            $uid = $userId ?? Auth::id();
            $modeKey = $mode ?: 'all';
            $runId = Database::insert('billing_runs', ['run_key' => $asOf . ':' . $modeKey . ':' . date('His') . bin2hex(random_bytes(2)), 'billing_mode' => $modeKey, 'period_label' => $asOf, 'status' => 'running', 'created_by' => $uid, 'started_at' => date('Y-m-d H:i:s')]);
            $created = $skipped = $failed = 0; $totalMinor = 0; $errors = []; $brokenConnections = [];
            $dueDays = (int) SettingsService::get('billing.due_days', 7);

            foreach (self::plan($asOf, $mode) as $item) {
                if (isset($brokenConnections[$item['connection_id']])) { continue; } // never leave a gap in a connection's periods
                try {
                    InvoiceService::create([
                        'customer_id' => $item['customer_id'], 'connection_id' => $item['connection_id'], 'billing_run_id' => $runId, 'billing_mode' => $item['billing_mode'],
                        'period_start' => $item['period_start'], 'period_end' => $item['period_end'], 'issue_date' => $asOf, 'due_date' => date('Y-m-d', strtotime("$asOf +$dueDays days")),
                        'items' => [['type' => $item['type'], 'description' => $item['description'], 'quantity' => 1, 'unit_price' => $item['amount'], 'period_start' => $item['period_start'], 'period_end' => $item['period_end']]],
                        'created_by' => $uid,
                    ]);
                    $created++; $totalMinor += Money::toMinor($item['amount']);
                } catch (\PDOException $e) {
                    if ($e->getCode() === '23000') { $skipped++; continue; } // period already invoiced (unique key) - safe to re-run
                    $failed++; $brokenConnections[$item['connection_id']] = true; $errors[] = "{$item['customer_code']}: " . $e->getMessage();
                } catch (\Throwable $e) {
                    $failed++; $brokenConnections[$item['connection_id']] = true; $errors[] = "{$item['customer_code']}: " . $e->getMessage();
                }
            }
            DunningService::markOverdue();
            $suspended = SettingsService::get('billing.auto_suspend_enabled', '1') === '1' ? DunningService::suspendOverdue($asOf) : 0;

            Database::update('billing_runs', ['status' => $failed && !$created ? 'failed' : 'completed', 'invoices_created' => $created, 'invoices_skipped' => $skipped, 'total_amount' => Money::fromMinor($totalMinor),
                'error_message' => $errors ? mb_substr(implode(' | ', array_slice($errors, 0, 5)), 0, 500) : null, 'finished_at' => date('Y-m-d H:i:s')], 'id = ?', [$runId]);
            AuditService::log('billing.run', 'billing_run', $runId, null, ['as_of' => $asOf, 'mode' => $modeKey, 'created' => $created, 'skipped' => $skipped, 'failed' => $failed, 'total' => Money::fromMinor($totalMinor), 'suspended' => $suspended], $uid);
            return ['run_id' => $runId, 'created' => $created, 'skipped' => $skipped, 'failed' => $failed, 'total' => Money::fromMinor($totalMinor), 'errors' => $errors, 'suspended' => $suspended];
        } finally {
            Database::value("SELECT RELEASE_LOCK('bol_billing_run')");
        }
    }
}
