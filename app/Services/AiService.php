<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

/**
 * Phase 5 — AI Intelligence.
 *
 * Local, deterministic intelligence engine (English + Bangla) with optional
 * LLM provider fallback (OpenAI, Claude, Gemini) configured from AI Settings.
 * Works fully without an API key: natural-language queries, forecasting,
 * churn prediction, anomaly detection and automated management reports all
 * run on live database data.
 */
final class AiService
{
    private static ?array $snapshot = null;

    public const PROVIDERS = ['openai' => 'OpenAI', 'claude' => 'Anthropic Claude', 'gemini' => 'Google Gemini'];

    public const DEFAULT_MODELS = ['openai' => 'gpt-4o-mini', 'claude' => 'claude-3-5-sonnet-latest', 'gemini' => 'gemini-1.5-flash'];

    public static function flush(): void { self::$snapshot = null; }

    // ─────────────────────────── Configuration ───────────────────────────

    public static function config(): array
    {
        return [
            'enabled'     => (string) SettingsService::get('ai.enabled', '0') === '1',
            'provider'    => (string) SettingsService::get('ai.provider', 'openai'),
            'model'       => (string) SettingsService::get('ai.model', ''),
            'api_key'     => (string) SettingsService::get('ai.api_key', ''),
            'temperature' => (float) SettingsService::get('ai.temperature', '0.3'),
            'max_tokens'  => (int) SettingsService::get('ai.max_tokens', '800'),
            'base_url'    => (string) SettingsService::get('ai.base_url', ''),
        ];
    }

    public static function modelFor(array $cfg, ?string $provider = null): string
    {
        $p = $provider ?? ($cfg['provider'] ?? 'openai');
        $m = trim((string) ($cfg['model'] ?? ''));
        return $m !== '' ? $m : (self::DEFAULT_MODELS[$p] ?? 'gpt-4o-mini');
    }

    public static function enabled(): bool
    {
        $c = self::config();
        return $c['enabled'] && $c['provider'] !== 'none';
    }

    public static function hasApiKey(): bool { return self::config()['api_key'] !== ''; }

    // ─────────────────────────── Public entry points ───────────────────────────

    /** Answer a natural-language management question. Returns answer + optional table/data. */
    public static function ask(string $question): array
    {
        $question = trim($question);
        $local = self::answerLocal($question);
        if ($local !== null) {
            return $local;
        }
        $cfg = self::config();
        if ($cfg['enabled'] && $cfg['api_key'] !== '') {
            try {
                $answer = self::providerComplete($cfg, self::systemPrompt(), $question);
                if ($answer !== '') {
                    return self::result('provider', $answer, null, null, null, $cfg['provider']);
                }
            } catch (\Throwable $e) {
                Logger::error('AI provider error: ' . $e->getMessage());
                return self::result('fallback', self::fallbackText($question, true), null, '/ai', ['provider_error' => $e->getMessage()], 'local');
            }
        }
        return self::result('fallback', self::fallbackText($question, false), null, '/ai', null, 'local');
    }

