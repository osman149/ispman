<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Response, Session, View};
use App\Models\Customer;
use App\Services\{AuditService, InvoiceService, PdfService};
use App\Support\{FormToken, Money, Paginator, Scope};

final class InvoiceController extends Controller
{
    private function filters(): array { return array_intersect_key($_GET, array_flip(['q', 'status', 'from', 'to', 'mode', 'customer_id'])); }

    private function where(array $f, array &$p): string
    {
        $w = [Scope::customers('cu', $p)];
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w[] = '(i.invoice_no LIKE ? OR cu.full_name LIKE ? OR cu.customer_code LIKE ? OR cu.phone LIKE ?)';
            array_push($p, $like, $like, $like, $like);
        }
        if (($f['status'] ?? '') === 'open') { $w[] = "i.status IN ('issued','partially_paid','overdue')"; }
        elseif (in_array($f['status'] ?? '', ['issued', 'partially_paid', 'paid', 'overdue', 'void'], true)) { $w[] = 'i.status = ?'; $p[] = $f['status']; }
        if (($f['from'] ?? '') !== '') { $w[] = 'i.issue_date >= ?'; $p[] = $f['from']; }
        if (($f['to'] ?? '') !== '') { $w[] = 'i.issue_date <= ?'; $p[] = $f['to']; }
        if (in_array($f['mode'] ?? '', ['fixed_monthly', 'calendar', 'anniversary'], true)) { $w[] = 'i.billing_mode = ?'; $p[] = $f['mode']; }
        if (($f['customer_id'] ?? '') !== '') { $w[] = 'i.customer_id = ?'; $p[] = (int) $f['customer_id']; }
        return implode(' AND ', $w);
    }

    public function index(): void
    {
        $f = $this->filters(); $p = []; $w = $this->where($f, $p);
        $result = Paginator::run('i.*, cu.full_name, cu.customer_code, (i.total - i.amount_paid - i.amount_credited) AS due', "invoices i JOIN customers cu ON cu.id = i.customer_id WHERE $w", $p, 'i.id DESC', $this->page());
        $tot = Database::one("SELECT COALESCE(SUM(i.total),0) t, COALESCE(SUM(IF(i.status='void',0,i.total - i.amount_paid - i.amount_credited)),0) d FROM invoices i JOIN customers cu ON cu.id = i.customer_id WHERE $w", $p);
        $data = ['title' => __('nav.invoices'), 'result' => $result, 'filters' => $f, 'totals' => $tot];
        if ($this->request->isAjax()) { echo View::partial('invoices/_table', $data); return; }
        $this->view('invoices/index', $data);
    }

    public function create(): void
    {
        $cid = (int) $this->request->query('customer_id', 0);
        $this->view('invoices/form', ['title' => __('invoices.new'), 'customer' => $cid ? Customer::find($cid) : null, 'token' => FormToken::issue(), 'taxPct' => \App\Services\SettingsService::get('billing.tax_percent', '0')]);
    }

    public function store(): void
    {
        $in = $this->request->post();
        $cid = (int) ($in['customer_id'] ?? 0);
        $back = '/invoices/create' . ($cid ? "?customer_id=$cid" : '');
        $customer = Customer::find($cid);
        $errors = [];
        if (!$customer) { $errors['customer_id'] = __('validation.required'); }
        $items = [];
        foreach ((array) ($in['desc'] ?? []) as $n => $d) {
            if (trim((string) $d) === '' && trim((string) ($in['price'][$n] ?? '')) === '') { continue; }
            $items[] = ['type' => in_array($in['type'][$n] ?? '', ['installation', 'equipment', 'late_fee', 'other'], true) ? $in['type'][$n] : 'other', 'description' => $d, 'quantity' => $in['qty'][$n] ?? 1, 'unit_price' => $in['price'][$n] ?? '0'];
        }
        if (!$items) { $errors['items'] = __('billing.no_items'); }
        if (($in['due_date'] ?? '') !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['due_date'])) { $errors['due_date'] = __('validation.date'); }
        if (($in['discount'] ?? '') !== '' && !is_numeric($in['discount'])) { $errors['discount'] = __('validation.numeric'); }
        if ($errors) { Session::flashInput($in, $errors); Session::flash('danger', __('errors.fix_form')); $this->redirect($back); }
        if (!FormToken::claim($in['token'] ?? null)) { Session::flash('warning', __('billing.already_submitted')); $this->redirect('/invoices'); }
        try {
            $id = InvoiceService::create(['customer_id' => $cid, 'items' => $items, 'discount' => ($in['discount'] ?? '') ?: '0', 'due_date' => ($in['due_date'] ?? '') ?: null]);
        } catch (\DomainException $e) {
            Session::flashInput($in, []); Session::flash('danger', $e->getMessage()); $this->redirect($back);
        }
        Session::flash('success', __('invoices.created'));
        $this->redirect("/invoices/$id");
    }

    public function show(int $id): void
    {
        $inv = $this->mustFind($id);
        $this->view('invoices/show', $this->details($inv) + ['title' => $inv['invoice_no']]);
    }

    public function pdf(int $id): void
    {
        $inv = $this->mustFind($id);
        AuditService::log('invoice.pdf', 'invoice', $id);
        PdfService::stream(PdfService::render('pdf/invoice', $this->details($inv)), $inv['invoice_no'] . '.pdf');
    }

    public function void(int $id): void
    {
        $this->mustFind($id);
        try { InvoiceService::void($id, trim((string) $this->request->input('reason', ''))); Session::flash('success', __('invoices.voided')); }
        catch (\DomainException $e) { Session::flash('danger', $e->getMessage()); }
        $this->redirect("/invoices/$id");
    }

    private function details(array $inv): array
    {
        $id = (int) $inv['id'];
        return [
            'invoice' => $inv, 'customer' => Customer::find((int) $inv['customer_id']),
            'items' => Database::all('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id', [$id]),
            'payments' => Database::all("SELECT p.id, p.receipt_no, p.method, p.received_at, p.status, a.amount FROM payment_allocations a JOIN payments p ON p.id = a.payment_id WHERE a.invoice_id = ? ORDER BY a.id", [$id]),
            'credits' => Database::all('SELECT * FROM adjustments WHERE invoice_id = ? ORDER BY id', [$id]),
            'advances' => Database::all('SELECT * FROM advance_applications WHERE invoice_id = ? ORDER BY id', [$id]),
        ];
    }

    private function mustFind(int $id): array
    {
        $p = [$id]; $scope = Scope::customers('cu', $p);
        return Database::one("SELECT i.* FROM invoices i JOIN customers cu ON cu.id = i.customer_id WHERE i.id = ? AND $scope", $p) ?? Response::abort(404);
    }
}
