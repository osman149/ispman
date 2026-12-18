<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Response};
use App\Models\Customer;
use App\Services\{AuditService, InvoiceService, PdfService, StatementService, WalletService};

final class StatementController extends Controller
{
    public function show(int $id): void { $this->view('statements/show', $this->data($id) + ['title' => __('statement.title')]); }

    public function pdf(int $id): void
    {
        AuditService::log('statement.pdf', 'customer', $id);
        PdfService::stream(PdfService::render('pdf/statement', $this->data($id)), "statement-$id.pdf");
    }

    private function data(int $id): array
    {
        $c = Customer::find($id) ?? Response::abort(404);
        $ok = fn($d, $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) ? $d : $def;
        $from = $ok($this->request->query('from'), date('Y-m-01', strtotime('-2 months')));
        $to = $ok($this->request->query('to'), date('Y-m-d'));
        return ['customer' => $c, 'from' => $from, 'to' => $to, 'stmt' => StatementService::forCustomer($id, $from, $to), 'advance' => WalletService::balance($id), 'outstanding' => InvoiceService::outstanding($id)];
    }
}