    /** Test the currently stored provider credentials with a minimal prompt. */
    public static function testConnection(): array
    {
        $cfg = self::config();
        if ($cfg['api_key'] === '') {
            return ['ok' => false, 'message' => __('ai.test_no_key')];
        }
        try {
            $reply = self::providerComplete($cfg, 'You are a connectivity test responder. Reply with the single word OK.', 'Ping. Reply with OK.');
            return ['ok' => true, 'message' => __('ai.test_ok', ['provider' => self::PROVIDERS[$cfg['provider']] ?? $cfg['provider'], 'reply' => mb_substr(trim($reply), 0, 80)])];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => __('ai.test_failed', ['error' => $e->getMessage()])];
        }
    }

    // ─────────────────────────── Business snapshot ───────────────────────────

    public static function businessSnapshot(bool $fresh = false): array
    {
        if (self::$snapshot !== null && !$fresh) {
            return self::$snapshot;
        }
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $lastMonthStart = date('Y-m-01', strtotime('first day of last month'));
        $last30 = date('Y-m-d', strtotime('-29 days'));
        $now = date('Y-m-d H:i:s');
        $dayAgo = date('Y-m-d H:i:s', strtotime('-24 hours'));

        // Customers
        $cust = ['total' => 0, 'active' => 0, 'suspended' => 0, 'disconnected' => 0, 'pending_install' => 0, 'prospect' => 0, 'new_this_month' => 0];
        foreach (Database::all('SELECT status, COUNT(*) n FROM customers WHERE deleted_at IS NULL GROUP BY status') as $r) {
            $cust[$r['status']] = (int) $r['n'];
            $cust['total'] += (int) $r['n'];
        }
        $cust['new_this_month'] = (int) Database::value('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL AND registered_at >= ?', [$monthStart]);

        // Revenue / collections
        $payToday = Database::one("SELECT COUNT(*) c, COALESCE(SUM(amount),0) s FROM payments WHERE status = 'completed' AND DATE(received_at) = ?", [$today]);
        $payMonth = Database::one("SELECT COUNT(*) c, COALESCE(SUM(amount),0) s FROM payments WHERE status = 'completed' AND received_at >= ?", [$monthStart . ' 00:00:00']);
        $payLastMonth = Database::one("SELECT COUNT(*) c, COALESCE(SUM(amount),0) s FROM payments WHERE status = 'completed' AND received_at >= ? AND received_at < ?", [$lastMonthStart . ' 00:00:00', $monthStart . ' 00:00:00']);
        $pay30 = (float) Database::value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'completed' AND received_at >= ?", [$last30 . ' 00:00:00']);
        $invoicedMonth = (float) Database::value("SELECT COALESCE(SUM(total),0) FROM invoices WHERE issue_date >= ? AND status <> 'void'", [$monthStart]);
        $monthCollected = (float) $payMonth['s'];

        // Receivables
        $out = Database::one("SELECT COUNT(*) c, COALESCE(SUM(total - amount_paid - amount_credited),0) s FROM invoices WHERE status IN ('issued','partially_paid','overdue')");
        $overdue = Database::one("SELECT COUNT(*) c, COALESCE(SUM(total - amount_paid - amount_credited),0) s FROM invoices WHERE status IN ('issued','partially_paid','overdue') AND due_date < ?", [$today]);

        // Tickets
        $tickets = ['open' => 0, 'urgent' => 0, 'by_status' => []];
        foreach (Database::all('SELECT status, COUNT(*) n FROM tickets GROUP BY status') as $r) {
            $tickets['by_status'][$r['status']] = (int) $r['n'];
        }
        $tickets['open'] = ($tickets['by_status']['open'] ?? 0) + ($tickets['by_status']['in_progress'] ?? 0) + ($tickets['by_status']['waiting_customer'] ?? 0);
        $tickets['urgent'] = (int) Database::value("SELECT COUNT(*) FROM tickets WHERE priority = 'urgent' AND status NOT IN ('resolved','closed')");

        // Routers
        $routers = ['online' => 0, 'offline' => 0, 'degraded' => 0, 'unknown' => 0, 'total' => 0];
        foreach (Database::all('SELECT status, COUNT(*) n FROM routers WHERE is_active = 1 GROUP BY status') as $r) {
            $routers[$r['status']] = (int) $r['n'];
            $routers['total'] += (int) $r['n'];
        }

        // Inventory / network jobs
        $lowStock = (int) Database::value('SELECT COUNT(*) FROM inventory_items WHERE is_active = 1 AND quantity_on_hand <= reorder_level');
        $failedJobs = (int) Database::value("SELECT COUNT(*) FROM network_jobs WHERE status IN ('failed','dead') AND finished_at >= ?", [$dayAgo]);
        $queuedJobs = (int) Database::value("SELECT COUNT(*) FROM network_jobs WHERE status IN ('queued','leased')");

        // Top packages
        $topPackages = Database::all(
            "SELECT p.name, COUNT(c.id) subs
             FROM connections c
             JOIN packages p ON p.id = c.package_id
             JOIN customers cu ON cu.id = c.customer_id
             WHERE cu.deleted_at IS NULL AND c.status = 'active'
             GROUP BY p.id, p.name
             ORDER BY subs DESC
             LIMIT 5"
        );

        return self::$snapshot = [
            'generated_at'   => $now,
            'customers'      => $cust,
            'revenue'        => [
                'today'             => (float) $payToday['s'],
                'today_count'       => (int) $payToday['c'],
                'month'             => $monthCollected,
                'month_count'       => (int) $payMonth['c'],
                'last_month'        => (float) $payLastMonth['s'],
                'last_month_count'  => (int) $payLastMonth['c'],
                'last_30_days'      => $pay30,
                'invoiced_month'    => $invoicedMonth,
                'collection_rate'   => $invoicedMonth > 0 ? round(min(100, ($monthCollected / $invoicedMonth) * 100), 1) : 0.0,
            ],
            'receivables'    => [
                'outstanding'       => (float) $out['s'],
                'outstanding_count' => (int) $out['c'],
                'overdue'           => (float) $overdue['s'],
                'overdue_count'     => (int) $overdue['c'],
            ],
            'tickets'        => $tickets,
            'routers'        => $routers,
            'inventory'      => ['low_stock' => $lowStock],
            'network'        => ['failed_24h' => $failedJobs, 'queued' => $queuedJobs],
            'top_packages'   => $topPackages,
        ];
    }

    // ─────────────────────────── Natural language engine ───────────────────────────

    private static function isBangla(string $q): bool
    {
        return (bool) preg_match('/[\x{0980}-\x{09FF}]/u', $q);
    }

    private static function result(string $intent, string $answer, ?array $table = null, ?string $link = null, mixed $data = null, string $source = 'local'): array
    {
        return ['intent' => $intent, 'answer' => $answer, 'table' => $table, 'link' => $link, 'data' => $data, 'source' => $source];
    }

    private static function table(array $headers, array $rows): array
    {
        return ['headers' => $headers, 'rows' => $rows];
    }

    /** @return array{0:string,1:string,2:array|null,3:string|null,4:mixed} */
    private static function answerLocal(string $q): ?array
    {
        $ql = mb_strtolower(trim($q));
        if ($ql === '') {
            return null;
        }
        $bn = self::isBangla($q);
        $has = static function (array $needles) use ($ql): bool {
            foreach ($needles as $n) {
                if (mb_strpos($ql, $n) !== false) {
                    return true;
                }
            }
            return false;
        };

        // 1. Revenue forecast
        if ($has(['forecast', 'predict', 'prediction', 'projection', 'next month revenue', 'future revenue', 'পূর্বাভাস', 'প্রেডিকশন', 'ভবিষ্যৎ আয়', 'ভবিষ্যৎ আয়', 'আগামী মাস', 'পরের মাস'])) {
            return self::intentForecast($bn);
        }
        // 2. Churn prediction
        if ($has(['churn', 'at risk', 'at-risk', 'risk customer', 'will leave', 'likely to leave', 'retention risk', 'চার্ন', 'ঝরে পড়া', 'ঝরে পড়া', 'ঝুঁকি', 'ঝুকি', 'হারাতে', 'ছেড়ে যাওয়ার', 'ছেড়ে যাওয়া'])) {
            return self::intentChurn($bn);
        }
        // 3. Network anomalies
        if ($has(['anomal', 'unusual', 'abnormal', 'network issue', 'network problem', 'router problem', 'অসঙ্গতি', 'অস্বাভাবিক', 'ত্রুটি', 'বিশৃঙ্খলা'])) {
            return self::intentAnomalies($bn);
        }
        // 4. Executive summary / overview
        if ($has(['summary', 'overview', 'how is business', 'how\'s business', 'business health', 'executive report', 'management report', 'সারসংক্ষেপ', 'সারাংশ', 'সারমর্ম', 'সংক্ষিপ্ত', 'কেমন চলছে', 'সার্বিক অবস্থা'])) {
            return self::intentSummary($bn);
        }
        // 5. Packages
        if ($has(['package', 'packages', 'প্যাকেজ'])) {
            return self::intentTopPackages($bn);
        }
        // 6. Inventory / low stock
        if ($has(['low stock', 'low-stock', 'stock', 'inventory', 'স্টক', 'মজুদ', 'ইনভেন্টরি', 'ইনভেন্টর'])) {
            return self::intentLowStock($bn);
        }
        // 7. Routers / network status
        if ($has(['router', 'routers', 'network status', 'network health', 'রাউটার', 'নেটওয়ার্ক', 'নেটওয়ার্ক'])) {
            return self::intentRouters($bn, $ql);
        }
        // 8. Tickets
        if ($has(['ticket', 'tickets', 'support', 'complain', 'টিকিট', 'টিকেট', 'অভিযোগ', 'সাপোর্ট'])) {
            return self::intentTickets($bn);
        }
        // 9. Customers
        if ($has(['customer', 'customers', 'subscriber', 'subscribers', 'client', 'clients', 'গ্রাহক', 'কাস্টমার', 'সাবস্ক্রাইবার'])) {
            return self::intentCustomers($bn, $ql);
        }
        // 10. Receivables (check before revenue since 'due' words are specific)
        if ($has(['outstanding', 'overdue', 'receivable', 'receivables', 'unpaid', 'dues', 'due amount', 'due customer', 'who owes', 'বকেয়া', 'বকেয়া', 'বাকি', 'বাকী', 'ধার', 'বিল বাকি'])) {
            return self::intentOutstanding($bn, $ql);
        }
        // 11. Revenue / collections
        if ($has(['revenue', 'income', 'collection', 'collected', 'collections', 'earning', 'earnings', 'sales', 'আয়', 'আয়', 'আদায়', 'আদায়', 'কালেকশন', 'রেভিনিউ', 'ইনকাম', 'টাকা', 'কত টাকা'])) {
            return self::intentRevenue($bn, $ql);
        }

        return null;
    }

    private static function money(float $v): string { return money_plain($v); }

    private static function intentForecast(bool $bn): array
    {
        $fc = self::forecastRevenue(3, 12);
        $next = $fc['forecast_values'][0] ?? 0.0;
        $third = $fc['forecast_values'][count($fc['forecast_values']) - 1] ?? 0.0;
        $trendEn = ['up' => 'upward', 'down' => 'downward', 'stable' => 'stable'][$fc['trend']] ?? 'stable';
        $trendBn = ['up' => 'ঊর্ধ্বমুখী', 'down' => 'নিম্নমুখী', 'stable' => 'স্থিতিশীল'][$fc['trend']] ?? 'স্থিতিশীল';
        $answer = $bn
            ? "গত ১২ মাসের আদায়ের ভিত্তিতে পরবর্তী মাসের পূর্বাভাস প্রায় " . self::money($next) . " এবং ৩ মাস পর প্রায় " . self::money($third) . "। প্রবণতা: {$trendBn}।"
            : "Based on the last 12 months of collections, projected revenue is about " . self::money($next) . " next month and " . self::money($third) . " in three months. Trend: {$trendEn}.";
        $rows = [];
        foreach ($fc['forecast_labels'] as $i => $label) {
            $rows[] = [$label, number_format((float) $fc['forecast_values'][$i], 2, '.', ',')];
        }
        return self::result('forecast', $answer, self::table([$bn ? 'মাস' : 'Month', $bn ? 'পূর্বাভাস (BDT)' : 'Projected (BDT)'], $rows), '/ai/forecast', $fc);
    }

    private static function intentChurn(bool $bn): array
    {
        $all = self::churnPrediction(300);
        $high = array_filter($all, fn($r) => $r['risk'] === 'high');
        $med = array_filter($all, fn($r) => $r['risk'] === 'medium');
        if (!$all) {
            $answer = $bn ? 'বর্তমানে উল্লেখযোগ্য চার্ন ঝুঁকি পাওয়া যায়নি।' : 'No significant churn risks detected right now.';
            return self::result('churn', $answer, null, '/ai/churn');
        }
        $top = array_slice($all, 0, 5);
        $rows = array_map(fn($r) => [
            $r['full_name'], $r['phone'], (string) $r['score'], money_plain($r['outstanding']),
            $r['days_overdue'] > 0 ? $r['days_overdue'] . 'd' : '—',
            $r['last_payment'] ? fmt_date($r['last_payment']) : '—',
        ], $top);
        $answer = $bn
            ? count($high) . " জন গ্রাহক উচ্চ চার্ন ঝুঁকিতে এবং " . count($med) . " জন মাঝারি ঝুঁকিতে আছেন। শীর্ষ ঝুঁকিতে: " . $top[0]['full_name'] . " (স্কোর " . $top[0]['score'] . ", বকেয়া " . self::money((float) $top[0]['outstanding']) . ")।"
            : count($high) . " customer(s) are at high churn risk and " . count($med) . " at medium risk. Highest risk: " . $top[0]['full_name'] . " (score " . $top[0]['score'] . ", outstanding " . self::money((float) $top[0]['outstanding']) . ").";
        return self::result('churn', $answer, self::table(
            [$bn ? 'গ্রাহক' : 'Customer', $bn ? 'মোবাইল' : 'Phone', $bn ? 'ঝুঁকি স্কোর' : 'Risk score', $bn ? 'বকেয়া' : 'Outstanding', $bn ? 'দিন মেয়াদোত্তীর্ণ' : 'Days overdue', $bn ? 'শেষ পেমেন্ট' : 'Last payment'],
            $rows
        ), '/ai/churn', ['high' => count($high), 'medium' => count($med)]);
    }

    private static function intentAnomalies(bool $bn): array
    {
        $list = self::networkAnomalies();
        if (!$list) {
            $answer = $bn ? 'বর্তমানে নেটওয়ার্কে কোনো অসঙ্গতি শনাক্ত হয়নি।' : 'No network anomalies detected right now.';
            return self::result('anomaly', $answer, null, '/ai/anomalies');
        }
        $high = count(array_filter($list, fn($a) => $a['severity'] === 'high'));
        $rows = array_map(fn($a) => [strtoupper($a['severity']), $a['router'] ?? '—', $a['message']], array_slice($list, 0, 8));
        $answer = $bn
            ? "মোট " . count($list) . " টি নেটওয়ার্ক অসঙ্গতি পাওয়া গেছে (উচ্চ তীব্রতা: {$high}টি)। শীর্ষ সমস্যা: " . $list[0]['message']
            : count($list) . " network anomaly(ies) detected ({$high} high severity). Top issue: " . $list[0]['message'];
        return self::result('anomaly', $answer, self::table([$bn ? 'তীব্রতা' : 'Severity', $bn ? 'রাউটার' : 'Router', $bn ? 'বিবরণ' : 'Detail'], $rows), '/ai/anomalies', ['high' => $high, 'total' => count($list)]);
    }

    private static function intentSummary(bool $bn): array
    {
        $s = self::businessSnapshot();
        $c = $s['customers']; $r = $s['revenue']; $rc = $s['receivables']; $t = $s['tickets']; $n = $s['routers'];
        if ($bn) {
            $lines = [
                "গ্রাহক: মোট {$c['total']} জন, সক্রিয় {$c['active']} জন, স্থগিত {$c['suspended']} জন, এই মাসে নতুন {$c['new_this_month']} জন।",
                "আদায়: এই মাসে " . self::money($r['month']) . ", আজ " . self::money($r['today']) . ", গত মাসে " . self::money($r['last_month']) . "।",
                "বকেয়া: " . self::money($rc['outstanding']) . " ({$rc['outstanding_count']}টি ইনভয়েস), এর মধ্যে মেয়াদোত্তীর্ণ " . self::money($rc['overdue']) . " ({$rc['overdue_count']}টি)।",
                "সাপোর্ট: খোলা টিকিট {$t['open']}টি (জরুরি {$t['urgent']}টি)।",
                "নেটওয়ার্ক: রাউটার অনলাইন {$n['online']}, অফলাইন {$n['offline']}, ডিগ্রেডেড {$n['degraded']}; অপেক্ষমাণ জব {$s['network']['queued']}টি।",
            ];
        } else {
            $lines = [
                "Customers: {$c['total']} total, {$c['active']} active, {$c['suspended']} suspended, {$c['new_this_month']} new this month.",
                "Collections: " . self::money($r['month']) . " this month, " . self::money($r['today']) . " today, " . self::money($r['last_month']) . " last month.",
                "Receivables: " . self::money($rc['outstanding']) . " outstanding across {$rc['outstanding_count']} invoice(s); " . self::money($rc['overdue']) . " overdue across {$rc['overdue_count']} invoice(s).",
                "Support: {$t['open']} open ticket(s) ({$t['urgent']} urgent).",
                "Network: {$n['online']} router(s) online, {$n['offline']} offline, {$n['degraded']} degraded; {$s['network']['queued']} queued network job(s).",
            ];
        }
        return self::result('summary', implode("\n", $lines), null, '/ai/reports', $s);
    }

    private static function intentTopPackages(bool $bn): array
    {
        $s = self::businessSnapshot();
        $pkgs = $s['top_packages'];
        if (!$pkgs) {
            return self::result('top_packages', $bn ? 'কোনো সক্রিয় প্যাকেজ গ্রাহক পাওয়া যায়নি।' : 'No active package subscriptions found.', null, '/packages');
        }
        $rows = array_map(fn($p) => [$p['name'], (string) (int) $p['subs']], $pkgs);
        $top = $pkgs[0];
        $subs = (int) $top['subs'];
        $answer = $bn
            ? "সর্বাধিক জনপ্রিয় প্যাকেজ: {$top['name']} ({$subs} জন সক্রিয় গ্রাহক)।"
            : "Most popular package: {$top['name']} with {$subs} active subscriber(s).";
        return self::result('top_packages', $answer, self::table([$bn ? 'প্যাকেজ' : 'Package', $bn ? 'সক্রিয় গ্রাহক' : 'Active subscribers'], $rows), '/reports/packages', $pkgs);
    }

    private static function intentLowStock(bool $bn): array
    {
        $items = Database::all('SELECT sku, name, quantity_on_hand, reorder_level, unit FROM inventory_items WHERE is_active = 1 AND quantity_on_hand <= reorder_level ORDER BY (quantity_on_hand - reorder_level) ASC, name ASC LIMIT 10');
        $count = (int) Database::value('SELECT COUNT(*) FROM inventory_items WHERE is_active = 1 AND quantity_on_hand <= reorder_level');
        if ($count === 0) {
            return self::result('low_stock', $bn ? 'কোনো আইটেমের স্টক কম নয়।' : 'No low-stock items right now.', null, '/inventory/low-stock');
        }
        $rows = array_map(fn($i) => [$i['sku'], $i['name'], rtrim(rtrim((string) $i['quantity_on_hand'], '0'), '.') . ' ' . $i['unit'], rtrim(rtrim((string) $i['reorder_level'], '0'), '.')], $items);
        $answer = $bn
            ? "{$count} টি আইটেমের স্টক রিঅর্ডার লেভেলে বা নিচে রয়েছে।"
            : "{$count} inventory item(s) are at or below their reorder level.";
        return self::result('low_stock', $answer, self::table([$bn ? 'এসকেইউ' : 'SKU', $bn ? 'আইটেম' : 'Item', $bn ? 'বর্তমান স্টক' : 'In stock', $bn ? 'রিঅর্ডার লেভেল' : 'Reorder level'], $rows), '/inventory/low-stock', ['count' => $count]);
    }

    private static function intentRouters(bool $bn, string $ql): array
    {
        $s = self::businessSnapshot();
        $r = $s['routers'];
        $list = Database::all("SELECT id, name, lan_host, location, status, last_seen_at FROM routers WHERE is_active = 1 ORDER BY FIELD(status, 'offline', 'degraded', 'unknown', 'online'), name LIMIT 20");
        $rows = array_map(fn($x) => [$x['name'], $x['status'], $x['lan_host'], $x['last_seen_at'] ? fmt_datetime($x['last_seen_at']) : '—'], $list);
        $wantsOffline = str_contains($ql, 'offline') || str_contains($ql, 'down') || str_contains($ql, 'অফলাইন') || str_contains($ql, 'বন্ধ');
        $answer = $bn
            ? "রাউটার: {$r['total']} টির মধ্যে অনলাইন {$r['online']}, অফলাইন {$r['offline']}, ডিগ্রেডেড {$r['degraded']}, অজানা {$r['unknown']}।"
            : "Routers: {$r['online']} online, {$r['offline']} offline, {$r['degraded']} degraded, {$r['unknown']} unknown out of {$r['total']}.";
        if ($wantsOffline) {
            $offline = array_values(array_filter($list, fn($x) => in_array($x['status'], ['offline', 'degraded'], true)));
            $answer .= $bn
                ? ($offline ? ' সমস্যাযুক্ত: ' . implode(', ', array_column($offline, 'name')) . '।' : ' কোনো রাউটার অফলাইন বা ডিগ্রেডেড নেই।')
                : ($offline ? ' Affected: ' . implode(', ', array_column($offline, 'name')) . '.' : ' No routers are offline or degraded.');
        }
        return self::result('routers', $answer, self::table([$bn ? 'রাউটার' : 'Router', $bn ? 'অবস্থা' : 'Status', 'Host', $bn ? 'সর্বশেষ দেখা' : 'Last seen'], $rows), '/routers', $r);
    }

    private static function intentTickets(bool $bn): array
    {
        $s = self::businessSnapshot();
        $t = $s['tickets'];
        $list = Database::all(
            "SELECT t.ticket_no, t.subject, t.priority, t.status, c.full_name AS customer_name
             FROM tickets t JOIN customers c ON c.id = t.customer_id
             WHERE t.status IN ('open','in_progress','waiting_customer')
             ORDER BY FIELD(t.priority, 'urgent', 'high', 'normal', 'low'), t.id DESC
             LIMIT 10"
        );
        $answer = $bn
            ? "এই মুহূর্তে {$t['open']} টি টিকিট খোলা আছে, এর মধ্যে {$t['urgent']} টি জরুরি।"
            : "{$t['open']} support ticket(s) are open right now, including {$t['urgent']} urgent.";
        $rows = array_map(fn($x) => [$x['ticket_no'], $x['subject'], $x['customer_name'], $x['priority'], $x['status']], $list);
        return self::result('tickets', $answer, self::table([$bn ? 'টিকিট নম্বর' : 'Ticket', $bn ? 'বিষয়' : 'Subject', $bn ? 'গ্রাহক' : 'Customer', $bn ? 'প্রায়োরিটি' : 'Priority', $bn ? 'অবস্থা' : 'Status'], $rows), '/tickets', $t);
    }

    private static function intentCustomers(bool $bn, string $ql): array
    {
        $c = self::businessSnapshot()['customers'];
        $rows = array_map(fn($k, $v) => [$k, (string) $v], array_keys($c), array_values($c));
        $table = self::table([$bn ? 'বিবরণ' : 'Metric', $bn ? 'সংখ্যা' : 'Count'], $rows);
        if (str_contains($ql, 'active') || str_contains($ql, 'সক্রিয়') || str_contains($ql, 'সক্রিয়') || str_contains($ql, 'চালু')) {
            $answer = $bn ? "সক্রিয় গ্রাহক: {$c['active']} জন (মোট {$c['total']} জনের মধ্যে)।" : "{$c['active']} active customer(s) out of {$c['total']} total.";
        } elseif (str_contains($ql, 'suspend') || str_contains($ql, 'স্থগিত') || str_contains($ql, 'সাসপেন্ড')) {
            $answer = $bn ? "স্থগিত গ্রাহক: {$c['suspended']} জন।" : "{$c['suspended']} customer(s) are currently suspended.";
        } elseif (str_contains($ql, 'new') || str_contains($ql, 'নতুন')) {
            $answer = $bn ? "এই মাসে নতুন গ্রাহক যুক্ত হয়েছে {$c['new_this_month']} জন।" : "{$c['new_this_month']} new customer(s) registered this month.";
        } else {
            $answer = $bn
                ? "মোট গ্রাহক {$c['total']} জন: সক্রিয় {$c['active']}, স্থগিত {$c['suspended']}, সংযোগ বিচ্ছিন্ন {$c['disconnected']}, ইনস্টল অপেক্ষমাণ {$c['pending_install']}, প্রসপেক্ট {$c['prospect']}। এই মাসে নতুন {$c['new_this_month']} জন।"
                : "Total customers: {$c['total']} — {$c['active']} active, {$c['suspended']} suspended, {$c['disconnected']} disconnected, {$c['pending_install']} pending install, {$c['prospect']} prospect. {$c['new_this_month']} new this month.";
        }
        return self::result('customers', $answer, $table, '/customers', $c);
    }

    private static function intentOutstanding(bool $bn, string $ql): array
    {
        $rc = self::businessSnapshot()['receivables'];
        $top = Database::all(
            "SELECT c.full_name, c.phone, SUM(i.total - i.amount_paid - i.amount_credited) AS outstanding
             FROM invoices i JOIN customers c ON c.id = i.customer_id
             WHERE c.deleted_at IS NULL AND i.status IN ('issued','partially_paid','overdue')
             GROUP BY c.id, c.full_name, c.phone
             HAVING outstanding > 0
             ORDER BY outstanding DESC
             LIMIT 5"
        );
        $rows = array_map(fn($r) => [$r['full_name'], $r['phone'], number_format((float) $r['outstanding'], 2, '.', ',')], $top);
        $answer = $bn
            ? "মোট বকেয়া " . self::money($rc['outstanding']) . " ({$rc['outstanding_count']}টি ইনভয়েস)। এর মধ্যে মেয়াদোত্তীর্ণ " . self::money($rc['overdue']) . " ({$rc['overdue_count']}টি)।"
            : "Total outstanding is " . self::money($rc['outstanding']) . " across {$rc['outstanding_count']} invoice(s); " . self::money($rc['overdue']) . " is overdue across {$rc['overdue_count']} invoice(s).";
        $table = $rows ? self::table([$bn ? 'গ্রাহক' : 'Customer', $bn ? 'মোবাইল' : 'Phone', $bn ? 'বকেয়া (BDT)' : 'Outstanding (BDT)'], $rows) : null;
        return self::result('outstanding', $answer, $table, '/reports/outstanding', $rc);
    }

    private static function intentRevenue(bool $bn, string $ql): array
    {
        $r = self::businessSnapshot()['revenue'];
        $today = str_contains($ql, 'today') || str_contains($ql, 'আজ');
        $lastMonth = str_contains($ql, 'last month') || str_contains($ql, 'গত মাস') || str_contains($ql, 'আগের মাস');
        $thisMonth = str_contains($ql, 'this month') || str_contains($ql, 'এই মাস') || str_contains($ql, 'চলতি মাস') || str_contains($ql, 'মাসে');
        $d30 = str_contains($ql, '30 day') || str_contains($ql, '৩০ দিন') || str_contains($ql, 'thirty day');

        if ($today) {
            $answer = $bn
                ? "আজকের আদায় " . self::money($r['today']) . " ({$r['today_count']}টি পেমেন্ট)।"
                : "Collected today: " . self::money($r['today']) . " across {$r['today_count']} payment(s).";
        } elseif ($lastMonth) {
            $answer = $bn
                ? "গত মাসের আদায় " . self::money($r['last_month']) . " ({$r['last_month_count']}টি পেমেন্ট)।"
                : "Last month's collections: " . self::money($r['last_month']) . " across {$r['last_month_count']} payment(s).";
        } elseif ($d30) {
            $answer = $bn
                ? "গত ৩০ দিনের আদায় " . self::money($r['last_30_days']) . "।"
                : "Collections over the last 30 days: " . self::money($r['last_30_days']) . ".";
        } elseif ($thisMonth) {
            $answer = $bn
                ? "এই মাসের আদায় " . self::money($r['month']) . " ({$r['month_count']}টি পেমেন্ট)। সংগ্রহের হার {$r['collection_rate']}%।"
                : "This month's collections: " . self::money($r['month']) . " across {$r['month_count']} payment(s). Collection rate: {$r['collection_rate']}%.";
        } else {
            $answer = $bn
                ? "আদায় সারসংক্ষেপ — আজ: " . self::money($r['today']) . ", এই মাস: " . self::money($r['month']) . ", গত মাস: " . self::money($r['last_month']) . ", গত ৩০ দিন: " . self::money($r['last_30_days']) . "। সংগ্রহের হার {$r['collection_rate']}%।"
                : "Collections summary — today: " . self::money($r['today']) . ", this month: " . self::money($r['month']) . ", last month: " . self::money($r['last_month']) . ", last 30 days: " . self::money($r['last_30_days']) . ". Collection rate: {$r['collection_rate']}%.";
        }
        $rows = [
            [$bn ? 'আজ' : 'Today', number_format($r['today'], 2, '.', ',')],
            [$bn ? 'এই মাস' : 'This month', number_format($r['month'], 2, '.', ',')],
            [$bn ? 'গত মাস' : 'Last month', number_format($r['last_month'], 2, '.', ',')],
            [$bn ? 'গত ৩০ দিন' : 'Last 30 days', number_format($r['last_30_days'], 2, '.', ',')],
        ];
        return self::result('revenue', $answer, self::table([$bn ? 'সময়কাল' : 'Period', $bn ? 'আদায় (BDT)' : 'Collected (BDT)'], $rows), '/reports/revenue', $r);
    }

    private static function fallbackText(string $question, bool $providerError): string
    {
        $bn = self::isBangla($question);
        if ($bn) {
            $base = $providerError
                ? 'AI প্রদানকারীর সাথে যোগাযোগ করা যায়নি। তবে আপনি বিল্ট-ইন প্রশ্নগুলো করতে পারেন:'
                : 'আমি এই প্রশ্নটি বুঝতে পারিনি। AI প্রদানকারী সক্রিয় থাকলে যেকোনো প্রশ্নের উত্তর দিতে পারব; অথবা চেষ্টা করুন:';
            return $base . "\n• আজকের আদায় কত?\n• মোট বকেয়া কত?\n• মোট গ্রাহক কতজন?\n• এই মাসের পূর্বাভাস দিন\n• কোন গ্রাহক চার্ন ঝুঁকিতে?\n• নেটওয়ার্ক অসঙ্গতি দেখান\n• ব্যবসার সারসংক্ষেপ দিন";
        }
        $base = $providerError
            ? 'Could not reach the AI provider. You can still ask built-in questions:'
            : 'I could not match that question locally. Enable an AI provider in AI Settings for open-ended questions, or try one of these:';
        return $base . "\n• Revenue today\n• Total outstanding dues\n• How many active customers?\n• Forecast next 3 months revenue\n• Which customers are at churn risk?\n• Show network anomalies\n• Give me a business summary";
    }

    // ─────────────────────────── Prompt + provider transport ───────────────────────────

    private static function systemPrompt(): string
    {
        $snapshot = json_encode(self::businessSnapshot(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return "You are the AI Management Assistant for a Bangladeshi ISP billing platform (BOL ISP Manager). "
            . "Answer concisely using ONLY the live business snapshot below. Amounts are in BDT (Taka). "
            . "If the user writes in Bengali, reply in Bengali; otherwise reply in the user's language. "
            . "Do not invent numbers that are not in the snapshot. Keep answers under 180 words.\n\n"
            . "BUSINESS SNAPSHOT:\n" . $snapshot;
    }

    private static function providerComplete(array $cfg, string $system, string $prompt): string
    {
        $provider = $cfg['provider'] ?? 'openai';
        $key = (string) ($cfg['api_key'] ?? '');
        $model = self::modelFor($cfg, $provider);
        $temp = max(0.0, min(1.0, (float) ($cfg['temperature'] ?? 0.3)));
        $maxTokens = max(128, min(4096, (int) ($cfg['max_tokens'] ?? 800)));
        $base = rtrim(trim((string) ($cfg['base_url'] ?? '')), '/');

        switch ($provider) {
            case 'openai':
                $endpoint = ($base !== '' ? $base : 'https://api.openai.com/v1') . '/chat/completions';
                $data = self::httpPostJson($endpoint, [
                    'model' => $model,
                    'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]],
                    'temperature' => $temp,
                    'max_tokens' => $maxTokens,
                ], ['Authorization: Bearer ' . $key]);
                $text = $data['choices'][0]['message']['content'] ?? '';
                break;

            case 'claude':
                $endpoint = ($base !== '' ? $base : 'https://api.anthropic.com/v1') . '/messages';
                $data = self::httpPostJson($endpoint, [
                    'model' => $model,
                    'max_tokens' => $maxTokens,
                    'temperature' => $temp,
                    'system' => $system,
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                ], ['x-api-key: ' . $key, 'anthropic-version: 2023-06-01']);
                $parts = $data['content'] ?? [];
                $text = '';
                foreach ($parts as $part) {
                    if (($part['type'] ?? '') === 'text') {
                        $text .= (string) ($part['text'] ?? '');
                    }
                }
                break;

            case 'gemini':
                $endpoint = ($base !== '' ? $base : 'https://generativelanguage.googleapis.com/v1beta')
                    . '/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($key);
                $data = self::httpPostJson($endpoint, [
                    'system_instruction' => ['parts' => [['text' => $system]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['temperature' => $temp, 'maxOutputTokens' => $maxTokens],
                ], []);
                $text = '';
                foreach (($data['candidates'][0]['content']['parts'] ?? []) as $part) {
                    $text .= (string) ($part['text'] ?? '');
                }
                break;

            default:
                throw new \RuntimeException('Unsupported AI provider: ' . $provider);
        }

        $text = trim((string) $text);
        if ($text === '') {
            throw new \RuntimeException('The AI provider returned an empty response.');
        }
        return $text;
    }

    private static function httpPostJson(string $url, array $payload, array $headers, int $timeout = 25): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Could not encode provider request.');
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $json,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers),
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
            ]);
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body === false) {
                throw new \RuntimeException('HTTP request failed: ' . $err);
            }
            $data = json_decode((string) $body, true);
            if (!is_array($data)) {
                throw new \RuntimeException('Invalid response from provider (HTTP ' . $code . ').');
            }
            if ($code < 200 || $code >= 300) {
                $msg = $data['error']['message'] ?? ($data['error'] ?? ('HTTP ' . $code));
                if (is_array($msg)) {
                    $msg = json_encode($msg, JSON_UNESCAPED_UNICODE);
                }
                throw new \RuntimeException('Provider error (HTTP ' . $code . '): ' . mb_substr((string) $msg, 0, 240));
            }
            return $data;
        }

        // Fallback when cURL is unavailable on the host.
        $ctx = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => implode("\r\n", array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers)),
                'content'       => $json,
                'timeout'       => $timeout,
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            throw new \RuntimeException('HTTP request failed (file_get_contents).');
        }
        $data = json_decode((string) $body, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Invalid response from provider.');
        }
        if (isset($data['error'])) {
            $msg = is_array($data['error']) ? ($data['error']['message'] ?? json_encode($data['error'])) : (string) $data['error'];
            throw new \RuntimeException('Provider error: ' . mb_substr((string) $msg, 0, 240));
        }
        return $data;
    }

    // ─────────────────────────── Revenue forecasting ───────────────────────────

    /**
     * Least-squares linear trend over the last N months of completed payments.
     * Projects the next $forecastMonths months and reports trend + confidence.
     */
    public static function forecastRevenue(int $forecastMonths = 3, int $historyMonths = 12): array
    {
        $historyMonths = max(3, min(24, $historyMonths));
        $forecastMonths = max(1, min(12, $forecastMonths));
        $start = date('Y-m-01', strtotime('-' . ($historyMonths - 1) . ' month'));

        $raw = Database::all(
            "SELECT DATE_FORMAT(received_at, '%Y-%m') ym, COALESCE(SUM(amount),0) total
             FROM payments
             WHERE status = 'completed' AND received_at >= ?
             GROUP BY ym ORDER BY ym",
            [$start . ' 00:00:00']
        );
        $map = [];
        foreach ($raw as $r) {
            $map[$r['ym']] = (float) $r['total'];
        }

        $historyKeys = [];
        $historyLabels = [];
        $values = [];
        for ($i = $historyMonths - 1; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("first day of -$i month"));
            $historyKeys[] = $ym;
            $historyLabels[] = date('M Y', strtotime($ym . '-01'));
            $values[] = round($map[$ym] ?? 0.0, 2);
        }

        $n = count($values);
        $sx = $sy = $sxx = $sxy = 0.0;
        foreach ($values as $i => $y) {
            $sx += $i; $sy += $y; $sxx += $i * $i; $sxy += $i * $y;
        }
        $den = $n * $sxx - $sx * $sx;
        $slope = $den != 0 ? ($n * $sxy - $sx * $sy) / $den : 0.0;
        $intercept = ($sy - $slope * $sx) / $n;

        // R² confidence
        $mean = $sy / $n;
        $ssTot = $ssRes = 0.0;
        foreach ($values as $i => $y) {
            $pred = $intercept + $slope * $i;
            $ssTot += ($y - $mean) ** 2;
            $ssRes += ($y - $pred) ** 2;
        }
        $r2 = $ssTot > 0 ? max(0.0, 1.0 - ($ssRes / $ssTot)) : 0.0;

        $forecastLabels = [];
        $forecastValues = [];
        for ($k = 1; $k <= $forecastMonths; $k++) {
            $ym = date('Y-m', strtotime("first day of +$k month"));
            $forecastLabels[] = date('M Y', strtotime($ym . '-01'));
            $forecastValues[] = round(max(0.0, $intercept + $slope * ($n - 1 + $k)), 2);
        }

        $lastActual = $values[$n - 1] ?? 0.0;
        $nextForecast = $forecastValues[0] ?? 0.0;
        $trendPercent = $lastActual > 0 ? (($nextForecast - $lastActual) / $lastActual) * 100 : 0.0;
        $trend = $trendPercent > 2 ? 'up' : ($trendPercent < -2 ? 'down' : 'stable');

        return [
            'history_keys'    => $historyKeys,
            'history_labels'  => $historyLabels,
            'history_values'  => $values,
            'forecast_labels' => $forecastLabels,
            'forecast_values' => $forecastValues,
            'last_actual'     => $lastActual,
            'next_forecast'   => $nextForecast,
            'avg_monthly'     => round($mean, 2),
            'trend'           => $trend,
            'trend_percent'   => round($trendPercent, 1),
            'confidence'      => (int) round($r2 * 100),
            'slope'           => round($slope, 2),
        ];
    }

    // ─────────────────────────── Churn prediction ───────────────────────────

    /** Rule-based churn-risk scoring for active/suspended/disconnected customers. */
    public static function churnPrediction(int $limit = 200): array
    {
        $rows = Database::all(
            "SELECT c.id, c.customer_code, c.full_name, c.phone, c.status,
                    COALESCE(inv.outstanding, 0) AS outstanding,
                    inv.oldest_overdue,
                    COALESCE(inv.overdue_count, 0) AS overdue_count,
                    pay.last_payment
             FROM customers c
             LEFT JOIN (
                 SELECT customer_id,
                        SUM(total - amount_paid - amount_credited) AS outstanding,
                        SUM(CASE WHEN due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_count,
                        MIN(CASE WHEN due_date < CURDATE() THEN due_date END) AS oldest_overdue
                 FROM invoices
                 WHERE status IN ('issued','partially_paid','overdue')
                 GROUP BY customer_id
             ) inv ON inv.customer_id = c.id
             LEFT JOIN (
                 SELECT customer_id, MAX(received_at) AS last_payment
                 FROM payments WHERE status = 'completed'
                 GROUP BY customer_id
             ) pay ON pay.customer_id = c.id
             WHERE c.deleted_at IS NULL AND c.status IN ('active','suspended','disconnected')"
        );

        $now = time();
        $todayTs = strtotime(date('Y-m-d'));
        $out = [];
        foreach ($rows as $r) {
            $outstanding = (float) $r['outstanding'];
            $daysOverdue = $r['oldest_overdue'] ? max(0, (int) round(($todayTs - strtotime((string) $r['oldest_overdue'])) / 86400)) : 0;
            $lastPayment = $r['last_payment'] ? (string) $r['last_payment'] : null;
            $daysSincePayment = $lastPayment ? max(0, (int) floor(($now - strtotime($lastPayment)) / 86400)) : null;

            $score = 0;
            $reasons = [];
            if ($r['status'] === 'disconnected') { $score += 50; $reasons[] = 'Disconnected'; }
            elseif ($r['status'] === 'suspended') { $score += 35; $reasons[] = 'Suspended'; }

            if ($daysOverdue >= 30) { $score += 30; $reasons[] = $daysOverdue . ' days overdue'; }
            elseif ($daysOverdue >= 15) { $score += 22; $reasons[] = $daysOverdue . ' days overdue'; }
            elseif ($daysOverdue > 0) { $score += 12; $reasons[] = $daysOverdue . ' days overdue'; }

            if ((int) $r['overdue_count'] >= 2) { $score += 10; $reasons[] = (int) $r['overdue_count'] . ' overdue invoices'; }

            if ($lastPayment === null) {
                $score += ($outstanding > 0 ? 20 : 10);
                $reasons[] = $outstanding > 0 ? 'Never paid, has dues' : 'No payment history';
            } elseif ($daysSincePayment >= 90) { $score += 20; $reasons[] = 'No payment in ' . $daysSincePayment . ' days'; }
            elseif ($daysSincePayment >= 60) { $score += 14; $reasons[] = 'No payment in ' . $daysSincePayment . ' days'; }
            elseif ($daysSincePayment >= 45) { $score += 8; $reasons[] = 'No payment in ' . $daysSincePayment . ' days'; }

            $score = min(100, $score);
            if ($score < 20) {
                continue;
            }
            $risk = $score >= 60 ? 'high' : ($score >= 35 ? 'medium' : 'low');
            $out[] = [
                'id'                  => (int) $r['id'],
                'customer_code'       => $r['customer_code'],
                'full_name'           => $r['full_name'],
                'phone'               => $r['phone'],
                'status'              => $r['status'],
                'outstanding'         => round($outstanding, 2),
                'oldest_overdue'      => $r['oldest_overdue'],
                'overdue_count'       => (int) $r['overdue_count'],
                'days_overdue'        => $daysOverdue,
                'last_payment'        => $lastPayment,
                'days_since_payment'  => $daysSincePayment,
                'score'               => $score,
                'risk'                => $risk,
                'reasons'             => $reasons,
            ];
        }

        usort($out, fn($a, $b) => $b['score'] <=> $a['score'] ?: $b['outstanding'] <=> $a['outstanding']);
        return array_slice($out, 0, max(1, $limit));
    }

    // ─────────────────────────── Network anomaly detection ───────────────────────────

    /** Detect router outages, resource pressure, repeated job failures and unsynced connections. */
    public static function networkAnomalies(): array
    {
        $anomalies = [];
        $offlineIds = [];

        // Router status anomalies
        foreach (Database::all("SELECT id, name, status, last_seen_at, location FROM routers WHERE is_active = 1 AND status IN ('offline','degraded') ORDER BY FIELD(status, 'offline', 'degraded'), name") as $r) {
            if ($r['status'] === 'offline') {
                $offlineIds[(int) $r['id']] = true;
            }
            $anomalies[] = [
                'severity'  => $r['status'] === 'offline' ? 'high' : 'medium',
                'type'      => 'router_' . $r['status'],
                'title'     => $r['status'] === 'offline' ? 'Router offline' : 'Router degraded',
                'message'   => $r['status'] === 'offline'
                    ? 'Router ' . $r['name'] . ' is offline' . ($r['last_seen_at'] ? ' (last seen ' . fmt_datetime($r['last_seen_at']) . ')' : '')
                    : 'Router ' . $r['name'] . ' is reporting a degraded state',
                'router'    => $r['name'],
                'router_id' => (int) $r['id'],
                'when'      => $r['last_seen_at'],
                'link'      => '/routers/' . (int) $r['id'],
            ];
        }

        // Latest health metrics per active, online router (last 48h)
        $since = date('Y-m-d H:i:s', strtotime('-48 hours'));
        $logs = Database::all(
            "SELECT h.*, r.name AS router_name
             FROM router_health_logs h
             JOIN routers r ON r.id = h.router_id AND r.is_active = 1
             JOIN (SELECT router_id, MAX(id) mid FROM router_health_logs WHERE recorded_at >= ? GROUP BY router_id) x ON x.mid = h.id
             WHERE h.recorded_at >= ?",
            [$since, $since]
        );
        foreach ($logs as $h) {
            $rid = (int) $h['router_id'];
            if (isset($offlineIds[$rid])) {
                continue;
            }
            $name = $h['router_name'];
            $when = $h['recorded_at'];
            $link = '/routers/' . $rid;

            if ((int) $h['reachable'] === 0) {
                $anomalies[] = ['severity' => 'high', 'type' => 'unreachable', 'title' => 'Router unreachable', 'message' => 'Health probe could not reach ' . $name, 'router' => $name, 'router_id' => $rid, 'when' => $when, 'link' => $link];
            }
            if ($h['cpu_load'] !== null && (int) $h['cpu_load'] >= 85) {
                $anomalies[] = ['severity' => 'high', 'type' => 'high_cpu', 'title' => 'High CPU load', 'message' => $name . ' CPU load is at ' . (int) $h['cpu_load'] . '%', 'router' => $name, 'router_id' => $rid, 'when' => $when, 'link' => $link];
            } elseif ($h['cpu_load'] !== null && (int) $h['cpu_load'] >= 75) {
                $anomalies[] = ['severity' => 'medium', 'type' => 'high_cpu', 'title' => 'Elevated CPU load', 'message' => $name . ' CPU load is at ' . (int) $h['cpu_load'] . '%', 'router' => $name, 'router_id' => $rid, 'when' => $when, 'link' => $link];
            }
            if ($h['temperature_c'] !== null && (int) $h['temperature_c'] >= 70) {
                $anomalies[] = ['severity' => 'high', 'type' => 'high_temperature', 'title' => 'Overheating', 'message' => $name . ' temperature is ' . (int) $h['temperature_c'] . '°C', 'router' => $name, 'router_id' => $rid, 'when' => $when, 'link' => $link];
            } elseif ($h['temperature_c'] !== null && (int) $h['temperature_c'] >= 60) {
                $anomalies[] = ['severity' => 'medium', 'type' => 'high_temperature', 'title' => 'High temperature', 'message' => $name . ' temperature is ' . (int) $h['temperature_c'] . '°C', 'router' => $name, 'router_id' => $rid, 'when' => $when, 'link' => $link];
            }
            if ($h['free_memory_mb'] !== null && (int) $h['free_memory_mb'] < 50) {
                $anomalies[] = ['severity' => 'medium', 'type' => 'low_memory', 'title' => 'Low free memory', 'message' => $name . ' has only ' . (int) $h['free_memory_mb'] . ' MB free memory', 'router' => $name, 'router_id' => $rid, 'when' => $when, 'link' => $link];
            }
        }

        // Repeated failed network jobs per router in last 24h
        $dayAgo = date('Y-m-d H:i:s', strtotime('-24 hours'));
        foreach (Database::all(
            "SELECT j.router_id, r.name AS router_name, COUNT(*) cnt, MAX(j.last_error) last_error, MAX(j.finished_at) last_at
             FROM network_jobs j JOIN routers r ON r.id = j.router_id
             WHERE j.status IN ('failed','dead') AND j.finished_at >= ?
             GROUP BY j.router_id, r.name
             HAVING cnt >= 2 ORDER BY cnt DESC LIMIT 10",
            [$dayAgo]
        ) as $j) {
            $cnt = (int) $j['cnt'];
            $anomalies[] = [
                'severity'  => $cnt >= 5 ? 'high' : 'medium',
                'type'      => 'failed_jobs',
                'title'     => 'Repeated job failures',
                'message'   => $j['router_name'] . ': ' . $cnt . ' failed network job(s) in the last 24 hours' . ($j['last_error'] ? ' — ' . mb_substr((string) $j['last_error'], 0, 120) : ''),
                'router'    => $j['router_name'],
                'router_id' => (int) $j['router_id'],
                'when'      => $j['last_at'],
                'link'      => '/network',
            ];
        }

        // Unsynced connections backlog
        $unsynced = (int) Database::value("SELECT COUNT(*) FROM connections WHERE provision_state IN ('pending','failed') AND status <> 'pending'");
        if ($unsynced >= 3) {
            $anomalies[] = [
                'severity'  => $unsynced >= 10 ? 'high' : 'medium',
                'type'      => 'unsynced',
                'title'     => 'Provisioning backlog',
                'message'   => $unsynced . ' connection(s) are pending or failed provisioning',
                'router'    => null,
                'router_id' => null,
                'when'      => date('Y-m-d H:i:s'),
                'link'      => '/network',
            ];
        }

        $order = ['high' => 0, 'medium' => 1, 'low' => 2];
        usort($anomalies, fn($a, $b) => ($order[$a['severity']] ?? 9) <=> ($order[$b['severity']] ?? 9));
        return $anomalies;
    }

    // ─────────────────────────── Automated management report ───────────────────────────

    public static function executiveReport(): array
    {
        $snapshot = self::businessSnapshot(true);
        $forecast = self::forecastRevenue(3, 12);
        $churnAll = self::churnPrediction(300);
        $anomalies = self::networkAnomalies();

        $churn = [
            'high'   => count(array_filter($churnAll, fn($r) => $r['risk'] === 'high')),
            'medium' => count(array_filter($churnAll, fn($r) => $r['risk'] === 'medium')),
            'low'    => count(array_filter($churnAll, fn($r) => $r['risk'] === 'low')),
            'top'    => array_slice($churnAll, 0, 10),
        ];
        $anomalyCounts = [
            'high'   => count(array_filter($anomalies, fn($a) => $a['severity'] === 'high')),
            'medium' => count(array_filter($anomalies, fn($a) => $a['severity'] === 'medium')),
            'total'  => count($anomalies),
        ];

        $narrative = self::narrative($snapshot, $forecast, $churn, $anomalyCounts);

        return [
            'generated_at'    => date('Y-m-d H:i:s'),
            'company'         => (string) SettingsService::get('company.name', 'Baizid Online (BOL)'),
            'snapshot'        => $snapshot,
            'forecast'        => $forecast,
            'churn'           => $churn,
            'anomalies'       => $anomalies,
            'anomaly_counts'  => $anomalyCounts,
            'narrative'       => $narrative,
        ];
    }

    private static function narrative(array $s, array $fc, array $churn, array $ac): array
    {
        $c = $s['customers']; $r = $s['revenue']; $rc = $s['receivables']; $t = $s['tickets']; $n = $s['routers'];
        $next = money_plain($fc['next_forecast']);
        $third = money_plain($fc['forecast_values'][count($fc['forecast_values']) - 1] ?? 0);
        $trend = ['up' => 'upward', 'down' => 'downward', 'stable' => 'stable'][$fc['trend']] ?? 'stable';

        $lines = [];
        $lines[] = "Customer base: {$c['total']} customers on record — {$c['active']} active, {$c['suspended']} suspended, {$c['disconnected']} disconnected and {$c['pending_install']} pending installation. {$c['new_this_month']} new subscribers registered this month.";
        $lines[] = "Revenue and collections: " . money_plain($r['month']) . " collected this month from {$r['month_count']} payment(s), against " . money_plain($r['invoiced_month']) . " invoiced (collection rate {$r['collection_rate']}%). Today's collections total " . money_plain($r['today']) . "; last month closed at " . money_plain($r['last_month']) . ".";
        $lines[] = "Receivables: " . money_plain($rc['outstanding']) . " is outstanding across {$rc['outstanding_count']} invoice(s), of which " . money_plain($rc['overdue']) . " is overdue across {$rc['overdue_count']} invoice(s).";
        $lines[] = "Revenue forecast: based on the last 12 months of collections (monthly average " . money_plain($fc['avg_monthly']) . "), projected revenue is {$next} next month and {$third} in three months. Trend is {$trend} ({$fc['trend_percent']}% vs last month); model confidence {$fc['confidence']}%.";
        $lines[] = "Churn risk: {$churn['high']} customer(s) are at high risk and {$churn['medium']} at medium risk." . ($churn['top'] ? " Highest-risk account: " . $churn['top'][0]['full_name'] . " (score " . $churn['top'][0]['score'] . ", outstanding " . money_plain((float) $churn['top'][0]['outstanding']) . ")." : '');
        $lines[] = "Network and support: {$n['online']} router(s) online, {$n['offline']} offline and {$n['degraded']} degraded; {$ac['total']} anomaly(ies) detected ({$ac['high']} high severity). {$t['open']} support ticket(s) are open, including {$t['urgent']} urgent.";
        return $lines;
    }
}
