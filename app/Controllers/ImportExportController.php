<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response, Session};
use App\Services\AuditService;

final class ImportExportController extends Controller
{
    /** Import/export center landing page. */
    public function index(): void
    {
        $this->view('importexport/index', [
            'title' => __('importexport.center'),
        ], 'layouts/main');
    }

    // ── Customer Export ────────────────────────────────────────────

    public function customerExport(): void
    {
        $f = $this->filters();
        $rows = Database::all(
            "SELECT c.*, a.name AS area_name, p.name AS package_name, p.price AS package_price,
                    r.name AS router_name, cu.username
             FROM customers c
             LEFT JOIN areas a ON a.id = c.area_id
             LEFT JOIN packages p ON p.id = c.package_id
             LEFT JOIN connections cu ON cu.customer_id = c.id
             LEFT JOIN routers r ON r.id = cu.router_id
             WHERE c.deleted_at IS NULL
             $f[where]
             ORDER BY c.id DESC
             LIMIT 50000",
            $f['params']
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="bol-customers-' . date('Ymd-His') . '.csv"');
        header('Cache-Control: private, max-age=0');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Customer ID','Name','Phone','Email','Address','Area','Package','Monthly Price','Username','Router','Status','Billing Mode','Registered']);
        $safe = fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
        foreach ($rows as $r) {
            fputcsv($out, array_map($safe, [
                $r['customer_code'], $r['full_name'], $r['phone'], $r['email'], $r['address'],
                $r['area_name'] ?? '', $r['package_name'] ?? '', $r['package_price'] ?? '',
                $r['username'] ?? '', $r['router_name'] ?? '', $r['status'],
                $r['billing_mode'], $r['registered_at'],
            ]));
        }
        fclose($out);
        AuditService::log('customer.export', 'customer', null, null, ['rows' => count($rows)]);
        exit;
    }

    // ── Customer Import ────────────────────────────────────────────

    public function customerImportForm(): void
    {
        $areas = Database::all('SELECT id, name FROM areas ORDER BY name');
        $packages = Database::all('SELECT id, name FROM packages ORDER BY name');
        $this->view('importexport/customer_import', [
            'title' => __('importexport.import_customers'),
            'areas' => $areas,
            'packages' => $packages,
        ], 'layouts/main');
    }

    public function customerImportStore(): void
    {
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            Session::flash('danger', __('importexport.invalid_file'));
            $this->redirect('/importexport/customers/import');
        }

        $path = $_FILES['file']['tmp_name'];
        $handle = fopen($path, 'r');
        if (!$handle) {
            Session::flash('danger', __('importexport.cannot_read'));
            $this->redirect('/importexport/customers/import');
        }

        $header = fgetcsv($handle);
        if (!$header) { fclose($handle); Session::flash('danger', __('importexport.empty_file')); $this->redirect('/importexport/customers/import'); }

        $header = array_map(fn($h) => trim((string) ($h ?? '')), $header);
        $col = fn(string $name) => array_search($name, $header, true);

        $required = ['customer_id','full_name','phone'];
        foreach ($required as $req) {
            if ($col($req) === false) { fclose($handle); Session::flash('danger', __('importexport.missing_column', ['col' => $req])); $this->redirect('/importexport/customers/import'); }
        }

        $imported = 0; $errors = []; $rowNum = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if (!$row || count(array_filter($row)) === 0) { continue; }

            $cid     = trim((string) ($row[$col('customer_id')] ?? ''));
            $name    = trim((string) ($row[$col('full_name')] ?? ''));
            $phone   = trim((string) ($row[$col('phone')] ?? ''));
            $email   = trim((string) ($row[$col('email')] ?? ''));
            $address = trim((string) ($row[$col('address')] ?? ''));
            $areaId  = trim((string) ($row[$col('area_id')] ?? ''));
            $pkgId   = trim((string) ($row[$col('package_id')] ?? ''));
            $status  = trim((string) ($row[$col('status')] ?? 'active'));
            $billing = trim((string) ($row[$col('billing_mode')] ?? 'calendar'));

            if ($cid === '' || $name === '' || $phone === '') {
                $errors[] = "Row $rowNum: missing required fields"; continue;
            }
            if (!in_array($status, ['active','suspended','disconnected','prospect'], true)) { $status = 'active'; }
            if (!in_array($billing, ['calendar','fixed_monthly','anniversary'], true)) { $billing = 'calendar'; }

            $areaId  = $areaId !== '' ? (int) $areaId : null;
            $pkgId   = $pkgId !== '' ? (int) $pkgId : null;

            // Duplicate check by customer_id
            $exists = Database::value('SELECT COUNT(*) FROM customers WHERE customer_code = ?', [$cid]) > 0;
            if ($exists) { $errors[] = "Row $rowNum: duplicate customer_id $cid"; continue; }

            try {
                Database::insert('customers', [
                    'customer_code'    => $cid,
                    'full_name'        => $name,
                    'phone'            => $phone,
                    'email'            => $email ?: null,
                    'address'          => $address ?: null,
                    'area_id'          => $areaId,
                    'package_id'       => $pkgId,
                    'status'           => $status,
                    'billing_mode'     => $billing,
                    'registered_at'    => date('Y-m-d H:i:s'),
                    'created_at'       => date('Y-m-d H:i:s'),
                ]);
                $imported++;
            } catch (\Throwable $e) {
                $errors[] = "Row $rowNum: " . $e->getMessage();
            }
        }
        fclose($handle);

