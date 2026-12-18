<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Crypto, Database, Response, Session, View};
use App\Models\{Customer, Package};
use App\Services\AuditService;
use App\Support\Phone;
use App\Validators\CustomerValidator;

final class CustomerController extends Controller
{
    private function filters(): array
    {
        return array_intersect_key($_GET, array_flip(['q', 'status', 'area_id', 'package_id', 'router_id', 'billing_mode', 'sort', 'dir']));
    }

    private function lookups(): array
    {
        return [
            'areas'    => Database::all('SELECT id, name FROM areas WHERE is_active = 1 ORDER BY name'),
            'packages' => Package::all(true),
            'routers'  => Database::all('SELECT id, name FROM routers WHERE is_active = 1 ORDER BY name'),
        ];
    }

    public function index(): void
    {
        $f = $this->filters();
        $result = Customer::search($f, $this->page());
        $data = ['title' => __('nav.customers'), 'result' => $result, 'filters' => $f] + $this->lookups();
        if ($this->request->isAjax()) {
            echo View::partial('customers/_table', $data);
            return;
        }
        $this->view('customers/index', $data);
    }

    /** AJAX customer picker used by billing forms. */
    public function lookup(): void
    {
        $q = trim((string) $this->request->query('q', ''));
        if (mb_strlen($q) < 2) { $this->json(['ok' => true, 'results' => []]); }
        $out = array_map(fn($c) => ['id' => (int) $c['id'], 'code' => $c['customer_code'], 'name' => $c['full_name'], 'phone' => $c['phone'], 'status' => $c['status']], Customer::search(['q' => $q], 1, 8)['rows']);
        $this->json(['ok' => true, 'results' => $out]);
    }

    public function export(): void
    {
        $rows = Customer::search($this->filters(), 1, 50000)['rows'];
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="bol-customers-' . date('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Customer ID', 'Name', 'Phone', 'Email', 'Address', 'Area', 'Package', 'Monthly price', 'PPPoE/Hotspot user', 'Router', 'Status', 'Billing mode', 'Registered']);
        $safe = fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v; // CSV formula-injection guard
        foreach ($rows as $r) {
            fputcsv($out, array_map($safe, [$r['customer_code'], $r['full_name'], $r['phone'], $r['email'], $r['address'], $r['area_name'], $r['package_name'], $r['package_price'], $r['username'], $r['router_name'], $r['status'], $r['billing_mode'], $r['registered_at']]));
        }
        fclose($out);
        AuditService::log('customer.export', 'customer', null, null, ['rows' => count($rows)]);
        exit;
    }

    public function create(): void
    {
        $this->view('customers/form', ['title' => __('customers.add'), 'customer' => null, 'conn' => null] + $this->lookups());
    }

    public function store(): void
    {
        [$c, $conn, $generated] = $this->collect(null, '/customers/create');
        $id = Customer::create($c, $conn);
        $user = Database::value('SELECT username FROM connections WHERE customer_id = ? LIMIT 1', [$id]);
        Session::flash('success', __('customers.created'));
        if ($generated) { Session::flash('warning', __('customers.generated_password', ['user' => $user, 'pass' => $generated])); }
        $this->redirect("/customers/$id");
    }

    public function show(int $id): void
    {
        $c = $this->mustFind($id);
        $this->view('customers/show', [
            'title'       => $c['full_name'],
            'customer'    => $c,
            'connections' => Customer::connections($id),
            'wallet'      => (string) (Database::value('SELECT advance_balance FROM customer_wallets WHERE customer_id = ?', [$id]) ?? '0.00'),
            'due'         => (string) Database::value("SELECT COALESCE(SUM(total - amount_paid - amount_credited),0) FROM invoices WHERE customer_id = ? AND status IN ('issued','partially_paid','overdue')", [$id]),
            'sessions'    => can('network.view') ? array_column(Database::all('SELECT connection_id, ip_address, mac_address, uptime_seconds, started_at FROM active_sessions WHERE connection_id IN (SELECT id FROM connections WHERE customer_id = ?)', [$id]), null, 'connection_id') : [],
            'invoices'    => can('invoices.view') ? Database::all('SELECT id, invoice_no, issue_date, due_date, total, amount_paid, amount_credited, status FROM invoices WHERE customer_id = ? ORDER BY id DESC LIMIT 6', [$id]) : [],
            'payments'    => can('payments.view') ? Database::all('SELECT id, receipt_no, received_at, method, amount, status FROM payments WHERE customer_id = ? ORDER BY id DESC LIMIT 6', [$id]) : [],
            'history'     => can('audit.view') ? Database::all("SELECT a.action, a.created_at, u.name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE a.entity_type = 'customer' AND a.entity_id = ? ORDER BY a.id DESC LIMIT 10", [(string) $id]) : [],
        ]);
    }

