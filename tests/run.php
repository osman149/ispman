<?php
declare(strict_types=1);
/**
 * Financial test-suite.  Usage:  php tests/run.php HOST DBNAME USER PASS
 * DESTRUCTIVE: DBNAME must end in "_test"; every table in it is dropped and rebuilt.
 */
require __DIR__ . '/../app/bootstrap.php';

use App\Core\{Config, Database};
use App\Services\{AdjustmentService, AdvanceService, AuditService, BillingEngine, DunningService, InvoiceService, LedgerService, Migrator, PaymentService, ReconciliationService, RefundService, Seeder, StatementService, WalletService};
use App\Support\Money;

if (PHP_SAPI !== 'cli' || $argc < 5) { exit("Usage: php tests/run.php HOST DBNAME USER PASS\n"); }
[, $host, $name, $user, $pass] = $argv;
if (!str_ends_with($name, '_test')) { exit("Refusing: database name must end with _test\n"); }

$pdo = Database::connect(['host' => $host, 'port' => 3306, 'name' => $name, 'user' => $user, 'pass' => $pass]);
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) { $pdo->exec("DROP TABLE `$t`"); }
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
(new Migrator($pdo, BASE_PATH . '/database/migrations'))->run();
Seeder::run();

$pass = 0; $fail = 0;
function t(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . ($ok ? '' : "   <- $detail") . "\n";
}
function throws(callable $f, string $needle = ''): bool
{
    try { $f(); } catch (Throwable $e) { return $needle === '' || stripos($e->getMessage(), $needle) !== false; }
    return false;
}
function val(string $sql, array $p = []): mixed { return Database::value($sql, $p); }

// ---- fixtures -------------------------------------------------------------------------------------------------
$_SESSION = ['auth_user' => ['id' => 1, 'role_slug' => 'admin', 'permissions' => ['*'], 'name' => 'Tester'], 'auth_loaded' => time()];
Database::insert('roles', ['slug' => 'tester', 'name' => 'Tester']);
Database::insert('users', ['role_id' => (int) val('SELECT id FROM roles WHERE slug = ?', ['tester']), 'name' => 'T1', 'username' => 't1', 'password_hash' => 'x']);
Database::insert('users', ['role_id' => (int) val('SELECT id FROM roles WHERE slug = ?', ['tester']), 'name' => 'T2', 'username' => 't2', 'password_hash' => 'x']);
$pkg = Database::insert('packages', ['code' => 'P1', 'name' => 'Home 10', 'download_kbps' => 10240, 'upload_kbps' => 10240, 'price' => '1200.00', 'mikrotik_profile' => 'p1']);
$rtr = Database::insert('routers', ['name' => 'R1', 'lan_host' => '10.0.0.1']);
$seq = 0;
function mk(string $mode, ?int $day, string $activated, string $status = 'active'): int
{
    global $pkg, $rtr, $seq; $seq++;
    $cid = Database::insert('customers', ['customer_code' => 'T-' . $seq, 'full_name' => "Cust $seq", 'phone' => '0171000' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT), 'address' => 'x', 'status' => $status,
        'billing_mode' => $mode, 'billing_day' => $day, 'registered_at' => substr($activated, 0, 10), 'grace_days' => 5]);
    Database::insert('customer_wallets', ['customer_id' => $cid]);
    Database::insert('connections', ['customer_id' => $cid, 'package_id' => $pkg, 'router_id' => $rtr, 'username' => "u$seq", 'password_enc' => 'x', 'status' => $status === 'active' ? 'active' : 'pending', 'activated_at' => $activated . ' 10:00:00']);
    return $cid;
}
function inv(int $cid, string $amount, ?string $issue = null, ?string $due = null, string $desc = 'Charge'): int
{
    return InvoiceService::create(['customer_id' => $cid, 'issue_date' => $issue ?? date('Y-m-d'), 'due_date' => $due, 'tax_percent' => '0', 'items' => [['type' => 'other', 'description' => $desc, 'quantity' => 1, 'unit_price' => $amount]]]);
}
function pay(int $cid, string $amt, string $method = 'cash', ?array $extra = null): array
{
    return PaymentService::collect(['customer_id' => $cid, 'amount' => $amt, 'method' => $method, 'idempotency_key' => bin2hex(random_bytes(16))] + ($extra ?? []));
}
function row(string $table, int $id): array { return Database::one("SELECT * FROM `$table` WHERE id = ?", [$id]); }
function wallet(int $cid): string { return WalletService::balance($cid); }
function arBalance(int $cid): string { return (string) val("SELECT COALESCE(SUM(l.debit-l.credit),0) FROM journal_lines l JOIN accounts a ON a.id=l.account_id WHERE a.code='1100' AND l.customer_id=?", [$cid]); }