        AuditService::log('customer.import', 'customer', null, null, ['imported' => $imported, 'errors' => count($errors)]);
        Session::flash('success', __('importexport.imported', ['n' => $imported]));
        if ($errors) { Session::flash('warning', __('importexport.import_errors', ['n' => count($errors)])); }
        $this->redirect('/importexport/customers/import');
    }

    // ── Payment Export ─────────────────────────────────────────────

    public function paymentExport(): void
    {
        $from = $this->request->query('from', date('Y-m-01'));
        $to   = $this->request->query('to', date('Y-m-t'));

        $rows = Database::all(
            "SELECT p.*, c.full_name AS customer_name, c.customer_code
             FROM payments p
             JOIN customers c ON c.id = p.customer_id
             WHERE DATE(p.created_at) BETWEEN ? AND ?
             ORDER BY p.id DESC",
            [$from, $to]
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="bol-payments-' . date('Ymd-His') . '.csv"');
        header('Cache-Control: private, max-age=0');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Receipt No','Customer','Customer Code','Phone','Amount','Method','Status','Received At','Notes']);
        $safe = fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
        foreach ($rows as $r) {
            fputcsv($out, array_map($safe, [
                $r['receipt_no'], $r['customer_name'], $r['customer_code'], $r['phone'] ?? '',
                money_plain($r['amount']), $r['method'], $r['status'], $r['created_at'], $r['notes'] ?? '',
            ]));
        }
        fclose($out);
        AuditService::log('payment.export', 'payment', null, null, ['rows' => count($rows)]);
        exit;
    }

    // ── Payment Import ─────────────────────────────────────────────

    public function paymentImportForm(): void
    {
        $this->view('importexport/payment_import', [
            'title' => __('importexport.import_payments'),
        ], 'layouts/main');
    }

    public function paymentImportStore(): void
    {
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            Session::flash('danger', __('importexport.invalid_file'));
            $this->redirect('/importexport/payments/import');
        }

        $path = $_FILES['file']['tmp_name'];
        $handle = fopen($path, 'r');
        if (!$handle) { Session::flash('danger', __('importexport.cannot_read')); $this->redirect('/importexport/payments/import'); }

        $header = fgetcsv($handle);
        if (!$header) { fclose($handle); Session::flash('danger', __('importexport.empty_file')); $this->redirect('/importexport/payments/import'); }
        $header = array_map(fn($h) => trim((string) ($h ?? '')), $header);
        $col = fn(string $name) => array_search($name, $header, true);

        $required = ['receipt_no','customer_id','amount','method'];
        foreach ($required as $req) {
            if ($col($req) === false) { fclose($handle); Session::flash('danger', __('importexport.missing_column', ['col' => $req])); $this->redirect('/importexport/payments/import'); }
        }

        $imported = 0; $errors = []; $rowNum = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if (!$row || count(array_filter($row)) === 0) { continue; }

            $receipt = trim((string) ($row[$col('receipt_no')] ?? ''));
            $cid     = trim((string) ($row[$col('customer_id')] ?? ''));
            $amount  = trim((string) ($row[$col('amount')] ?? ''));
            $method  = trim((string) ($row[$col('method')] ?? 'cash'));
            $notes   = trim((string) ($row[$col('notes')] ?? ''));
            $date    = trim((string) ($row[$col('received_at')] ?? date('Y-m-d H:i:s')));

            if ($receipt === '' || $cid === '' || $amount === '') { $errors[] = "Row $rowNum: missing required fields"; continue; }
            if (!is_numeric($amount) || (float) $amount <= 0) { $errors[] = "Row $rowNum: invalid amount"; continue; }

            $customerId = Database::value('SELECT id FROM customers WHERE customer_code = ? OR id = ?', [$cid, $cid]);
            if (!$customerId) { $errors[] = "Row $rowNum: customer not found: $cid"; continue; }

            // Duplicate receipt check
            $dup = Database::value('SELECT COUNT(*) FROM payments WHERE receipt_no = ?', [$receipt]) > 0;
            if ($dup) { $errors[] = "Row $rowNum: duplicate receipt $receipt"; continue; }

            try {
                Database::insert('payments', [
                    'receipt_no'   => $receipt,
                    'customer_id'  => (int) $customerId,
                    'amount'       => (float) $amount,
                    'method'       => $method,
                    'status'       => 'completed',
                    'notes'        => $notes ?: null,
                    'created_at'   => $date,
                ]);
                $imported++;
            } catch (\Throwable $e) {
                $errors[] = "Row $rowNum: " . $e->getMessage();
            }
        }
        fclose($handle);

        AuditService::log('payment.import', 'payment', null, null, ['imported' => $imported, 'errors' => count($errors)]);
        Session::flash('success', __('importexport.imported', ['n' => $imported]));
        if ($errors) { Session::flash('warning', __('importexport.import_errors', ['n' => count($errors)])); }
        $this->redirect('/importexport/payments/import');
    }

    private function filters(): array
    {
        $q = trim((string) ($this->request->query('q') ?? ''));
        $status = $this->request->query('status', '');
        $where = []; $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(c.customer_code LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
            $params = array_merge($params, [$like, $like, $like]);
        }
        if ($status !== '') { $where[] = 'c.status = ?'; $params[] = $status; }
        return ['where' => $where ? ('WHERE ' . implode(' AND ', $where)) : '', 'params' => $params];
    }
}
