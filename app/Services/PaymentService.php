<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Services\{ResellerService};
use App\Support\{Accounts, Money};

final class PaymentService
{
    public const METHODS = ['cash', 'bkash', 'nagad', 'rocket', 'bank', 'card', 'reseller_wallet'];
    private const MAX_AMOUNT = '10000000.00';

    /**
     * Records a payment, allocates it (oldest invoice first, or to the chosen invoices) and posts the ledger entry atomically.
     * Anything left over becomes customer advance. Repeating the same idempotency_key (or gateway txn) returns the original payment.
     * $in: customer_id, amount, method, idempotency_key, reference?, gateway_txn_id?, received_at?, invoice_ids?[], notes?, received_by?
     * @return array{payment_id:int,receipt_no:string,allocated:string,advance:string,duplicate:bool}
     */
    public static function collect(array $in): array
    {
        $customerId = (int) $in['customer_id'];
        $method = (string) ($in['method'] ?? '');
        if (!in_array($method, self::METHODS, true)) { throw new \DomainException(__('billing.bad_method')); }
        $amtMinor = Money::toMinor((string) ($in['amount'] ?? '0'));
        if ($amtMinor <= 0 || $amtMinor > Money::toMinor(self::MAX_AMOUNT)) { throw new \DomainException(__('billing.bad_amount')); }
        $key = (string) ($in['idempotency_key'] ?? '');
        if (!preg_match('/^[a-f0-9]{32,64}$/', $key)) { throw new \DomainException('Missing idempotency key'); }
        $key = hash('sha256', 'pay:' . $key);
        $txn = trim((string) ($in['gateway_txn_id'] ?? '')) ?: null;
        $receivedAt = $in['received_at'] ?? date('Y-m-d H:i:s');
        if (strtotime($receivedAt) === false || strtotime($receivedAt) > time() + 86400) { throw new \DomainException(__('billing.bad_date')); }
        $receivedAt = date('Y-m-d H:i:s', strtotime($receivedAt));

        if ($dup = self::existing($key, $method, $txn)) { return $dup; }

        try {
            $result = Database::transaction(function () use ($in, $customerId, $method, $amtMinor, $key, $txn, $receivedAt) {
                if (!Database::one('SELECT id FROM customers WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$customerId])) { throw new \DomainException('Customer not found'); }
                $uid = $in['received_by'] ?? Auth::id();
                $no = NumberSequence::next('receipt', date('Y', strtotime($receivedAt)));
                $pid = Database::insert('payments', [
                    'receipt_no' => $no, 'customer_id' => $customerId, 'reseller_id' => $in['reseller_id'] ?? null, 'method' => $method, 'amount' => Money::fromMinor($amtMinor),
                    'reference' => self::clip($in['reference'] ?? null, 100), 'gateway_txn_id' => $txn, 'idempotency_key' => $key, 'received_at' => $receivedAt,
                    'received_by' => $uid, 'status' => 'completed', 'notes' => self::clip($in['notes'] ?? null, 255),
                ]);

                $open = Database::all("SELECT id, invoice_no, total, amount_paid, amount_credited FROM invoices WHERE customer_id = ? AND status IN ('issued','partially_paid','overdue') ORDER BY due_date, id FOR UPDATE", [$customerId]);
                $chosen = array_values(array_unique(array_map('intval', $in['invoice_ids'] ?? [])));
                if ($chosen) {
                    $byId = array_column($open, null, 'id');
                    $open = [];
                    foreach ($chosen as $cid) { if (!isset($byId[$cid])) { throw new \DomainException(__('billing.invoice_not_open')); } $open[] = $byId[$cid]; }
                }
                if ($method === 'reseller_wallet') {
                    $resellerId = (int) Database::value('SELECT reseller_id FROM customers WHERE id = ? FOR UPDATE', [$customerId]);
                    if (!$resellerId) { throw new \DomainException(__('billing.reseller_required')); }
                    ResellerService::debit($resellerId, Money::fromMinor($amtMinor), 'customer_payment', 'payment', $pid);
                }
                $remaining = $amtMinor; $allocated = 0;
                foreach ($open as $inv) {
                    if ($remaining <= 0) { break; }
                    $due = Money::toMinor($inv['total']) - Money::toMinor($inv['amount_paid']) - Money::toMinor($inv['amount_credited']);
                    $a = min($due, $remaining);
                    if ($a <= 0) { continue; }
                    Database::insert('payment_allocations', ['payment_id' => $pid, 'invoice_id' => $inv['id'], 'allocation_type' => 'invoice', 'amount' => Money::fromMinor($a)]);
                    Database::update('invoices', ['amount_paid' => Money::fromMinor(Money::toMinor($inv['amount_paid']) + $a)], 'id = ?', [$inv['id']]);
                    InvoiceService::refreshStatus((int) $inv['id']);
                    $remaining -= $a; $allocated += $a;
                }
                if ($remaining > 0) {
                    Database::insert('payment_allocations', ['payment_id' => $pid, 'invoice_id' => null, 'allocation_type' => 'advance', 'amount' => Money::fromMinor($remaining)]);
                    WalletService::credit($customerId, Money::fromMinor($remaining), 'advance_payment', 'payment', $pid);
                }

                $lines = [['account' => Accounts::forPaymentMethod($method), 'debit' => Money::fromMinor($amtMinor), 'memo' => "Receipt $no"]];
                if ($allocated > 0) { $lines[] = ['account' => Accounts::RECEIVABLE, 'credit' => Money::fromMinor($allocated), 'customer_id' => $customerId, 'memo' => "Receipt $no"]; }
                if ($remaining > 0) { $lines[] = ['account' => Accounts::ADVANCE, 'credit' => Money::fromMinor($remaining), 'customer_id' => $customerId, 'memo' => "Advance, receipt $no"]; }
                $jid = LedgerService::post(['date' => substr($receivedAt, 0, 10), 'description' => "Payment $no", 'source_type' => 'payment', 'source_id' => $pid, 'source_event' => 'receive', 'lines' => $lines, 'created_by' => $uid]);
                Database::update('payments', ['journal_entry_id' => $jid], 'id = ?', [$pid]);
                AuditService::log('payment.collect', 'payment', $pid, null, ['receipt' => $no, 'customer_id' => $customerId, 'amount' => Money::fromMinor($amtMinor), 'method' => $method, 'allocated' => Money::fromMinor($allocated), 'advance' => Money::fromMinor($remaining)], $uid);
                return ['payment_id' => $pid, 'receipt_no' => $no, 'allocated' => Money::fromMinor($allocated), 'advance' => Money::fromMinor($remaining), 'duplicate' => false];
            });
        } catch (\PDOException $e) {
            // Lost a race against an identical submission: the UNIQUE keys stopped the second insert.
            if ($e->getCode() === '23000' && ($dup = self::existing($key, $method, $txn))) { return $dup; }
            throw $e;
        }
        DunningService::reactivateIfClear($customerId);
        SmsQueue::queue($customerId, 'payment_received', ['amount' => Money::fromMinor($amtMinor), 'receipt' => $result['receipt_no']]);
        return $result;
    }

    /** Reverses a mistaken/bounced payment: negative allocations, wallet and invoice amounts restored, ledger entry reversed. */
    public static function reverse(int $paymentId, string $reason): void
    {
        if (trim($reason) === '') { throw new \DomainException(__('billing.reason_required')); }
        $cid = Database::transaction(function () use ($paymentId, $reason) {
            $p = Database::one('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId]);
            if (!$p || $p['status'] !== 'completed') { throw new \DomainException(__('billing.payment_not_reversible')); }
            Database::one('SELECT id FROM customers WHERE id = ? FOR UPDATE', [$p['customer_id']]);
            $allocs = Database::all("SELECT a.* FROM payment_allocations a WHERE a.payment_id = ? AND a.amount > 0 AND NOT EXISTS (SELECT 1 FROM payment_allocations r WHERE r.reverses_id = a.id) FOR UPDATE", [$paymentId]);
            foreach ($allocs as $a) {
                if ($a['allocation_type'] === 'invoice') {
                    $inv = Database::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$a['invoice_id']]);
                    $newPaid = Money::toMinor($inv['amount_paid']) - Money::toMinor($a['amount']);
                    if ($newPaid < 0 || $inv['status'] === 'void') { throw new \DomainException(__('billing.reverse_blocked_invoice', ['no' => $inv['invoice_no']])); }
                    Database::update('invoices', ['amount_paid' => Money::fromMinor($newPaid)], 'id = ?', [$inv['id']]);
                    InvoiceService::refreshStatus((int) $inv['id']);
                } else {
                    WalletService::debit((int) $p['customer_id'], $a['amount'], 'correction', 'payment', $paymentId); // fails if the advance was already spent
                }
                Database::insert('payment_allocations', ['payment_id' => $paymentId, 'invoice_id' => $a['invoice_id'], 'allocation_type' => $a['allocation_type'], 'amount' => '-' . $a['amount'], 'reverses_id' => $a['id']]);
            }
            LedgerService::reverse((int) $p['journal_entry_id'], "Payment {$p['receipt_no']} reversed: $reason");
            Database::update('payments', ['status' => 'reversed', 'notes' => self::clip(trim(($p['notes'] ? $p['notes'] . ' | ' : '') . 'Reversed: ' . $reason), 255)], 'id = ?', [$paymentId]);
            AuditService::log('payment.reverse', 'payment', $paymentId, ['status' => 'completed'], ['status' => 'reversed', 'reason' => $reason]);
            return (int) $p['customer_id'];
        });
        unset($cid);
    }

    private static function existing(string $key, string $method, ?string $txn): ?array
    {
        $p = Database::one('SELECT id, receipt_no, amount FROM payments WHERE idempotency_key = ?', [$key])
            ?? ($txn ? Database::one('SELECT id, receipt_no, amount FROM payments WHERE method = ? AND gateway_txn_id = ?', [$method, $txn]) : null);
        if (!$p) { return null; }
        $adv = (string) Database::value("SELECT COALESCE(SUM(amount),0) FROM payment_allocations WHERE payment_id = ? AND allocation_type = 'advance'", [$p['id']]);
        return ['payment_id' => (int) $p['id'], 'receipt_no' => $p['receipt_no'], 'allocated' => Money::sub($p['amount'], $adv), 'advance' => $adv, 'duplicate' => true];
    }

    private static function clip(?string $s, int $n): ?string { $s = trim((string) $s); return $s === '' ? null : mb_substr($s, 0, $n); }
}
