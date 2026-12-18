<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Session, View};
use App\Models\Customer;
use App\Services\{AdjustmentService, InvoiceService};
use App\Support\{FormToken, Paginator, Scope};

final class AdjustmentController extends Controller
{
    public function index(): void
    {
        $type = in_array($this->request->query('type', ''), ['credit_note', 'debit_note'], true) ? $this->request->query('type') : '';
        $p = []; $w = [Scope::customers('cu', $p)];
        if ($type) { $w[] = 'a.adjustment_type = ?'; $p[] = $type; }
        $result = Paginator::run('a.*, cu.full_name, cu.customer_code, i.invoice_no, u.name AS by_name', 'adjustments a JOIN customers cu ON cu.id = a.customer_id LEFT JOIN invoices i ON i.id = a.invoice_id LEFT JOIN users u ON u.id = a.created_by WHERE ' . implode(' AND ', $w), $p, 'a.id DESC', $this->page());
        $this->view('adjustments/index', ['title' => __('nav.adjustments'), 'result' => $result, 'type' => $type]);
    }

    public function create(): void
    {
        $cid = (int) $this->request->query('customer_id', 0);
        $type = ($this->request->query('type') === 'debit_note') ? 'debit_note' : 'credit_note';
        $customer = $cid ? Customer::find($cid) : null;
        $invoices = $customer ? Database::all("SELECT id, invoice_no, total, amount_paid, amount_credited, status FROM invoices WHERE customer_id = ? AND status <> 'void' ORDER BY id DESC LIMIT 50", [$cid]) : [];
        $this->view('adjustments/form', ['title' => __($type === 'debit_note' ? 'adj.new_debit' : 'adj.new_credit'), 'type' => $type, 'customer' => $customer, 'invoices' => $invoices, 'invoiceId' => (int) $this->request->query('invoice_id', 0), 'token' => FormToken::issue()]);
    }

    public function store(): void
    {
        $in = $this->request->post();
        $cid = (int) ($in['customer_id'] ?? 0); $type = ($in['type'] ?? '') === 'debit_note' ? 'debit_note' : 'credit_note';
        $back = "/adjustments/create?type=$type" . ($cid ? "&customer_id=$cid" : '');
        $fail = function (string $m) use ($in, $back): never { Session::flashInput($in, []); Session::flash('danger', $m); $this->redirect($back); };
        Customer::find($cid) ?? $fail(__('validation.required'));
        if (!FormToken::claim($in['token'] ?? null)) { Session::flash('warning', __('billing.already_submitted')); $this->redirect('/adjustments'); }
        try {
            if ($type === 'credit_note') { AdjustmentService::creditNote($cid, ($in['invoice_id'] ?? '') !== '' ? (int) $in['invoice_id'] : null, (string) ($in['amount'] ?? ''), (string) ($in['reason'] ?? '')); }
            else { AdjustmentService::debitNote($cid, (string) ($in['amount'] ?? ''), (string) ($in['reason'] ?? ''), ($in['due_date'] ?? '') ?: null); }
        } catch (\DomainException $e) { $fail($e->getMessage()); }
        Session::flash('success', __('adj.saved'));
        $this->redirect('/adjustments');
    }
}