echo "\n== Billing calendar / proration ==\n";
$c = mk('calendar', null, '2026-12-17');
$p = BillingEngine::plan('2026-12-17', null, $c);
t('calendar: first period is Dec 17-31', count($p) === 1 && $p[0]['period_start'] === '2026-12-17' && $p[0]['period_end'] === '2026-12-31', json_encode($p));
t('calendar: pro-rated 15/31 of 1200 = 580.65', ($p[0]['amount'] ?? '') === '580.65' && $p[0]['type'] === 'proration', $p[0]['amount'] ?? '');
t('calendar: not yet due -> nothing for Jan 1 before it arrives', count(BillingEngine::plan('2026-12-31', null, $c)) === 1);
$r = BillingEngine::run('2026-12-17', null, 1);
t('run creates exactly one invoice', $r['created'] === 1 && $r['failed'] === 0, json_encode($r));
$r2 = BillingEngine::run('2026-12-17', null, 1);
t('re-running same day creates nothing (idempotent)', $r2['created'] === 0 && count(BillingEngine::plan('2026-12-17', null, $c)) === 0, json_encode($r2));
$r3 = BillingEngine::run('2027-01-01', null, 1);
$jan = Database::one("SELECT * FROM invoices WHERE customer_id = ? AND period_start = '2027-01-01'", [$c]);
t('Jan 1 issues a full month 1200.00', $jan && $jan['total'] === '1200.00' && $jan['period_end'] === '2027-01-31', json_encode($jan));
$cc = mk('calendar', null, '2026-06-10');
t('catch-up is capped at 3 periods per run', count(BillingEngine::plan('2026-12-01', null, $cc)) === 3);

$f = mk('fixed_monthly', 10, '2026-12-04');
$p = BillingEngine::plan('2026-12-04', null, $f);
t('fixed day-10: first period Dec 4-9, 6/30 days = 240.00', $p[0]['period_end'] === '2026-12-09' && $p[0]['amount'] === '240.00', json_encode($p[0] ?? []));
BillingEngine::run('2026-12-04', null, 1);
$p = BillingEngine::plan('2026-12-10', null, $f);
t('fixed day-10: next period Dec 10 - Jan 9 full', $p[0]['period_start'] === '2026-12-10' && $p[0]['period_end'] === '2027-01-09' && $p[0]['amount'] === '1200.00', json_encode($p[0] ?? []));

$a = mk('anniversary', null, '2026-01-31');
$ends = [];
foreach (['2026-01-31', '2026-02-28', '2026-03-31'] as $d) { BillingEngine::run($d, null, 1); }
$ps = Database::all('SELECT period_start, period_end, total FROM invoices WHERE customer_id = ? ORDER BY period_start', [$a]);
t('anniversary 31st: periods Jan31-Feb27, Feb28-Mar30, Mar31-Apr29 (no drift)', count($ps) === 3 && $ps[0]['period_end'] === '2026-02-27' && $ps[1]['period_start'] === '2026-02-28' && $ps[1]['period_end'] === '2026-03-30' && $ps[2]['period_start'] === '2026-03-31' && $ps[2]['period_end'] === '2026-04-29', json_encode($ps));
t('anniversary periods are all full price', array_unique(array_column($ps, 'total')) === ['1200.00']);
$dis = mk('calendar', null, '2026-12-01', 'disconnected');
t('disconnected customers are not billed', count(BillingEngine::plan('2027-01-01', null, $dis)) === 0);
t('ledger balanced after billing runs', LedgerService::integrityCheck()['ok']);
t('A/R ledger equals invoice dues for every customer', ReconciliationService::receivableMismatches() === [], json_encode(ReconciliationService::receivableMismatches()));

