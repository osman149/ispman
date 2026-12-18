<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Support\{Accounts, Money};

/** Refunds pay out unused customer advance. Maker-checker: request -> approve (different person) -> pay. */
final class RefundService
{
    public static function available(int $customerId): string
    {
        $reserved = (string) Database::value("SELECT COALESCE(SUM(amount),0) FROM refunds WHERE customer_id = ? AND status IN ('requested','approved')", [$customerId]);
        return Money::sub(WalletService::balance($customerId), $reserved);
    }

    public static function request(int $customerId, string $amount, string $method, string $reason): int
    {
        $amt = Money::toMinor($amount);
        if ($amt <= 0) { throw new \DomainException(__('billing.bad_amount')); }
        if (!in_array($method, ['cash', 'bkash', 'nagad', 'rocket', 'bank', 'card'], true)) { throw new \DomainException(__('billing.bad_method')); }
        if (trim($reason) === '') { throw new \DomainException(__('billing.reason_required')); }
        return (int) Database::transaction(function () use ($customerId, $amt, $method, $reason) {
            Database::one('SELECT id FROM customers WHERE id = ? FOR UPDATE', [$customerId]);
            if ($amt > Money::toMinor(self::available($customerId))) { throw new \DomainException(__('billing.refund_exceeds_advance')); }
            $id = Database::insert('refunds', ['refund_no' => NumberSequence::next('refund', date('Y')), 'customer_id' => $customerId, 'amount' => Money::fromMinor($amt), 'method' => $method, 'reason' => mb_substr(trim($reason), 0, 255), 'status' => 'requested', 'requested_by' => Auth::id()]);
            AuditService::log('refund.request', 'refund', $id, null, ['customer_id' => $customerId, 'amount' => Money::fromMinor($amt), 'method' => $method]);
            return $id;
        });
    }

    public static function approve(int $id): void
    {
        Database::transaction(function () use ($id) {
            $r = Database::one('SELECT * FROM refunds WHERE id = ? FOR UPDATE', [$id]);
            if (!$r || $r['status'] !== 'requested') { throw new \DomainException(__('billing.refund_wrong_state')); }
            if ((int) $r['requested_by'] === Auth::id() && (Auth::user()['role_slug'] ?? '') !== 'super_admin') { throw new \DomainException(__('billing.refund_self_approve')); }
            Database::update('refunds', ['status' => 'approved', 'approved_by' => Auth::id()], 'id = ?', [$id]);
            AuditService::log('refund.approve', 'refund', $id, ['status' => 'requested'], ['status' => 'approved']);
        });
    }

    public static function reject(int $id, string $why): void
    {
        Database::transaction(function () use ($id, $why) {
            $r = Database::one('SELECT * FROM refunds WHERE id = ? FOR UPDATE', [$id]);
            if (!$r || !in_array($r['status'], ['requested', 'approved'], true)) { throw new \DomainException(__('billing.refund_wrong_state')); }
            Database::update('refunds', ['status' => 'rejected', 'approved_by' => Auth::id(), 'processed_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
            AuditService::log('refund.reject', 'refund', $id, ['status' => $r['status']], ['status' => 'rejected', 'why' => $why]);
        });
    }

    public static function pay(int $id, ?string $reference): void
    {
        Database::transaction(function () use ($id, $reference) {
            $r = Database::one('SELECT * FROM refunds WHERE id = ? FOR UPDATE', [$id]);
            if (!$r || $r['status'] !== 'approved') { throw new \DomainException(__('billing.refund_wrong_state')); }
            $cid = (int) $r['customer_id'];
            Database::one('SELECT id FROM customers WHERE id = ? FOR UPDATE', [$cid]);
            WalletService::debit($cid, $r['amount'], 'refund', 'refund', $id);
            $jid = LedgerService::post(['date' => date('Y-m-d'), 'description' => "Refund {$r['refund_no']}", 'source_type' => 'refund', 'source_id' => $id, 'source_event' => 'pay',
                'lines' => [['account' => Accounts::ADVANCE, 'debit' => $r['amount'], 'customer_id' => $cid, 'memo' => $r['refund_no']], ['account' => Accounts::forPaymentMethod($r['method']), 'credit' => $r['amount'], 'memo' => $r['refund_no']]]]);
            Database::update('refunds', ['status' => 'paid', 'reference' => $reference ? mb_substr($reference, 0, 100) : null, 'journal_entry_id' => $jid, 'processed_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
            AuditService::log('refund.pay', 'refund', $id, ['status' => 'approved'], ['status' => 'paid', 'journal' => $jid]);
        });
    }
}
