<?php
declare(strict_types=1);
namespace App\Controllers\Portal;

use App\Core\{Controller, Database, Session};

final class DashboardController extends Controller
{
    private function requireAuth(): ?array
    {
        $c = Session::get('portal_customer');
        if (!$c) {
            $this->redirect('/portal/login');
        }
        return $c;
    }

    public function index(): void
    {
        $c = $this->requireAuth();
        if ((string) ($c['status'] ?? '') === 'suspended') {
            $this->redirect('/portal/captive');
        }

        $cid = (int) $c['id'];

        $conn = Database::one(
            'SELECT co.*, pk.name AS package_name, pk.download_kbps, pk.upload_kbps, pk.price AS package_price,
                    rt.name AS router_name
             FROM connections co
             JOIN packages pk ON pk.id = co.package_id
             LEFT JOIN routers rt ON rt.id = co.router_id
             WHERE co.customer_id = ?
             ORDER BY co.id DESC LIMIT 1',
            [$cid]
        );

        $wallet = Database::one('SELECT advance_balance FROM customer_wallets WHERE customer_id = ?', [$cid]);

        $invoices = Database::all(
            'SELECT invoice_no, issue_date, due_date, total, amount_paid, amount_credited, status
             FROM invoices
             WHERE customer_id = ?
             ORDER BY issue_date DESC LIMIT 6',
            [$cid]
        );

        $payments = Database::all(
            'SELECT receipt_no, received_at, amount, method, status
             FROM payments
             WHERE customer_id = ? AND status = ?'
            . ' ORDER BY received_at DESC LIMIT 6',
            [$cid, 'completed']
        );

        $tickets = Database::all(
            'SELECT ticket_no, subject, category, priority, status, created_at
             FROM tickets
             WHERE customer_id = ?
             ORDER BY created_at DESC LIMIT 5',
            [$cid]
        );

        $outstanding = (string) Database::value(
            "SELECT COALESCE(SUM(total - amount_paid - amount_credited),0) FROM invoices
             WHERE customer_id = ? AND status IN ('issued','partially_paid','overdue')",
            [$cid]
        );

        $overdue = (string) Database::value(
            "SELECT COUNT(*) FROM invoices WHERE customer_id = ? AND status = 'overdue'",
            [$cid]
        );

        $this->view('portal/dashboard/index', [
            'title'         => __('portal.dashboard'),
            'customer'      => $c,
            'conn'          => $conn,
            'wallet'        => $wallet,
            'invoices'      => $invoices,
            'payments'      => $payments,
            'tickets'       => $tickets,
            'outstanding'   => $outstanding,
            'overdue_count' => (int) $overdue,
        ], 'layouts/portal');
    }

    public function profile(): void
    {
        $c = $this->requireAuth();
        $cid = (int) $c['id'];

        $customer = Database::one(
            'SELECT c.*, a.name AS area_name FROM customers c LEFT JOIN areas a ON a.id = c.area_id WHERE c.id = ?',
            [$cid]
        );

        $docs = Database::all(
            'SELECT id, doc_type, file_name, created_at FROM customer_documents WHERE customer_id = ? ORDER BY created_at DESC',
            [$cid]
        );

        $this->view('portal/profile/index', [
            'title'    => __('portal.profile'),
            'customer' => $customer,
            'docs'     => $docs,
        ], 'layouts/portal');
    }

    public function tickets(): void
    {
        $c = $this->requireAuth();
        $cid = (int) $c['id'];

        $list = Database::all(
            'SELECT t.*, u.name AS assigned_name
             FROM tickets t
             LEFT JOIN users u ON u.id = t.assigned_to
             WHERE t.customer_id = ?
             ORDER BY t.created_at DESC',
            [$cid]
        );

        $this->view('portal/tickets/index', [
            'title'  => __('portal.tickets'),
            'tickets' => $list,
        ], 'layouts/portal');
    }

    public function ticketsCreate(): void
    {
        $c = $this->requireAuth();
        $this->view('portal/tickets/create', [
            'title' => __('portal.new_ticket'),
        ], 'layouts/portal');
    }

    public function ticketsStore(): void
    {
        if (!\App\Core\Csrf::verify(new \App\Core\Request())) {
            $this->portalJson(['ok' => false, 'error' => __('errors.csrf')], 419);
        }

        $c = $this->requireAuth();
        $cid = (int) $c['id'];

        $subject = trim((string) ($this->request->post('subject', '')));
        $category = (string) ($this->request->post('category', 'other'));
        $priority = (string) ($this->request->post('priority', 'normal'));
        $description = trim((string) ($this->request->post('description', '')));

        $errors = [];
        if ($subject === '') { $errors['subject'] = __('validation.required'); }
        if ($description === '') { $errors['description'] = __('validation.required'); }

        if ($errors) { $this->portalJson(['ok' => false, 'errors' => $errors]); }

        try {
            $ticketNo = \App\Services\NumberSequence::next('ticket');
            $id = Database::insert('tickets', [
                'ticket_no'   => $ticketNo,
                'customer_id' => $cid,
                'subject'     => $subject,
                'category'    => $category,
                'priority'    => $priority,
                'status'      => 'open',
                'opened_via'  => 'portal',
                'created_by'  => $cid,
            ]);

            Database::insert('ticket_replies', [
                'ticket_id'  => $id,
                'user_id'    => $cid,
                'body'       => $description,
                'is_staff'   => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $this->portalJson(['ok' => true, 'message' => __('portal.ticket_created', ['no' => $ticketNo]), 'redirect' => url('/portal/tickets')]);
        } catch (\Throwable $e) {
            $this->portalJson(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    private function portalJson(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