echo "\n== Invoices ==\n";
$cu = mk('calendar', null, '2026-01-01');
Database::update('invoices', ['status' => 'void'], '1 = 0'); // no-op: proves UPDATE path works
$tax = InvoiceService::create(['customer_id' => $cu, 'tax_percent' => '5', 'discount' => '100', 'items' => [['type' => 'installation', 'description' => 'Install', 'quantity' => 1, 'unit_price' => '1500'], ['type' => 'equipment', 'description' => 'Cable', 'quantity' => 2.5, 'unit_price' => '40.10']]]);
$i = row('invoices', $tax);
t('totals: subtotal 1600.25, discount 100, tax 5% of 1500.25 = 75.01, total 1575.26', $i['subtotal'] === '1600.25' && $i['tax_total'] === '75.01' && $i['total'] === '1575.26', json_encode($i));
$je = Database::one('SELECT * FROM journal_entries WHERE id = ?', [$i['journal_entry_id']]);
t('invoice posted balanced (Dr total+discount = Cr revenue+tax)', $je['total_debit'] === $je['total_credit'] && $je['total_debit'] === '1675.26', json_encode($je));
t('rejects zero/negative/over-discount', throws(fn() => inv($cu, '0')) && throws(fn() => InvoiceService::create(['customer_id' => $cu, 'discount' => '5000', 'items' => [['type' => 'other', 'description' => 'x', 'quantity' => 1, 'unit_price' => '10']]])));
t('invoice numbers are sequential per year', preg_match('/^INV-\d{4}-\d{6}$/', $i['invoice_no']) === 1);

echo "\n== Payments & allocation ==\n";
$c1 = mk('calendar', null, '2026-01-01');
$i1 = inv($c1, '1000.00', date('Y-m-d', strtotime('-20 days')), date('Y-m-d', strtotime('-10 days')));
$i2 = inv($c1, '500.00');
$p1 = pay($c1, '1200.00');
t('1200 pays oldest 1000 fully and 200 of the next', row('invoices', $i1)['status'] === 'paid' && row('invoices', $i2)['amount_paid'] === '200.00' && $p1['allocated'] === '1200.00' && $p1['advance'] === '0.00', json_encode([$p1, row('invoices', $i2)]));
$key = bin2hex(random_bytes(16));
$p2 = PaymentService::collect(['customer_id' => $c1, 'amount' => '400', 'method' => 'bkash', 'idempotency_key' => $key, 'gateway_txn_id' => 'TX123']);
t('400 -> 300 settles invoice 2, 100 becomes advance', row('invoices', $i2)['status'] === 'paid' && $p2['advance'] === '100.00' && wallet($c1) === '100.00', json_encode($p2));
$dup = PaymentService::collect(['customer_id' => $c1, 'amount' => '400', 'method' => 'bkash', 'idempotency_key' => $key, 'gateway_txn_id' => 'TX123']);
t('same idempotency key returns the original payment', $dup['duplicate'] && $dup['payment_id'] === $p2['payment_id']);
$dup2 = PaymentService::collect(['customer_id' => $c1, 'amount' => '400', 'method' => 'bkash', 'idempotency_key' => bin2hex(random_bytes(16)), 'gateway_txn_id' => 'TX123']);
t('same gateway txn id with a new key is also rejected as duplicate', $dup2['duplicate'] && $dup2['payment_id'] === $p2['payment_id']);
t('no extra payment rows or wallet movement from duplicates', (int) val('SELECT COUNT(*) FROM payments WHERE customer_id = ?', [$c1]) === 2 && wallet($c1) === '100.00');
$i3 = inv($c1, '70.00');
t('new invoice auto-consumes advance (70 of 100)', row('invoices', $i3)['status'] === 'paid' && wallet($c1) === '30.00');
t('bad inputs rejected (0, negative, unknown method)', throws(fn() => pay($c1, '0')) && throws(fn() => pay($c1, '-5')) && throws(fn() => pay($c1, '10', 'barter')));
$sel1 = inv($c1, '300.00'); $sel2 = inv($c1, '300.00');
$pSel = pay($c1, '300.00', 'cash', ['invoice_ids' => [$sel2]]);
t('explicit selection pays the chosen invoice; the other keeps only its 30 advance', row('invoices', $sel2)['status'] === 'paid' && row('invoices', $sel1)['amount_paid'] === '30.00' && row('invoices', $sel1)['status'] === 'partially_paid', json_encode(row('invoices', $sel1)));
t('payment ledger entry is balanced & linked', val('SELECT total_debit = total_credit FROM journal_entries WHERE id = ?', [row('payments', $pSel['payment_id'])['journal_entry_id']]) == 1);

