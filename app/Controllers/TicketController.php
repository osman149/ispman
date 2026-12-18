<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Session, Request};
use App\Services\{NotificationService, NumberSequence};
use App\Support\Paginator;

final class TicketController extends Controller
{
    public function index(): void
    {
        $q      = trim((string) ($this->request->query('q') ?? ''));
        $status = $this->request->query('status', '');
        $priority = $this->request->query('priority', '');
        $assigned = $this->request->query('assigned', '');
        $page   = $this->page();

        $where = []; $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(t.ticket_no LIKE ? OR t.subject LIKE ? OR cu.full_name LIKE ? OR cu.phone LIKE ?)';
            $params = array_merge($params, [$like, $like, $like, $like]);
        }
        if ($status !== '') { $where[] = 't.status = ?'; $params[] = $status; }
        if ($priority !== '') { $where[] = 't.priority = ?'; $params[] = $priority; }
        if ($assigned !== '') { $where[] = 't.assigned_to = ?'; $params[] = (int) $assigned; }

        $select = "t.*, cu.full_name AS customer_name, cu.customer_code, cu.phone AS customer_phone,
                    u.name AS assigned_name";
        $from = "tickets t
            JOIN customers cu ON cu.id = t.customer_id
            LEFT JOIN users u ON u.id = t.assigned_to";
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $result = Paginator::run($select, $from . ' ' . $whereSql, $params, 't.updated_at DESC', $page, 25);

        $staff = Database::all("SELECT u.id, u.name FROM users u WHERE u.is_active = 1 ORDER BY u.name");

