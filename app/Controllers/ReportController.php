<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response, Session};
use App\Services\{PdfService, NumberSequence};
use App\Support\Money;

final class ReportController extends Controller
{
    /** Reports dashboard / center listing. */
    public function index(): void
    {
        $this->view('reports/index', [
            'title' => __('reports.center'),
        ], 'layouts/main');
    }

    /** Revenue report: invoices issued & collected by date range. */
    public function revenue(): void
    {
        $from = $this->request->query('from', date('Y-m-01'));
        $to   = $this->request->query('to', date('Y-m-t'));
        $export = $this->request->query('export', '');

        $rows = Database::all(
            "SELECT DATE(created_at) AS day,
                    COUNT(*) AS inv_count,
                    COALESCE(SUM(total),0) AS inv_total,
                    COALESCE(SUM(amount_paid),0) AS inv_paid,
                    COALESCE(SUM(total) - SUM(amount_paid) - SUM(amount_credited),0) AS inv_outstanding
             FROM invoices
             WHERE DATE(created_at) BETWEEN ? AND ?
             GROUP BY DATE(created_at)
             ORDER BY day DESC",
            [$from, $to]
        );

        $totals = Database::one(
            "SELECT COUNT(*) AS inv_count,
                    COALESCE(SUM(total),0) AS inv_total,
                    COALESCE(SUM(amount_paid),0) AS inv_paid,
                    COALESCE(SUM(total) - SUM(amount_paid) - SUM(amount_credited),0) AS inv_outstanding
             FROM invoices
             WHERE DATE(created_at) BETWEEN ? AND ?",
            [$from, $to]
        );

        if ($export === 'csv') {
            $this->streamCsv('revenue_' . $from . '_' . $to . '.csv', [
                ['Date','Invoices','Revenue (BDT)','Collected (BDT)','Outstanding (BDT)'],
                ...array_map(fn($r) => [
                    e($r['day']), e($r['inv_count']), money_plain($r['inv_total']),
                    money_plain($r['inv_paid']), money_plain($r['inv_outstanding']),
                ], $rows),
                ['TOTAL', $totals['inv_count'], money_plain($totals['inv_total']), money_plain($totals['inv_paid']), money_plain($totals['inv_outstanding'])],
            ]);
            return;
        }

        if ($export === 'pdf') {
            PdfService::stream(PdfService::render('reports/pdf_revenue', [
                'from' => $from, 'to' => $to, 'rows' => $rows, 'totals' => $totals,
            ]), 'revenue_' . $from . '_' . $to . '.pdf');
            return;
        }

        $this->view('reports/revenue', [
            'title'  => __('reports.revenue'),
            'from'   => $from, 'to' => $to,
            'rows'   => $rows, 'totals' => $totals,
        ], 'layouts/main');
    }

    /** Collections report: payments by date range. */
    public function collections(): void
    {
        $from = $this->request->query('from', date('Y-m-01'));
        $to   = $this->request->query('to', date('Y-m-t'));
        $export = $this->request->query('export', '');

        $rows = Database::all(
            "SELECT DATE(created_at) AS day,
                    COUNT(*) AS pay_count,
                    COALESCE(SUM(amount),0) AS pay_total
             FROM payments
             WHERE DATE(created_at) BETWEEN ? AND ?
             GROUP BY DATE(created_at)
             ORDER BY day DESC",
            [$from, $to]
        );

        $totals = Database::one(
            "SELECT COUNT(*) AS pay_count, COALESCE(SUM(amount),0) AS pay_total
             FROM payments
             WHERE DATE(created_at) BETWEEN ? AND ?",
            [$from, $to]
        );

        if ($export === 'csv') {
            $this->streamCsv('collections_' . $from . '_' . $to . '.csv', [
                ['Date','Payments','Collected (BDT)'],
                ...array_map(fn($r) => [e($r['day']), e($r['pay_count']), money_plain($r['pay_total'])], $rows),
                ['TOTAL', $totals['pay_count'], money_plain($totals['pay_total'])],
            ]);
            return;
        }

        if ($export === 'pdf') {
            PdfService::stream(PdfService::render('reports/pdf_collections', [
                'from' => $from, 'to' => $to, 'rows' => $rows, 'totals' => $totals,
            ]), 'collections_' . $from . '_' . $to . '.pdf');
            return;
        }

        $this->view('reports/collections', [
            'title'  => __('reports.collections'),
            'from'   => $from, 'to' => $to,
            'rows'   => $rows, 'totals' => $totals,
        ], 'layouts/main');
    }