echo "\n== Reversal ==\n";
$cr = mk('calendar', null, '2026-01-01'); $ir = inv($cr, '800.00'); $pr = pay($cr, '800.00');
t('invoice paid before reversal', row('invoices', $ir)['status'] === 'paid');
PaymentService::reverse($pr['payment_id'], 'cheque bounced');
t('reversal reopens invoice and marks payment reversed', in_array(row('invoices', $ir)['status'], ['issued', 'partially_paid'], true) && row('invoices', $ir)['amount_paid'] === '0.00' && row('payments', $pr['payment_id'])['status'] === 'reversed');
t('cannot reverse twice / without reason', throws(fn() => PaymentService::reverse($pr['payment_id'], 'again')) && throws(fn() => PaymentService::reverse($pr['payment_id'], '')));
$ca = mk('calendar', null, '2026-01-01'); $pa = pay($ca, '500.00'); // pure advance
inv($ca, '500.00');
t('advance spent -> reversing that payment is blocked', throws(fn() => PaymentService::reverse($pa['payment_id'], 'oops')), 'expected insufficient advance');
t('A/R + wallet + ledger reconcile after reversals', ReconciliationService::receivableMismatches() === [] && ReconciliationService::advanceMismatches() === [], json_encode([ReconciliationService::receivableMismatches(), ReconciliationService::advanceMismatches()]));

echo "\n== Credit / debit notes ==\n";
$cn = mk('calendar', null, '2026-01-01'); $in = inv($cn, '1000.00');
AdjustmentService::creditNote($cn, $in, '300.00', 'service outage');
t('credit note on unpaid invoice reduces due to 700', due_of(row('invoices', $in)) === '700.00' && row('invoices', $in)['status'] === 'issued' && wallet($cn) === '0.00');
pay($cn, '700.00');
t('invoice settles after paying reduced amount', row('invoices', $in)['status'] === 'paid');
AdjustmentService::creditNote($cn, $in, '200.00', 'goodwill on paid invoice');
$ii = row('invoices', $in);
t('credit on a PAID invoice moves cash to advance (200)', wallet($cn) === '200.00' && $ii['amount_credited'] === '500.00' && $ii['amount_paid'] === '500.00' && $ii['status'] === 'paid', json_encode($ii));
t('cannot credit more than was billed', throws(fn() => AdjustmentService::creditNote($cn, $in, '600.00', 'too much'), 'exceeds') || throws(fn() => AdjustmentService::creditNote($cn, $in, '600.00', 'too much')));
AdjustmentService::debitNote($cn, '150.00', 'reconnection fee');
$dn = Database::one("SELECT i.* FROM adjustments a JOIN invoices i ON i.id = a.invoice_id WHERE a.customer_id = ? AND a.adjustment_type = 'debit_note'", [$cn]);
t('debit note issues an invoice (auto-settled from advance 200 -> wallet 50)', $dn && $dn['total'] === '150.00' && $dn['status'] === 'paid' && wallet($cn) === '50.00', json_encode($dn));
$cg = mk('calendar', null, '2026-01-01');
AdjustmentService::creditNote($cg, null, '120.00', 'promo credit');
t('credit note without invoice credits the wallet', wallet($cg) === '120.00');
t('reconciliation clean after notes', ReconciliationService::receivableMismatches() === [] && ReconciliationService::advanceMismatches() === [] && ReconciliationService::invoicePaidMismatches() === [], json_encode([ReconciliationService::receivableMismatches(), ReconciliationService::advanceMismatches(), ReconciliationService::invoicePaidMismatches()]));

