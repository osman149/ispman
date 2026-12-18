<?php
declare(strict_types=1);
namespace App\Support;

/** Chart-of-accounts mapping used by every posting (single place to audit). */
final class Accounts
{
    public const RECEIVABLE = '1100';
    public const ADVANCE = '2000';
    public const TAX = '2400';
    public const CONTRA_REVENUE = '4900';

    public static function forPaymentMethod(string $method): string
    {
        return match ($method) {
            'cash' => '1000', 'bank', 'card' => '1010', 'bkash', 'nagad', 'rocket' => '1020', 'reseller_wallet' => '2100',
            default => throw new \DomainException("Unsupported payment method $method"),
        };
    }

    public static function forItemType(string $type): string
    {
        return match ($type) {
            'subscription', 'proration' => '4000', 'installation', 'equipment' => '4010', 'late_fee', 'other' => '4020',
            default => throw new \DomainException("Unsupported item type $type"),
        };
    }
}