        $this->view('tickets/index', [
            'title'     => __('nav.tickets'),
            'tickets'   => $result['rows'],
            'total'     => $result['total'],
            'page'      => $result['page'],
            'pages'     => $result['pages'],
            'q'         => $q,
            'status'    => $status,
            'priority'  => $priority,
            'assigned'  => $assigned,
            'staff'     => $staff,
        ], 'layouts/main');
    }

    public function show(int $id): void
    {
        $ticket = Database::one(
            'SELECT t.*, cu.full_name AS customer_name, cu.customer_code, cu.phone AS customer_phone,
                    u.name AS assigned_name
             FROM tickets t
             JOIN customers cu ON cu.id = t.customer_id
             LEFT JOIN users u ON u.id = t.assigned_to
             WHERE t.id = ?',
            [$id]
        );
        if (!$ticket) {
            $this->redirect('/tickets');
        }

        $replies = Database::all(
            'SELECT tr.*, u.name AS user_name, u.role_id
             FROM ticket_replies tr
             LEFT JOIN users u ON u.id = tr.user_id
             WHERE tr.ticket_id = ?
             ORDER BY tr.created_at ASC',
            [$id]
        );

        $staff = Database::all("SELECT u.id, u.name FROM users u WHERE u.is_active = 1 ORDER BY u.name");

        $this->view('tickets/show', [
            'title'   => 'Ticket #' . $ticket['ticket_no'],
            'ticket'  => $ticket,
            'replies' => $replies,
            'staff'   => $staff,
        ], 'layouts/main');
    }

    public function create(): void
    {
        $customers = Database::all('SELECT id, customer_code, full_name, phone FROM customers WHERE deleted_at IS NULL ORDER BY full_name LIMIT 200');
        $staff = Database::all("SELECT u.id, u.name FROM users u WHERE u.is_active = 1 ORDER BY u.name");
        $this->view('tickets/create', [
            'title'   => __('tickets.new_ticket'),
            'customers' => $customers,
            'staff'   => $staff,
        ], 'layouts/main');
    }

    public function store(): void
    {
        if (!\App\Core\Csrf::verify($this->request)) {
            $this->json(['ok' => false, 'error' => __('errors.csrf')], 419);
        }

        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $subject    = trim((string) ($_POST['subject'] ?? ''));
        $category   = (string) ($_POST['category'] ?? 'other');
        $priority   = (string) ($_POST['priority'] ?? 'normal');
        $assignedTo = (int) ($_POST['assigned_to'] ?? 0);
        $body       = trim((string) ($_POST['body'] ?? ''));

        $errors = [];
        if ($customerId <= 0) { $errors['customer_id'] = __('validation.required'); }
        if ($subject === '') { $errors['subject'] = __('validation.required'); }
        if ($body === '') { $errors['body'] = __('validation.required'); }

        if ($errors) {
            $this->json(['ok' => false, 'errors' => $errors], 422);
        }

        try {
            $ticketNo = NumberSequence::next('ticket');
            $ticketId = Database::insert('tickets', [
                'ticket_no'   => $ticketNo,
                'customer_id' => $customerId,
                'subject'     => $subject,
                'category'    => $category,
                'priority'    => $priority,
                'status'      => 'open',
                'assigned_to' => $assignedTo ?: null,
                'opened_via'  => 'staff',
                'created_by'  => Auth::id(),
            ]);

            Database::insert('ticket_replies', [
                'ticket_id'  => $ticketId,
                'user_id'    => Auth::id(),
                'is_customer' => 0,
                'is_internal' => 0,
                'body'       => $body,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            NotificationService::push(null, __('tickets.new_ticket_notice', ['no' => $ticketNo]),
                $subject, '/tickets/' . $ticketId, 'info');

            $this->json(['ok' => true, 'redirect' => url('/tickets/' . $ticketId)]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    public function reply(int $id): void
    {
        if (!\App\Core\Csrf::verify($this->request)) {
            $this->json(['ok' => false, 'error' => __('errors.csrf')], 419);
        }

        $ticket = Database::one('SELECT id, customer_id FROM tickets WHERE id = ?', [$id]);
        if (!$ticket) {
            $this->json(['ok' => false, 'error' => __('errors.not_found')]);
        }

        $body = trim((string) ($_POST['body'] ?? ''));
        $isInternal = !empty($_POST['is_internal']);
        $newStatus = (string) ($_POST['status'] ?? '');

        if ($body === '') {
            $this->json(['ok' => false, 'error' => __('validation.required')]);
        }

        try {
            Database::transaction(function () use ($id, $body, $isInternal, $newStatus) {
                Database::insert('ticket_replies', [
                    'ticket_id'  => $id,
                    'user_id'    => Auth::id(),
                    'is_customer' => 0,
                    'is_internal' => $isInternal ? 1 : 0,
                    'body'       => $body,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                $updates = ['updated_at' => date('Y-m-d H:i:s')];
                if ($newStatus !== '' && in_array($newStatus, ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'], true)) {
                    $updates['status'] = $newStatus;
                    if ($newStatus === 'closed' || $newStatus === 'resolved') {
                        $updates['closed_at'] = date('Y-m-d H:i:s');
                    } else {
                        $updates['closed_at'] = null;
                    }
                }
                Database::update('tickets', $updates, 'id = ?', [$id]);
            });

            $this->json(['ok' => true, 'redirect' => url('/tickets/' . $id)]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    public function assign(int $id): void
    {
        if (!\App\Core\Csrf::verify($this->request)) {
            $this->json(['ok' => false, 'error' => __('errors.csrf')], 419);
        }

        $assignedTo = (int) ($_POST['assigned_to'] ?? 0);
        Database::update('tickets', ['assigned_to' => $assignedTo ?: null, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);

        $this->json(['ok' => true]);
    }

    public function status(int $id): void
    {
        if (!\App\Core\Csrf::verify($this->request)) {
            $this->json(['ok' => false, 'error' => __('errors.csrf')], 419);
        }

        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['open', 'in_progress', 'waiting_customer', 'resolved', 'closed'], true)) {
            $this->json(['ok' => false, 'error' => __('validation.invalid')]);
        }

        $updates = ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')];
        if ($status === 'resolved' || $status === 'closed') {
            $updates['closed_at'] = date('Y-m-d H:i:s');
        } else {
            $updates['closed_at'] = null;
        }
        Database::update('tickets', $updates, 'id = ?', [$id]);

        $this->json(['ok' => true]);
    }

    private function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