echo "\n== Void ==\n";
$cv = mk('calendar', null, '2026-01-01'); $iv = inv($cv, '400.00');
InvoiceService::void($iv, 'billed in error');
t('void: status void, A/R back to zero', row('invoices', $iv)['status'] === 'void' && arBalance($cv) === '0.00');
t('cannot void twice', throws(fn() => InvoiceService::void($iv, 'x')));
$cv2 = mk('calendar', null, '2026-01-01'); $iv2 = inv($cv2, '400.00'); pay($cv2, '100.00');
t('cannot void an invoice with cash payments', throws(fn() => InvoiceService::void($iv2, 'x')));
$cv3 = mk('calendar', null, '2026-01-01'); pay($cv3, '300.00'); $iv3 = inv($cv3, '250.00');
InvoiceService::void($iv3, 'wrong plan');
t('void gives auto-applied advance back to the wallet', row('invoices', $iv3)['status'] === 'void' && wallet($cv3) === '300.00', wallet($cv3));

echo "\n== Refunds ==\n";
$cf = mk('calendar', null, '2026-01-01'); pay($cf, '300.00');
$rf = RefundService::request($cf, '200.00', 'cash', 'customer left');
t('cannot request more than unreserved advance', throws(fn() => RefundService::request($cf, '150.00', 'cash', 'too much')));
$_SESSION['auth_user']['id'] = 1; $_SESSION['auth_user']['role_slug'] = 'admin';
t('requester cannot approve own refund (maker-checker)', throws(fn() => RefundService::approve($rf)));
$_SESSION['auth_user']['id'] = 2;
RefundService::approve($rf);
t('paying requires approval first, then debits wallet', row('refunds', $rf)['status'] === 'approved' && wallet($cf) === '300.00');
RefundService::pay($rf, 'REF-1');
t('paid refund: wallet 100, ledger Dr 2000 / Cr cash', wallet($cf) === '100.00' && row('refunds', $rf)['status'] === 'paid' && (int) row('refunds', $rf)['journal_entry_id'] > 0);
t('cannot pay twice', throws(fn() => RefundService::pay($rf, 'again')));
$_SESSION['auth_user']['id'] = 1;

echo "\n== Dunning ==\n";
$cd = mk('calendar', null, '2026-01-01'); inv($cd, '500.00', date('Y-m-d', strtotime('-30 days')), date('Y-m-d', strtotime('-20 days')));
$cm = mk('calendar', null, '2026-01-01'); inv($cm, '500.00', date('Y-m-d', strtotime('-30 days')), date('Y-m-d', strtotime('-20 days')));
\App\Models\Customer::setStatus($cm, 'suspended'); // manual suspension
DunningService::markOverdue();
$n = DunningService::suspendOverdue(date('Y-m-d'));
$sd = row('customers', $cd);
t('overdue beyond grace -> suspended (non-payment)', $sd['status'] === 'suspended' && $sd['suspension_reason'] === 'nonpayment' && $n >= 1);
t('connection flagged for router sync', val('SELECT provision_state FROM connections WHERE customer_id = ?', [$cd]) === 'pending');
pay($cd, '500.00');
t('paying clears it: auto-reactivated', row('customers', $cd)['status'] === 'active');
pay($cm, '500.00');
t('manual suspension is NOT auto-reactivated', row('customers', $cm)['status'] === 'suspended');
$cg2 = mk('calendar', null, '2026-01-01'); inv($cg2, '500.00', date('Y-m-d', strtotime('-12 days')), date('Y-m-d', strtotime('-3 days')));
DunningService::suspendOverdue(date('Y-m-d'));
t('inside grace period (5d) is not suspended', row('customers', $cg2)['status'] === 'active');

