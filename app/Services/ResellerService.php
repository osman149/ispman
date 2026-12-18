<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Support\{Accounts, Money, Paginator};

/**
 * Reseller master data and partner wallet.
 * Every balance change is an append-only reseller_wallet_transactions row; resellers.wallet_balance is a locked cache.
 * Money movement and its ledger entry are always posted inside one transaction by the caller.
 */
final class ResellerService
{
    public const REASONS = ['topup', 'customer_payment', 'commission', 'refund', 'correction'];
    private const WALLET_ACCOUNT = '2100';

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM resellers WHERE id = ?', [$id]);
    }

    public static function balance(int $id): string
    {
        return (string) (Database::value('SELECT wallet_balance FROM resellers WHERE id = ?', [$id]) ?? '0.00');
    }

    /** @return array{rows:array,total:int,page:int,pages:int} */
    public static function movements(int $id, int $page = 1): array
    {
        return Paginator::run('*', 'reseller_wallet_transactions WHERE reseller_id = ?', [$id], 'id DESC', $page, 25);
    }

    /** @return array{customers:int,users:int,outstanding:string,payments:string} */
    public static function summary(int $id): array
    {
        $customers = (int) Database::value('SELECT COUNT(*) FROM customers WHERE reseller_id = ?', [$id]);
        $users = (int) Database::value('SELECT COUNT(*) FROM users WHERE reseller_id = ?', [$id]);
        $outstanding = (string) Database::value(
            "SELECT COALESCE(SUM(i.total - i.amount_paid - i.amount_credited), 0) FROM invoices i JOIN customers c ON c.id = i.customer_id WHERE c.reseller_id = ? AND i.status IN ('issued','partially_paid','overdue')",
            [$id]
        );
        $payments = (string) Database::value("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE reseller_id = ? AND status = 'completed'", [$id]);
        return ['customers' => $customers, 'users' => $users, 'outstanding' => $outstanding, 'payments' => $payments];
    }

    /**
     * Must be called inside a transaction. Returns the new balance.
     * direction: credit increases the liability we owe the reseller, debit consumes it.
     */
    public static function move(int $id, string $direction, string $amount, string $reason, ?string $refType = null, ?int $refId = null): string
    {
        if (!in_array($direction, ['credit', 'debit'], true)) { throw new \DomainException(__('resellers.invalid_direction')); }
        if (!in_array($reason, self::REASONS, true)) { throw new \DomainException(__('validation.in')); }
        $amt = Money::toMinor($amount);
        if ($amt <= 0) { throw new \DomainException(__('resellers.invalid_amount')); }
        $r = Database::one('SELECT id, wallet_balance, is_active FROM resellers WHERE id = ? FOR UPDATE', [$id]);
        if (!$r) { throw new \DomainException(__('resellers.not_found')); }
        if ((int) $r['is_active'] !== 1) { throw new \DomainException(__('resellers.inactive')); }
        $new = $direction === 'credit' ? Money::toMinor((string) $r['wallet_balance']) + $amt : Money::toMinor((string) $r['wallet_balance']) - $amt;
        if ($new < 0) { throw new \DomainException(__('resellers.insufficient_wallet')); }
        Database::update('resellers', ['wallet_balance' => Money::fromMinor($new)], 'id = ?', [$id]);
        Database::insert('reseller_wallet_transactions', [
            'reseller_id' => $id, 'direction' => $direction, 'amount' => Money::fromMinor($amt), 'balance_after' => Money::fromMinor($new),
            'reason' => $reason, 'ref_type' => $refType, 'ref_id' => $refId, 'created_by' => Auth::id(),
        ]);
        return Money::fromMinor($new);
    }

    public static function credit(int $id, string $amount, string $reason, ?string $refType = null, ?int $refId = null): string
    {
        return self::move($id, 'credit', $amount, $reason, $refType, $refId);
    }

    public static function debit(int $id, string $amount, string $reason, ?string $refType = null, ?int $refId = null): string
    {
        return self::move($id, 'debit', $amount, $reason, $refType, $refId);
    }

    /** Top up from a real money account: Dr cash/bank/wallet, Cr reseller wallet liability. */
    public static function topup(int $id, string $amount, string $method, ?string $reference): string
    {
        if (!in_array($method, ['cash', 'bank', 'bkash', 'nagad', 'rocket'], true)) { throw new \DomainException(__('validation.in')); }
        return (string) Database::transaction(function () use ($id, $amount, $method, $reference) {
            $jid = LedgerService::post([
                'date' => date('Y-m-d'), 'description' => "Reseller #$id wallet top-up", 'source_type' => 'reseller_wallet',
                'source_id' => $id, 'source_event' => 'topup', 'created_by' => Auth::id(),
                'lines' => [
                    ['account' => Accounts::forPaymentMethod($method), 'debit' => $amount, 'memo' => $reference ?: 'Wallet top-up'],
                    ['account' => self::WALLET_ACCOUNT, 'credit' => $amount, 'memo' => 'Reseller wallet top-up'],
                ],
            ]);
            $bal = self::credit($id, $amount, 'topup', 'journal_entry', $jid);
            AuditService::log('reseller.topup', 'reseller', $id, null, ['amount' => $amount, 'method' => $method, 'balance' => $bal]);
            return $bal;
        });
    }

    /** Accrue commission owed to the reseller: Dr commission expense, Cr reseller wallet liability. */
    public static function payCommission(int $id, string $amount, ?string $reference): string
    {
        return (string) Database::transaction(function () use ($id, $amount, $reference) {
            $jid = LedgerService::post([
                'date' => date('Y-m-d'), 'description' => "Reseller #$id commission", 'source_type' => 'reseller_wallet',
                'source_id' => $id, 'source_event' => 'commission', 'created_by' => Auth::id(),
                'lines' => [
                    ['account' => '5050', 'debit' => $amount, 'memo' => $reference ?: 'Reseller commission'],
                    ['account' => self::WALLET_ACCOUNT, 'credit' => $amount, 'memo' => 'Reseller commission payable'],
                ],
            ]);
            $bal = self::credit($id, $amount, 'commission', 'journal_entry', $jid);
            AuditService::log('reseller.commission', 'reseller', $id, null, ['amount' => $amount, 'balance' => $bal]);
            return $bal;
        });
    }

    /** Correction without external cash movement: the counterpart is the reseller receivable account. */
    public static function adjust(int $id, string $direction, string $amount, string $reason): string
    {
        if (trim($reason) === '') { throw new \DomainException(__('common.reason')); }
        return (string) Database::transaction(function () use ($id, $direction, $amount, $reason) {
            $credit = $direction === 'credit';
            $jid = LedgerService::post([
                'date' => date('Y-m-d'), 'description' => "Reseller #$id wallet correction", 'source_type' => 'reseller_wallet',
                'source_id' => $id, 'source_event' => 'correction', 'created_by' => Auth::id(),
                'lines' => [
                    ['account' => $credit ? '1300' : self::WALLET_ACCOUNT, 'debit' => $amount, 'memo' => $reason],
                    ['account' => $credit ? self::WALLET_ACCOUNT : '1300', 'credit' => $amount, 'memo' => $reason],
                ],
            ]);
            $bal = self::move($id, $direction, $amount, 'correction', 'journal_entry', $jid);
            AuditService::log('reseller.adjust', 'reseller', $id, null, ['direction' => $direction, 'amount' => $amount, 'reason' => $reason, 'balance' => $bal]);
            return $bal;
        });
    }

    /** Next partner code, e.g. RSL-0007. */
    public static function nextCode(): string
    {
        return NumberSequence::next('reseller');
    }
}
