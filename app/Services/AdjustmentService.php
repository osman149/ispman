<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Support\{Accounts, Money};

/** Credit notes reduce what a customer owes (never edit an invoice); debit notes add a charge as a new invoice. */
final class AdjustmentService
{
    /** @return int adjustment id */
    public static function creditNote(int $customerId, ?int $invoiceId, string $amount, string $reason): int
    {
        $amt = Money::toMinor($amount);
        if ($amt <= 0) { throw new \DomainException(__('billing.bad_amount')); }
        if (trim($reason) === '') { throw new \DomainException(__('billing.reason_required')); }
        $adjId = Database::transaction(function () use ($customerId, $invoiceId, $amt, $reason) {
            if (!Database::one('SELECT id FROM customers WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$customerId])) { throw new \DomainException('Customer not found'); }
            $reduce = 0; $excess = $amt; $inv = null;
            if ($invoiceId) {
                $inv = Database::one('SELECT * FROM invoices WHERE id = ? AND customer_id = ? FOR UPDATE', [$invoiceId, $customerId]);
                if (!$inv || $inv['status'] === 'void') { throw new \DomainException(__('billing.invoice_not_open')); }
                if ($amt > Money::toMinor($inv['total']) - Money::toMinor($inv['amount_credited'])) { throw new \DomainException(__('billing.credit_exceeds_invoice')); }
                $due = max(0, Money::toMinor($inv['total']) - Money::toMinor($inv['amount_paid']) - Money::toMinor($inv['amount_credited']));
                $reduce = min($amt, $due); $excess = $amt - $reduce;
            }
            $no = NumberSequence::next('credit_note', date('Y'));
            $uid = Auth::id();
            $adj = Database::insert('adjustments', ['adjustment_no' => $no, 'customer_id' => $customerId, 'invoice_id' => $invoiceId, 'adjustment_type' => 'credit_note', 'amount' => Money::fromMinor($amt), 'reason' => mb_substr(trim($reason), 0, 255), 'created_by' => $uid]);
            $lines = [['account' => Accounts::CONTRA_REVENUE, 'debit' => Money::fromMinor($amt), 'memo' => "Credit note $no"]];
            if ($reduce > 0) { $lines[] = ['account' => Accounts::RECEIVABLE, 'credit' => Money::fromMinor($reduce), 'customer_id' => $customerId, 'memo' => "Credit note $no"]; }
            if ($excess > 0) { $lines[] = ['account' => Accounts::ADVANCE, 'credit' => Money::fromMinor($excess), 'customer_id' => $customerId, 'memo' => "Credit note $no"]; }
            $jid = LedgerService::post(['date' => date('Y-m-d'), 'description' => "Credit note $no", 'source_type' => 'adjustment', 'source_id' => $adj, 'source_event' => 'credit_note', 'lines' => $lines]);
            Database::update('adjustments', ['journal_entry_id' => $jid], 'id = ?', [$adj]);
            if ($inv) {
                Database::update('invoices', ['amount_credited' => Money::fromMinor(Money::toMinor($inv['amount_credited']) + $amt), 'amount_paid' => Money::fromMinor(Money::toMinor($inv['amount_paid']) - $excess)], 'id = ?', [$invoiceId]);
                if ($excess > 0) { // cash that no longer pays this invoice becomes the customer's advance
                    Database::insert('advance_applications', ['customer_id' => $customerId, 'invoice_id' => $invoiceId, 'amount' => '-' . Money::fromMinor($excess), 'reason' => 'credit_note_excess', 'journal_entry_id' => $jid, 'created_by' => $uid]);
                }
                InvoiceService::refreshStatus((int) $invoiceId);
            }
            if ($excess > 0) { WalletService::credit($customerId, Money::fromMinor($excess), 'credit_note', 'adjustment', $adj); }
            AuditService::log('adjustment.credit_note', 'adjustment', $adj, null, ['no' => $no, 'customer_id' => $customerId, 'invoice_id' => $invoiceId, 'amount' => Money::fromMinor($amt), 'to_advance' => Money::fromMinor($excess), 'reason' => $reason]);
            AdvanceService::applyToOpenInvoices($customerId);
            return $adj;
        });
        DunningService::reactivateIfClear($customerId);
        return (int) $adjId;
    }

    /** Adds a charge. Implemented as a supplementary invoice so it can be collected like any other. @return int adjustment id */
    public static function debitNote(int $customerId, string $amount, string $description, ?string $dueDate = null): int
    {
        if (Money::toMinor($amount) <= 0) { throw new \DomainException(__('billing.bad_amount')); }
        if (trim($description) === '') { throw new \DomainException(__('billing.reason_required')); }
        return (int) Database::transaction(function () use ($customerId, $amount, $description, $dueDate) {
            $invId = InvoiceService::create(['customer_id' => $customerId, 'items' => [['type' => 'other', 'description' => 'Debit note: ' . trim($description), 'quantity' => 1, 'unit_price' => $amount]], 'due_date' => $dueDate ?: null, 'tax_percent' => '0']);
            $inv = Database::one('SELECT journal_entry_id FROM invoices WHERE id = ?', [$invId]);
            $no = NumberSequence::next('debit_note', date('Y'));
            $adj = Database::insert('adjustments', ['adjustment_no' => $no, 'customer_id' => $customerId, 'invoice_id' => $invId, 'adjustment_type' => 'debit_note', 'amount' => Money::fromMinor(Money::toMinor($amount)), 'reason' => mb_substr(trim($description), 0, 255), 'journal_entry_id' => $inv['journal_entry_id'], 'created_by' => Auth::id()]);
            AuditService::log('adjustment.debit_note', 'adjustment', $adj, null, ['no' => $no, 'customer_id' => $customerId, 'invoice_id' => $invId, 'amount' => $amount]);
            return $adj;
        });
    }
}
