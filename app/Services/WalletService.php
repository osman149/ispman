<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Support\Money;

/** Customer advance balance. Every change is an append-only wallet_transactions row; the balance column is a locked cache. */
final class WalletService
{
    public static function balance(int $customerId): string
    {
        return (string) (Database::value('SELECT advance_balance FROM customer_wallets WHERE customer_id = ?', [$customerId]) ?? '0.00');
    }

    /** Must be called inside a transaction. Returns the new balance. */
    public static function move(int $customerId, string $direction, string $amount, string $reason, ?string $refType = null, ?int $refId = null): string
    {
        $amt = Money::toMinor($amount);
        if ($amt <= 0) { throw new \DomainException('Wallet amount must be positive'); }
        Database::query('INSERT IGNORE INTO customer_wallets (customer_id) VALUES (?)', [$customerId]);
        $cur = Money::toMinor((string) Database::value('SELECT advance_balance FROM customer_wallets WHERE customer_id = ? FOR UPDATE', [$customerId]));
        $new = $direction === 'credit' ? $cur + $amt : $cur - $amt;
        if ($new < 0) { throw new \DomainException(__('billing.insufficient_advance')); }
        Database::update('customer_wallets', ['advance_balance' => Money::fromMinor($new)], 'customer_id = ?', [$customerId]);
        Database::insert('wallet_transactions', [
            'customer_id' => $customerId, 'direction' => $direction, 'amount' => Money::fromMinor($amt), 'balance_after' => Money::fromMinor($new),
            'reason' => $reason, 'ref_type' => $refType, 'ref_id' => $refId, 'created_by' => Auth::id(),
        ]);
        return Money::fromMinor($new);
    }

    public static function credit(int $c, string $a, string $reason, ?string $rt = null, ?int $rid = null): string { return self::move($c, 'credit', $a, $reason, $rt, $rid); }
    public static function debit(int $c, string $a, string $reason, ?string $rt = null, ?int $rid = null): string { return self::move($c, 'debit', $a, $reason, $rt, $rid); }
}
