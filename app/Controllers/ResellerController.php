<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response, Session};
use App\Services\{AuditService, ResellerService, SettingsService};
use App\Support\Paginator;

/** Admin partner management and the reseller's own read-only wallet view. */
final class ResellerController extends Controller
{
    public function index(): void
    {
        $q = trim((string) $this->request->query('q', ''));
        $active = (string) $this->request->query('active', '');
        $where = []; $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(reseller_code LIKE ? OR name LIKE ? OR phone LIKE ? OR email LIKE ?)';
            $params = array_merge($params, [$like, $like, $like, $like]);
        }
        if (in_array($active, ['0', '1'], true)) { $where[] = 'is_active = ?'; $params[] = (int) $active; }
        $sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $result = Paginator::run('*', 'resellers ' . $sqlWhere, $params, 'name ASC', $this->page());
        $totals = Database::one('SELECT COUNT(*) partners, COALESCE(SUM(wallet_balance),0) wallets, COALESCE(SUM(credit_limit),0) limits FROM resellers');

        $this->view('resellers/index', [
            'title' => __('nav.resellers'), 'items' => $result['rows'], 'total' => $result['total'],
            'page' => $result['page'], 'pages' => $result['pages'], 'q' => $q, 'active' => $active, 'totals' => $totals,
        ], 'layouts/main');
    }

    public function create(): void
    {
        $this->view('resellers/form', [
            'title' => __('resellers.add'), 'r' => null,
            'defaultCommission' => (string) SettingsService::get('resellers.default_commission', '0.00'),
        ], 'layouts/main');
    }

    public function store(): void
    {
        $d = $this->collect(null);
        $id = Database::transaction(function () use ($d) {
            $id = Database::insert('resellers', $d);
            AuditService::log('reseller.create', 'reseller', $id, null, $d);
            return $id;
        });
        Session::flash('success', __('resellers.saved'));
        $this->redirect('/resellers/' . $id);
    }

    public function show(int $id): void
    {
        $r = $this->mustFind($id);
        $movements = ResellerService::movements($id, 1);
        $this->view('resellers/show', [
            'title' => $r['name'], 'r' => $r, 'summary' => ResellerService::summary($id),
            'movements' => $movements['rows'],
            'users' => Database::all('SELECT id, name, username FROM users WHERE reseller_id = ? ORDER BY name', [$id]),
        ], 'layouts/main');
    }

    public function edit(int $id): void
    {
        $this->view('resellers/form', ['title' => __('resellers.edit'), 'r' => $this->mustFind($id)], 'layouts/main');
    }

    public function update(int $id): void
    {
        $old = $this->mustFind($id);
        $d = $this->collect($id);
        Database::transaction(function () use ($id, $d, $old) {
            Database::update('resellers', $d, 'id = ?', [$id]);
            AuditService::log('reseller.update', 'reseller', $id, $old, $d);
        });
        Session::flash('success', __('resellers.saved'));
        $this->redirect('/resellers/' . $id);
    }

    public function toggle(int $id): void
    {
        $r = $this->mustFind($id);
        Database::execute('UPDATE resellers SET is_active = 1 - is_active WHERE id = ?', [$id]);
        AuditService::log('reseller.toggle', 'reseller', $id, ['is_active' => $r['is_active']]);
        Session::flash('success', __('resellers.status_changed'));
        $this->redirect('/resellers');
    }

    public function wallet(int $id): void
    {
        $r = $this->mustFind($id);
        $m = ResellerService::movements($id, $this->page());
        $this->view('resellers/wallet', [
            'title' => __('resellers.wallet') . ' — ' . $r['name'], 'r' => $r,
            'rows' => $m['rows'], 'total' => $m['total'], 'page' => $m['page'], 'pages' => $m['pages'],
        ], 'layouts/main');
    }

    public function statement(int $id): void
    {
        $r = $this->mustFind($id);
        $m = ResellerService::movements($id, $this->page());
        $this->view('resellers/statement', [
            'title' => __('resellers.statement') . ' — ' . $r['name'], 'r' => $r,
            'rows' => $m['rows'], 'total' => $m['total'], 'page' => $m['page'], 'pages' => $m['pages'],
            'summary' => ResellerService::summary($id),
        ], 'layouts/main');
    }

    public function topup(int $id): void
    {
        $this->mustFind($id);
        $in = $this->request->post();
        $in = $this->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:cash,bank,bkash,nagad,rocket',
            'reference' => 'nullable|max:100',
        ], $in, "/resellers/$id/wallet");
        try {
            ResellerService::topup($id, (string) $in['amount'], (string) $in['method'], $in['reference'] ?? null);
            Session::flash('success', __('resellers.topup_saved'));
        } catch (\DomainException $e) { Session::flash('danger', $e->getMessage()); }
        $this->redirect("/resellers/$id/wallet");
    }

    public function commission(int $id): void
    {
        $this->mustFind($id);
        $in = $this->request->post();
        $in = $this->validate([
            'amount' => 'required|numeric|min:0.01',
            'reference' => 'nullable|max:100',
        ], $in, "/resellers/$id/wallet");
        try {
            ResellerService::payCommission($id, (string) $in['amount'], $in['reference'] ?? null);
            Session::flash('success', __('resellers.commission_saved'));
        } catch (\DomainException $e) { Session::flash('danger', $e->getMessage()); }
        $this->redirect("/resellers/$id/wallet");
    }

    public function adjust(int $id): void
    {
        $this->mustFind($id);
        $in = $this->request->post();
        $in = $this->validate([
            'direction' => 'required|in:credit,debit',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|max:255',
        ], $in, "/resellers/$id/wallet");
        try {
            ResellerService::adjust($id, (string) $in['direction'], (string) $in['amount'], (string) $in['reason']);
            Session::flash('success', __('resellers.adjust_saved'));
        } catch (\DomainException $e) { Session::flash('danger', $e->getMessage()); }
        $this->redirect("/resellers/$id/wallet");
    }

    /** Read-only view for a logged-in reseller user; no admin permission required. */
    public function myWallet(): void
    {
        $rid = (int) (Auth::user()['reseller_id'] ?? 0);
        $r = $rid ? ResellerService::find($rid) : null;
        if (!$r) {
            Session::flash('danger', __('resellers.not_linked'));
            $this->redirect('/');
        }
        $m = ResellerService::movements($rid, $this->page());
        $this->view('resellers/my_wallet', [
            'title' => __('resellers.my_wallet'), 'r' => $r,
            'rows' => $m['rows'], 'total' => $m['total'], 'page' => $m['page'], 'pages' => $m['pages'],
            'summary' => ResellerService::summary($rid),
        ], 'layouts/main');
    }

    private function mustFind(int $id): array
    {
        return ResellerService::find($id) ?? Response::abort(404);
    }

    private function collect(?int $id): array
    {
        $in = $this->request->post();
        $rules = [
            'name' => 'required|max:150',
            'phone' => 'required|phone_bd|max:20',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|max:255',
            'commission_percent' => 'required|numeric|between:0,100',
            'credit_limit' => 'required|numeric|min:0',
            'is_active' => 'required|in:0,1',
        ];
        if ($id === null) { $rules['reseller_code'] = 'nullable|max:30|unique:resellers,reseller_code'; }
        $in = $this->validate($rules, $in, $id === null ? '/resellers/create' : "/resellers/$id/edit");

        $d = [
            'name' => trim((string) $in['name']),
            'phone' => trim((string) $in['phone']),
            'email' => trim((string) ($in['email'] ?? '')) ?: null,
            'address' => trim((string) ($in['address'] ?? '')) ?: null,
            'commission_percent' => number_format((float) $in['commission_percent'], 2, '.', ''),
            'credit_limit' => number_format((float) $in['credit_limit'], 2, '.', ''),
            'is_active' => (int) $in['is_active'],
        ];
        if ($id === null) {
            $d['reseller_code'] = strtoupper(trim((string) ($in['reseller_code'] ?? ''))) ?: ResellerService::nextCode();
        }
        return $d;
    }
}
