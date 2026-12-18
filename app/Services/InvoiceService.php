<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\{Auth, Database};
use App\Support\{Accounts, Money};

final class InvoiceService
{
    /**
     * Issues an invoice and posts it to the ledger in one transaction.
     * $spec: customer_id, items[[type, description, quantity, unit_price, period_start?, period_end?]], issue_date, due_date, period_start, period_end,
     *        billing_mode?, connection_id?, billing_run_id?, discount?, tax_percent?, created_by?
     */
    public static function create(array $spec): int
    {
        $customerId = (int) $spec['customer_id'];
        $items = $spec['items'] ?? [];
        if (!$items) { throw new \DomainException(__('billing.no_items')); }
        $issue = $spec['issue_date'] ?? date('Y-m-d');
        $due = $spec['due_date'] ?? date('Y-m-d', strtotime($issue . ' +' . (int) SettingsService::get('billing.due_days', 7) . ' days'));
        foreach ([$issue, $due] as $d) { if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d)) { throw new \DomainException('Invalid date'); } }
        if ($due < $issue) { throw new \DomainException(__('billing.due_before_issue')); }

        return (int) Database::transaction(function () use ($spec, $customerId, $items, $issue, $due) {
            $cust = Database::one('SELECT id, billing_mode FROM customers WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$customerId]);
            if (!$cust) { throw new \DomainException('Customer not found'); }

            // Validate every line and compute the totals in integer paisa.
            $lines = []; $subtotalMinor = 0; $byAccount = [];
            foreach ($items as $it) {
                $desc = trim((string) ($it['description'] ?? ''));
                $qty = (float) ($it['quantity'] ?? 1);
                if ($desc === '' || $qty <= 0 || $qty > 100000) { throw new \DomainException(__('billing.bad_item')); }
                $unit = Money::fromMinor(Money::toMinor((string) $it['unit_price']));
                if (Money::toMinor($unit) <= 0 || Money::toMinor($unit) > 1000000000) { throw new \DomainException(__('billing.bad_item')); }
                $amount = Money::mulQty($unit, $qty);
                $type = $it['type'] ?? 'other';
                $acc = Accounts::forItemType($type);
                $lines[] = ['item_type' => $type, 'description' => mb_substr($desc, 0, 255), 'quantity' => number_format($qty, 2, '.', ''), 'unit_price' => $unit, 'amount' => $amount, 'period_start' => $it['period_start'] ?? null, 'period_end' => $it['period_end'] ?? null];
                $subtotalMinor += Money::toMinor($amount);
                $byAccount[$acc] = ($byAccount[$acc] ?? 0) + Money::toMinor($amount);
            }
            $discountMinor = Money::toMinor((string) ($spec['discount'] ?? '0'));
            if ($discountMinor < 0 || $discountMinor > $subtotalMinor) { throw new \DomainException(__('billing.bad_discount')); }
            $taxPct = (float) ($spec['tax_percent'] ?? SettingsService::get('billing.tax_percent', '0'));
            $baseMinor = $subtotalMinor - $discountMinor;
            $taxMinor = Money::toMinor(Money::prorate(Money::fromMinor($baseMinor), (int) round($taxPct * 100), 10000));
            $totalMinor = $baseMinor + $taxMinor;
            if ($totalMinor <= 0) { throw new \DomainException(__('billing.zero_total')); }

            $prevDue = self::outstanding($customerId);
            $no = NumberSequence::next('invoice', date('Y', strtotime($issue)));
            $uid = $spec['created_by'] ?? Auth::id();
            $id = Database::insert('invoices', [
                'invoice_no' => $no, 'customer_id' => $customerId, 'connection_id' => $spec['connection_id'] ?? null, 'billing_run_id' => $spec['billing_run_id'] ?? null,
                'billing_mode' => $spec['billing_mode'] ?? $cust['billing_mode'], 'period_start' => $spec['period_start'] ?? $issue, 'period_end' => $spec['period_end'] ?? $issue,
                'issue_date' => $issue, 'due_date' => $due, 'subtotal' => Money::fromMinor($subtotalMinor), 'discount_total' => Money::fromMinor($discountMinor),
                'tax_total' => Money::fromMinor($taxMinor), 'total' => Money::fromMinor($totalMinor), 'previous_due_snapshot' => $prevDue, 'status' => 'issued', 'created_by' => $uid,
            ]);
            foreach ($lines as $l) { Database::insert('invoice_items', ['invoice_id' => $id] + $l); }

            $post = [['account' => Accounts::RECEIVABLE, 'debit' => Money::fromMinor($totalMinor), 'customer_id' => $customerId, 'memo' => "Invoice $no"]];
            if ($discountMinor > 0) { $post[] = ['account' => Accounts::CONTRA_REVENUE, 'debit' => Money::fromMinor($discountMinor), 'memo' => "Discount on $no"]; }
            foreach ($byAccount as $acc => $minor) { $post[] = ['account' => (string) $acc, 'credit' => Money::fromMinor($minor), 'memo' => "Revenue $no"]; }
            if ($taxMinor > 0) { $post[] = ['account' => Accounts::TAX, 'credit' => Money::fromMinor($taxMinor), 'memo' => "Tax on $no"]; }
            $jid = LedgerService::post(['date' => $issue, 'description' => "Invoice $no", 'source_type' => 'invoice', 'source_id' => $id, 'source_event' => 'issue', 'lines' => $post, 'created_by' => $uid]);
            Database::update('invoices', ['journal_entry_id' => $jid], 'id = ?', [$id]);
            AuditService::log('invoice.create', 'invoice', $id, null, ['no' => $no, 'customer_id' => $customerId, 'total' => Money::fromMinor($totalMinor)], $uid);

            if (SettingsService::get('billing.auto_apply_advance', '1') === '1') { AdvanceService::applyToInvoice($id); }
            SmsQueue::queue($customerId, 'invoice_issued', ['invoice' => $no, 'amount' => Money::fromMinor($totalMinor), 'due' => $due]);
            return $id;
        });
    }

    public static function outstanding(int $customerId): string
    {
        return (string) Database::value("SELECT COALESCE(SUM(total - amount_paid - amount_credited), 0) FROM invoices WHERE customer_id = ? AND status IN ('issued','partially_paid','overdue')", [$customerId]);
    }

    /** Recomputes status from the amounts. Call inside the transaction that changed them (row is locked there). */
    public static function refreshStatus(int $invoiceId): string
    {
        $i = Database::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
        if (!$i) { throw new \DomainException('Invoice not found'); }
        $total = Money::toMinor($i['total']); $paid = Money::toMinor($i['amount_paid']); $cred = Money::toMinor($i['amount_credited']);
        if ($paid < 0 || $cred < 0 || $paid + $cred > $total) { throw new \DomainException("Invoice {$i['invoice_no']} amounts out of range"); }
        if ($i['status'] === 'void') { return 'void'; }
        $due = $total - $paid - $cred;
        $status = $cred >= $total ? 'void' : ($due === 0 ? 'paid' : ($i['due_date'] < date('Y-m-d') ? 'overdue' : ($paid > 0 ? 'partially_paid' : 'issued')));
        if ($status !== $i['status']) { Database::update('invoices', ['status' => $status], 'id = ?', [$invoiceId]); }
        return $status;
    }

    /** Cancels an erroneous invoice that has no cash settlements. Reverses its ledger entry. The period is NOT re-billed automatically. */
    public static function void(int $invoiceId, string $reason): void
    {
        if (trim($reason) === '') { throw new \DomainException(__('billing.reason_required')); }
        Database::transaction(function () use ($invoiceId, $reason) {
            $i = Database::one('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
            if (!$i || $i['status'] === 'void') { throw new \DomainException(__('billing.already_void')); }
            AdvanceService::unapplyAll($invoiceId);
            $i = Database::one('SELECT * FROM invoices WHERE id = ?', [$invoiceId]);
            if (Money::toMinor($i['amount_paid']) > 0 || Money::toMinor($i['amount_credited']) > 0) { throw new \DomainException(__('billing.void_has_payments')); }
            LedgerService::reverse((int) $i['journal_entry_id'], "Void {$i['invoice_no']}: $reason");
            Database::update('invoices', ['status' => 'void'], 'id = ?', [$invoiceId]);
            AuditService::log('invoice.void', 'invoice', $invoiceId, ['status' => $i['status']], ['status' => 'void', 'reason' => $reason]);
        });
    }
}