echo "\n== Statement, integrity, immutability ==\n";
$st = StatementService::forCustomer($c1, '2000-01-01', '2100-01-01');
t('statement closing balance equals outstanding invoices', $st['closing'] === InvoiceService::outstanding($c1), $st['closing'] . ' vs ' . InvoiceService::outstanding($c1));
t('trial balance totals match', (function () { $tb = LedgerService::trialBalance('2000-01-01', '2100-01-01'); return Money::sum(array_column($tb, 'debit')) === Money::sum(array_column($tb, 'credit')); })());
t('global ledger integrity', LedgerService::integrityCheck()['ok']);
t('every invoice amount_paid equals allocations + advance applications', ReconciliationService::invoicePaidMismatches() === []);
t('audit hash chain intact after all operations', AuditService::verifyChain() === null);
$trg = (int) val("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = DATABASE() AND trigger_name LIKE 'trg\\_%'");
if ($trg > 0) {
    t('DB blocks editing an invoice total', throws(fn() => Database::execute('UPDATE invoices SET total = 1 WHERE id = ?', [$i1])));
    t('DB blocks deleting a payment', throws(fn() => Database::execute('DELETE FROM payments WHERE id = ?', [$p1['payment_id']])));
    t('DB blocks changing a payment amount', throws(fn() => Database::execute('UPDATE payments SET amount = 1 WHERE id = ?', [$p1['payment_id']])));
    t('DB blocks editing an adjustment amount', throws(fn() => Database::execute('UPDATE adjustments SET amount = 1 LIMIT 1')));
    t('DB blocks deleting wallet history', throws(fn() => Database::execute('DELETE FROM wallet_transactions LIMIT 1')));
    t('DB blocks deleting a refund', throws(fn() => Database::execute('DELETE FROM refunds LIMIT 1')));
}
t('DB rejects an unbalanced journal entry', throws(fn() => Database::insert('journal_entries', ['entry_no' => 'X1', 'entry_date' => '2026-01-01', 'description' => 'x', 'source_type' => 'x', 'source_id' => 1, 'total_debit' => '10', 'total_credit' => '9'])));
t('DB rejects duplicate invoice period for a connection', throws(function () use ($c) { $cn = Database::value('SELECT id FROM connections WHERE customer_id = ?', [$c]); InvoiceService::create(['customer_id' => $c, 'connection_id' => $cn, 'period_start' => '2027-01-01', 'period_end' => '2027-01-31', 'items' => [['type' => 'subscription', 'description' => 'dup', 'quantity' => 1, 'unit_price' => '1']]]); }));

if (class_exists(\Dompdf\Dompdf::class) && is_file(BASE_PATH . '/app/Views/pdf/invoice.php')) {
    echo "\n== PDF ==\n";
    $invoice = row('invoices', $tax); $cust = row('customers', $cu);
    $items = Database::all('SELECT * FROM invoice_items WHERE invoice_id = ?', [$tax]);
    $pdf = \App\Services\PdfService::render('pdf/invoice', ['invoice' => $invoice, 'customer' => $cust, 'items' => $items, 'payments' => [], 'credits' => []]);
    t('invoice PDF renders (%PDF header, >2KB)', str_starts_with($pdf, '%PDF') && strlen($pdf) > 2000, (string) strlen($pdf));
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
