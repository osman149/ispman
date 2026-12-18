<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Session};
use App\Models\Customer;
use App\Services\RefundService;
use App\Support\{FormToken, Paginator, Scope};

final class RefundController extends Controller
{
    public function index(): void
    {
        $st = in_array($this->request->query('status', ''), ['requested', 'approved', 'paid', 'rejected'], true) ? $this->request->query('status') : '';
        $p = []; $w = [Scope::customers('cu', $p)];
        if ($st) { $w[] = 'r.status = ?'; $p[] = $st; }
        $result = Paginator::run('r.*, cu.full_name, cu.customer_code, ur.name AS requester, ua.name AS approver', 'refunds r JOIN customers cu ON cu.id = r.customer_id LEFT JOIN users ur ON ur.id = r.requested_by LEFT JOIN users ua ON ua.id = r.approved_by WHERE ' . implode(' AND ', $w), $p, 'r.id DESC', $this->page());
        $this->view('refunds/index', ['title' => __('nav.refunds'), 'result' => $result, 'status' => $st]);
    }

    public function create(): void
    {
        $cid = (int) $this->request->query('customer_id', 0);
        $c = $cid ? Customer::find($cid) : null;
        $this->view('refunds/form', ['title' => __('refunds.new'), 'customer' => $c, 'available' => $c ? RefundService::available($cid) : '0.00', 'token' => FormToken::issue()]);
    }

    public function store(): void
    {
        $in = $this->request->post(); $cid = (int) ($in['customer_id'] ?? 0); $back = '/refunds/create' . ($cid ? "?customer_id=$cid" : '');
        Customer::find($cid) ?? $this->redirect('/refunds/create');
        if (!FormToken::claim($in['token'] ?? null)) { Session::flash('warning', __('billing.already_submitted')); $this->redirect('/refunds'); }
        try { RefundService::request($cid, (string) ($in['amount'] ?? ''), (string) ($in['method'] ?? ''), (string) ($in['reason'] ?? '')); }
        catch (\DomainException $e) { Session::flashInput($in, []); Session::flash('danger', $e->getMessage()); $this->redirect($back); }
        Session::flash('success', __('refunds.requested'));
        $this->redirect('/refunds');
    }

    public function approve(int $id): void { $this->act(fn() => RefundService::approve($id), 'refunds.approved'); }
    public function reject(int $id): void { $this->act(fn() => RefundService::reject($id, trim((string) $this->request->input('reason', ''))), 'refunds.rejected_msg'); }
    public function pay(int $id): void { $this->act(fn() => RefundService::pay($id, trim((string) $this->request->input('reference', '')) ?: null), 'refunds.paid_msg'); }

    private function act(callable $fn, string $okKey): never
    {
        try { $fn(); Session::flash('success', __($okKey)); } catch (\DomainException $e) { Session::flash('danger', $e->getMessage()); }
        $this->redirect('/refunds');
    }
}
