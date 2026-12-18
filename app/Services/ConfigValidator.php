<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Config, Database};

final class ConfigValidator
{
    /** Pre-install environment checks. Each: [label, ok, detail, blocking] */
    public static function requirements(): array
    {
        $min = (string) Config::get('min_php', '8.2.0');
        $dirs = ['storage', 'storage/logs', 'storage/backups', 'storage/cache', 'storage/sessions', 'config'];
        $checks = [
            ['PHP >= ' . $min, version_compare(PHP_VERSION, $min, '>='), PHP_VERSION, true],
        ];
        foreach (['pdo_mysql', 'openssl', 'mbstring', 'json', 'ctype', 'zlib', 'dom'] as $ext) {
            $checks[] = ["Extension: $ext", extension_loaded($ext), extension_loaded($ext) ? 'loaded' : 'missing', true];
        }
        foreach (['gd' => 'PDF images', 'zip' => 'Excel export (Phase 6)', 'intl' => 'Number formatting'] as $ext => $why) {
            $checks[] = ["Extension: $ext (recommended)", extension_loaded($ext), $why, false];
        }
        $checks[] = ['AES-256-GCM available', in_array('aes-256-gcm', openssl_get_cipher_methods(), true), 'credential encryption', true];
        foreach ($dirs as $d) {
            $p = BASE_PATH . '/' . $d;
            $checks[] = ["Writable: /$d", is_dir($p) && is_writable($p), is_dir($p) ? 'ok' : 'missing', true];
        }
        return $checks;
    }

    /** Post-install runtime health, shown in Settings -> System check. */
    public static function runtime(): array
    {
        $out = [];
        $key = base64_decode((string) Config::env('app_key', ''), true);
        $out[] = ['Application key', $key !== false && strlen($key) === 32, 'AES-256 key in config/env.php'];
        $out[] = ['Debug mode off', !Config::env('debug', false), Config::env('debug', false) ? 'Disable "debug" in config/env.php' : 'ok'];
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $out[] = ['HTTPS in use', $https, $https ? 'ok' : 'Required before connecting a BOL Network Agent'];
        foreach (['storage/logs', 'storage/backups', 'storage/sessions', 'config'] as $d) {
            $out[] = ["Writable /$d", is_writable(BASE_PATH . '/' . $d), ''];
        }
        $out[] = ['config/env.php not web-readable', !str_contains((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), 'config'), 'Document root must be /public (or use the root .htaccess)'];
        try {
            $trg = (int) Database::value("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg\\_%'");
            $out[] = ['Append-only DB triggers installed', $trg >= 10, "$trg triggers (optional hardening; needs TRIGGER privilege)"];
            $ledger = LedgerService::integrityCheck();
            $out[] = ['Ledger balanced (debits = credits)', $ledger['ok'], "Dr {$ledger['debit']} / Cr {$ledger['credit']}"];
            if (Database::value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'advance_applications'")) {
                $ar = ReconciliationService::receivableMismatches(5); $adv = ReconciliationService::advanceMismatches(5); $paid = ReconciliationService::invoicePaidMismatches(5);
                $out[] = ['Receivables: ledger = invoices', !$ar, $ar ? count($ar) . ' customers differ, first: ' . $ar[0]['customer_code'] : 'ok'];
                $out[] = ['Advance balances: wallet = history = ledger', !$adv, $adv ? count($adv) . ' customers differ, first: ' . $adv[0]['customer_code'] : 'ok'];
                $out[] = ['Invoice paid amounts = allocations', !$paid, $paid ? 'first: ' . $paid[0]['invoice_no'] : 'ok'];
            }
            $broken = AuditService::verifyChain();
            $out[] = ['Audit log chain intact', $broken === null, $broken === null ? 'ok' : "Broken at audit row #$broken"];
            $last = Database::value('SELECT MAX(created_at) FROM backup_logs');
            $out[] = ['Backup within 48h', $last && strtotime($last) > time() - 172800, $last ? "Last: $last" : 'No backup yet - schedule cron/backup.php'];
            if (Database::value("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'network_jobs' AND column_name = 'spec_hash'")) {
                $agents = Database::all('SELECT name, last_seen_at FROM agents WHERE is_active = 1');
                $stale = array_filter($agents, fn($a) => !$a['last_seen_at'] || strtotime($a['last_seen_at']) < time() - 300);
                $out[] = ['Network agents reporting (last 5 min)', $agents && !$stale, !$agents ? 'No agent registered yet (Phase 3)' : ($stale ? 'Silent: ' . implode(', ', array_column($stale, 'name')) : count($agents) . ' online')];
                $dead = (int) Database::value("SELECT COUNT(*) FROM network_jobs WHERE status = 'dead'");
                $out[] = ['No dead network jobs', $dead === 0, $dead ? "$dead job(s) need attention in Network operations" : 'ok'];
                $pend = (int) Database::value("SELECT COUNT(*) FROM connections WHERE provision_state IN ('pending','failed') AND status <> 'pending'");
                $out[] = ['Connections in sync with routers', $pend === 0, $pend ? "$pend waiting (normal while automatic operations are off)" : 'ok'];
            }
            $ok = (int) Database::value('SELECT COUNT(*) FROM routers WHERE integration_tested_at IS NOT NULL');
            $out[] = ['A MikroTik integration test has passed', $ok > 0, 'Required before automatic network operations can be enabled'];
        } catch (\Throwable $e) {
            $out[] = ['Database checks', false, $e->getMessage()];
        }
        return $out;
    }
}
