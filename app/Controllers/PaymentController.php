<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Response, Session, View};
use App\Models\Customer;
use App\Services\{AuditService, InvoiceService, PaymentService, PdfService, RefundService, WalletService};
use App\Support\{Paginator, Scope};

final class PaymentController extends Controller
{
    public function index(): void
    {
        $f = array_intersect_key($_GET, array_flip(['q', 'method', 'status', 'from', 'to']));
        $p = []; $w = [Scope::customers('cu', $p)];
        if (($f['q'] ?? '') !== '') { $like = '%' . addcslashes($f['q'], '%_\\') . '%'; $w[] = '(p.receipt_no LIKE ? OR cu.full_name LIKE ? OR cu.customer_code LIKE ? OR cu.phone LIKE ? OR p.reference LIKE ? OR p.gateway_txn_id LIKE ?)'; array_push($p, $like, $like, $like, $like, $like, $like); }
        if (in_array($f['method'] ?? '', PaymentService::METHODS, true)) { $w[] = 'p.method = ?'; $p[] = $f['method']; }
        if (in_array($f['status'] ?? '', ['completed', 'reversed'], true)) { $w[] = 'p.status = ?'; $p[] = $f['status']; }
        if (($f['from'] ?? '') !== '') { $w[] = 'p.received_at >= ?'; $p[] = $f['from'] . ' 00:00:00'; }
        if (($f['to'] ?? '') !== '') { $w[] = 'p.received_at <= ?'; $p[] = $f['to'] . ' 23:59:59'; }
        $where = implode(' AND ', $w);
        $result = Paginator::run('p.*, cu.full_name, cu.customer_code, u.name AS collector', "payments p JOIN customers cu ON cu.id = p.customer_id LEFT JOIN users u ON u.id = p.received_by WHERE $where", $p, 'p.id DESC', $this->page());
        $tot = Database::all("SELECT p.method, COUNT(*) n, SUM(p.amount) amt FROM payments p JOIN customers cu ON cu.id = p.customer_id WHERE $where AND p.status = 'completed' GROUP BY p.method", $p);
        $data = ['title' => __('nav.payments'), 'result' => $result, 'filters' => $f, 'totals' => $tot];
        if ($this->request->isAjax()) { echo View::partial('payments/_table', $data); return; }
        $this->view('payments/index', $data);
    }

    public function create(): void
    {
        $cid = (int) $this->request->query('customer_id', 0);
        $this->view('payments/form', ['title' => __('payments.collect'), 'customer' => $cid ? Customer::find($cid) : null, 'idem' => bin2hex(random_bytes(16)), 'preInvoice' => (int) $this->request->query('invoice_id', 0)]);
    }

    /** JSON for the collection form: balances and open invoices. */
    public function customerInfo(int $id): void
    {
        $c = Customer::find($id) ?? Response::abort(404);
        $this->json(['ok' => true, 'customer' => ['id' => $c['id'], 'code' => $c['customer_code'], 'name' => $c['full_name'], 'phone' => $c['phone']],
            'outstanding' => InvoiceService::outstanding($id), 'advance' => WalletService::balance($id),
            'invoices' => Database::all("SELECT id, invoice_no, due_date, status, total, (total - amount_paid - amount_credited) AS due FROM invoices WHERE customer_id = ? AND status IN ('issued','partially_paid','overdue') ORDER BY due_date, id", [$id])]);
    }

    public function store(): void
    {
        $in = $this->request->post();
        $cid = (int) ($in['customer_id'] ?? 0);
        $back = '/payments/create' . ($cid ? "?customer_id=$cid" : '');
        Customer::find($cid) ?? $this->failBack($in, $back, __('validation.required'));
        $receivedAt = null;
        if (($in['received_at'] ?? '') !== '') { $ts = strtotime(str_replace('T', ' ', $in['received_at'])); $receivedAt = $ts ? date('Y-m-d H:i:s', $ts) : null; }
        try {
            $r = PaymentService::collect(['customer_id' => $cid, 'amount' => (string) ($in['amount'] ?? ''), 'method' => (string) ($in['method'] ?? ''), 'idempotency_key' => (string) ($in['idem'] ?? ''),
                'reference' => $in['reference'] ?? null, 'gateway_txn_id' => $in['gateway_txn_id'] ?? null, 'received_at' => $receivedAt, 'invoice_ids' => array_map('intval', (array) ($in['invoice_ids'] ?? [])), 'notes' => $in['notes'] ?? null,
                'reseller_id' => \App\Core\Auth::user()['reseller_id'] ?? null]);
        } catch (\DomainException $e) { $this->failBack($in, $back, $e->getMessage()); }
        Session::flash($r['duplicate'] ? 'warning' : 'success', $r['duplicate'] ? __('payments.duplicate') : __('payments.recorded', ['no' => $r['receipt_no']]));
        $this->redirect('/payments/' . $r['payment_id']);
    }

    public function show(int $id): void
    {
        $this->view('payments/show', $this->details($this->mustFind($id)) + ['title' => __('payments.receipt')]);
    }

    public function pdf(int $id): void
    {
        $p = $this->mustFind($id);
        AuditService::log('payment.pdf', 'payment', $id);
        PdfService::stream(PdfService::render('pdf/receipt', $this->details($p)), $p['receipt_no'] . '.pdf');
    }

    public function reverse(int $id): void
    {
        $this->mustFind($id);
        try { PaymentService::reverse($id, trim((string) $this->request->input('reason', ''))); Session::flash('success', __('payments.reversed')); }
        catch (\DomainException $e) { Session::flash('danger', $e->getMessage()); }
        $this->redirect("/payments/$id");
    }

    private function details(array $p): array
    {
        return ['payment' => $p, 'customer' => Customer::find((int) $p['customer_id']),
            'allocations' => Database::all('SELECT a.*, i.invoice_no FROM payment_allocations a LEFT JOIN invoices i ON i.id = a.invoice_id WHERE a.payment_id = ? ORDER BY a.id', [$p['id']]),
            'collector' => Database::value('SELECT name FROM users WHERE id = ?', [$p['received_by']])];
    }

    private function mustFind(int $id): array
    {
        $p = [$id]; $scope = Scope::customers('cu', $p);
        return Database::one("SELECT p.* FROM payments p JOIN customers cu ON cu.id = p.customer_id WHERE p.id = ? AND $scope", $p) ?? Response::abort(404);
    }

    private function failBack(array $in, string $back, string $msg): never
    {
        Session::flashInput($in, []); Session::flash('danger', $msg); $this->redirect($back);
    }
}
