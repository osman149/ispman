<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Support\{Accounts, Money};

/** Applies a customer's advance balance to invoices. Always inside a transaction. */
final class AdvanceService
{
    public static function applyToInvoice(int $invoiceId): string
    {
        $i = Database::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
        if (!$i || in_array($i['status'], ['void', 'paid', 'written_off'], true)) { return '0.00'; }
        $due = Money::toMinor($i['total']) - Money::toMinor($i['amount_paid']) - Money::toMinor($i['amount_credited']);
        $bal = Money::toMinor(WalletService::balance((int) $i['customer_id']));
        $amt = min($due, $bal);
        if ($amt <= 0) { return '0.00'; }
        $amount = Money::fromMinor($amt);
        $cid = (int) $i['customer_id'];
        WalletService::debit($cid, $amount, 'invoice_settlement', 'invoice', $invoiceId);
        $aa = Database::insert('advance_applications', ['customer_id' => $cid, 'invoice_id' => $invoiceId, 'amount' => $amount, 'reason' => 'auto_apply', 'created_by' => Auth::id()]);
        $jid = LedgerService::post(['date' => date('Y-m-d'), 'description' => "Advance applied to {$i['invoice_no']}", 'source_type' => 'advance_application', 'source_id' => $aa, 'source_event' => 'apply',
            'lines' => [['account' => Accounts::ADVANCE, 'debit' => $amount, 'customer_id' => $cid, 'memo' => $i['invoice_no']], ['account' => Accounts::RECEIVABLE, 'credit' => $amount, 'customer_id' => $cid, 'memo' => $i['invoice_no']]]]);
        Database::update('advance_applications', ['journal_entry_id' => $jid], 'id = ?', [$aa]);
        Database::update('invoices', ['amount_paid' => Money::fromMinor(Money::toMinor($i['amount_paid']) + $amt)], 'id = ?', [$invoiceId]);
        InvoiceService::refreshStatus($invoiceId);
        AuditService::log('advance.apply', 'invoice', $invoiceId, null, ['amount' => $amount]);
        return $amount;
    }

    public static function applyToOpenInvoices(int $customerId): void
    {
        if (SettingsService::get('billing.auto_apply_advance', '1') !== '1') { return; }
        $ids = Database::all("SELECT id FROM invoices WHERE customer_id = ? AND status IN ('issued','partially_paid','overdue') ORDER BY due_date, id FOR UPDATE", [$customerId]);
        foreach ($ids as $r) {
            if (Money::toMinor(WalletService::balance($customerId)) <= 0) { break; }
            self::applyToInvoice((int) $r['id']);
        }
    }

    /** Gives advance applied to an invoice back to the wallet (used before voiding). */
    public static function unapplyAll(int $invoiceId): void
    {
        $rows = Database::all("SELECT a.* FROM advance_applications a WHERE a.invoice_id = ? AND a.amount > 0 AND a.reason = 'auto_apply' AND NOT EXISTS (SELECT 1 FROM advance_applications r WHERE r.reverses_id = a.id) FOR UPDATE", [$invoiceId]);
        foreach ($rows as $a) {
            $amt = $a['amount'];
            $neg = Database::insert('advance_applications', ['customer_id' => $a['customer_id'], 'invoice_id' => $invoiceId, 'amount' => '-' . $amt, 'reverses_id' => $a['id'], 'reason' => 'unapply_void', 'created_by' => Auth::id()]);
            WalletService::credit((int) $a['customer_id'], $amt, 'correction', 'invoice', $invoiceId);
            $jid = LedgerService::reverse((int) $a['journal_entry_id'], 'Advance unapplied');
            Database::update('advance_applications', ['journal_entry_id' => $jid], 'id = ?', [$neg]);
            $inv = Database::one('SELECT amount_paid FROM invoices WHERE id = ?', [$invoiceId]);
            Database::update('invoices', ['amount_paid' => Money::sub($inv['amount_paid'], $amt)], 'id = ?', [$invoiceId]);
        }
    }
}