    public function edit(int $id): void
    {
        $c = $this->mustFind($id);
        $conn = Database::one('SELECT * FROM connections WHERE customer_id = ? ORDER BY id LIMIT 1', [$id]);
        $this->view('customers/form', ['title' => __('customers.edit'), 'customer' => $c, 'conn' => $conn] + $this->lookups());
    }

    public function update(int $id): void
    {
        $this->mustFind($id);
        [$c, $conn] = $this->collect($id, "/customers/$id/edit");
        $pw = trim((string) $this->request->input('password', ''));
        Customer::update($id, $c, $conn, $pw !== '' ? $pw : null);
        Session::flash('success', __('customers.updated'));
        $this->redirect("/customers/$id");
    }

    public function status(int $id): void
    {
        $this->mustFind($id);
        $status = (string) $this->request->input('status');
        if (!in_array($status, ['active', 'suspended', 'disconnected'], true)) { Response::abort(422); }
        Customer::setStatus($id, $status);
        Session::flash('success', __('customers.status_changed'));
        $this->redirect("/customers/$id");
    }

    public function destroy(int $id): void
    {
        $this->mustFind($id);
        try {
            Customer::softDelete($id);
            Session::flash('success', __('customers.deleted'));
            $this->redirect('/customers');
        } catch (\DomainException $e) {
            Session::flash('danger', $e->getMessage());
            $this->redirect("/customers/$id");
        }
    }

    /** AJAX: reveal a connection password. Requires customers.edit and is audit-logged. */
    public function revealPassword(int $id, int $connId): void
    {
        $this->mustFind($id);
        $row = Database::one('SELECT id, password_enc FROM connections WHERE id = ? AND customer_id = ?', [$connId, $id]);
        if (!$row) { Response::abort(404); }
        AuditService::log('connection.password_revealed', 'connection', $connId);
        $this->json(['ok' => true, 'password' => Crypto::decrypt($row['password_enc'])]);
    }

    private function mustFind(int $id): array
    {
        return Customer::find($id) ?? Response::abort(404);
    }

    /** @return array{0:array,1:array,2:?string} customer row, connection row, generated password (if any) */
    private function collect(?int $id, string $back): array
    {
        $in = $this->request->post();
        $in['phone'] = Phone::normalize($in['phone'] ?? '') ?? '';
        $in['alt_phone'] = Phone::normalize($in['alt_phone'] ?? '') ?? '';
        $this->validate(CustomerValidator::rules($id), $in, $back);
        $pkg = Package::find((int) $in['package_id']);
        $mode = $in['billing_mode'];
        $nz = fn($k) => ($v = trim((string) ($in[$k] ?? ''))) === '' ? null : $v;
        $c = [
            'full_name' => trim($in['full_name']), 'father_name' => $nz('father_name'), 'phone' => $in['phone'], 'alt_phone' => $nz('alt_phone'),
            'email' => $nz('email'), 'nid_number' => $nz('nid_number'), 'address' => trim($in['address']), 'area_id' => $nz('area_id'),
            'status' => $in['status'], 'billing_mode' => $mode, 'billing_day' => $mode === 'fixed_monthly' ? (int) $in['billing_day'] : null,
            'anniversary_date' => $mode === 'anniversary' ? ($nz('anniversary_date') ?? $in['registered_at']) : null,
            'grace_days' => (int) $in['grace_days'], 'auto_suspend' => !empty($in['auto_suspend']) ? 1 : 0,
            'registered_at' => $in['registered_at'], 'notes' => $nz('notes'),
        ];
        $generated = null;
        $password = trim((string) ($in['password'] ?? ''));
        if (!$id && $password === '') { $password = $generated = substr(strtr(base64_encode(random_bytes(9)), '+/=', 'xyz'), 0, 10); }
        $conn = [
            'package_id' => (int) $in['package_id'], 'router_id' => (int) $in['router_id'], 'auth_type' => $pkg['auth_type'],
            'username' => $nz('username') ?? '', 'static_ip' => $nz('static_ip'), 'mac_address' => $nz('mac_address') ? strtoupper(str_replace('-', ':', $in['mac_address'])) : null,
        ];
        if (!$id) { $conn['password'] = $password; }
        if ($id && $conn['username'] === '') { $conn['username'] = (string) Database::value('SELECT username FROM connections WHERE customer_id = ? LIMIT 1', [$id]); }
        return [$c, $conn, $generated];
    }
}