    /** Outstanding / overdue report. */
    public function outstanding(): void
    {
        $asOf = $this->request->query('as_of', date('Y-m-d'));
        $export = $this->request->query('export', '');

        $rows = Database::all(
            "SELECT i.id, i.invoice_no, i.due_date,
                    c.full_name, c.customer_code, c.phone,
                    i.total, i.amount_paid, i.amount_credited,
                    (i.total - i.amount_paid - i.amount_credited) AS outstanding,
                    i.status,
                    DATEDIFF(?, i.due_date) AS days_overdue
             FROM invoices i
             JOIN customers c ON c.id = i.customer_id
             WHERE i.status IN ('issued','partially_paid','overdue')
               AND (i.total - i.amount_paid - i.amount_credited) > 0
             ORDER BY days_overdue DESC, i.due_date ASC",
            [$asOf]
        );

        $totalOutstanding = (float) Database::value(
            "SELECT COALESCE(SUM(total - amount_paid - amount_credited),0)
             FROM invoices
             WHERE status IN ('issued','partially_paid','overdue')
               AND (total - amount_paid - amount_credited) > 0"
        );

        if ($export === 'csv') {
            $this->streamCsv('outstanding_' . $asOf . '.csv', [
                ['Invoice No','Customer','Customer Code','Phone','Due Date','Total (BDT)','Paid (BDT)','Outstanding (BDT)','Days Overdue'],
                ...array_map(fn($r) => [
                    e($r['invoice_no']), e($r['full_name']), e($r['customer_code']), e($r['phone']),
                    e(fmt_date($r['due_date'])), money_plain($r['total']), money_plain($r['amount_paid']),
                    money_plain($r['outstanding']), e($r['days_overdue']),
                ], $rows),
                ['TOTAL','','','','','', '', money_plain($totalOutstanding), ''],
            ]);
            return;
        }

        if ($export === 'pdf') {
            PdfService::stream(PdfService::render('reports/pdf_outstanding', [
                'asOf' => $asOf, 'rows' => $rows, 'totalOutstanding' => $totalOutstanding,
            ]), 'outstanding_' . $asOf . '.pdf');
            return;
        }

        $this->view('reports/outstanding', [
            'title'             => __('reports.outstanding'),
            'asOf'              => $asOf,
            'rows'              => $rows,
            'totalOutstanding'  => $totalOutstanding,
        ], 'layouts/main');
    }

    /** Package performance report. */
    public function packages(): void
    {
        $from = $this->request->query('from', date('Y-m-01'));
        $to   = $this->request->query('to', date('Y-m-t'));

        $rows = Database::all(
            "SELECT p.id, p.name, p.price,
                    COUNT(c.id) AS subscriber_count,
                    COALESCE(SUM(CASE WHEN i.status IN ('issued','partially_paid','overdue')
                         THEN i.total - i.amount_paid - i.amount_credited ELSE 0 END),0) AS outstanding
             FROM packages p
             LEFT JOIN customers c ON c.package_id = p.id AND c.deleted_at IS NULL
             LEFT JOIN invoices i ON i.customer_id = c.id AND DATE(i.created_at) BETWEEN ? AND ?
             GROUP BY p.id, p.name, p.price
             ORDER BY subscriber_count DESC",
            [$from, $to]
        );

        $this->view('reports/packages', [
            'title' => __('reports.packages'),
            'from'  => $from, 'to' => $to,
            'rows'  => $rows,
        ], 'layouts/main');
    }

    /** Customer aging report. */
    public function aging(): void
    {
        $asOf = $this->request->query('as_of', date('Y-m-d'));
        $export = $this->request->query('export', '');

        $rows = Database::all(
            "SELECT c.id, c.customer_code, c.full_name, c.phone,
                    COALESCE(SUM(CASE WHEN i.status IN ('issued','partially_paid','overdue')
                         THEN i.total - i.amount_paid - i.amount_credited ELSE 0 END),0) AS outstanding,
                    COALESCE(SUM(CASE WHEN i.status IN ('issued','partially_paid','overdue')
                         AND DATEDIFF(?, i.due_date) > 0
                         THEN i.total - i.amount_paid - i.amount_credited ELSE 0 END),0) AS overdue
             FROM customers c
             LEFT JOIN invoices i ON i.customer_id = c.id
             WHERE c.deleted_at IS NULL
             GROUP BY c.id, c.customer_code, c.full_name, c.phone
             HAVING outstanding > 0
             ORDER BY overdue DESC, outstanding DESC",
            [$asOf]
        );

        $totalOutstanding = (float) array_sum(array_column($rows, 'outstanding'));
        $totalOverdue     = (float) array_sum(array_column($rows, 'overdue'));

        if ($export === 'csv') {
            $this->streamCsv('aging_' . $asOf . '.csv', [
                ['Customer Code','Customer','Phone','Outstanding (BDT)','Overdue (BDT)'],
                ...array_map(fn($r) => [e($r['customer_code']), e($r['full_name']), e($r['phone']),
                    money_plain($r['outstanding']), money_plain($r['overdue'])], $rows),
                ['TOTAL','','', money_plain($totalOutstanding), money_plain($totalOverdue)],
            ]);
            return;
        }

        if ($export === 'pdf') {
            PdfService::stream(PdfService::render('reports/pdf_aging', [
                'asOf' => $asOf, 'rows' => $rows,
                'totalOutstanding' => $totalOutstanding, 'totalOverdue' => $totalOverdue,
            ]), 'aging_' . $asOf . '.pdf');
            return;
        }

        $this->view('reports/aging', [
            'title'             => __('reports.aging'),
            'asOf'              => $asOf,
            'rows'              => $rows,
            'totalOutstanding'  => $totalOutstanding,
            'totalOverdue'      => $totalOverdue,
        ], 'layouts/main');
    }

    /** Stream CSV download. */
    private function streamCsv(string $filename, array $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0');
        $fp = fopen('php://output', 'w');
        foreach ($rows as $row) { fputcsv($fp, $row); }
        fclose($fp);
        exit;
    }
}
