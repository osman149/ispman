<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response, Session};
use App\Services\{AuditService, NotificationService, NumberSequence};
use App\Support\Paginator;

final class EmployeeController extends Controller
{
    /** Employee list with optional search and active filter. */
    public function index(): void
    {
        $q      = trim((string) ($this->request->query('q') ?? ''));
        $active = $this->request->query('active', '');
        $page   = $this->page();

        $where = []; $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(e.employee_id LIKE ? OR e.full_name LIKE ? OR e.phone LIKE ? OR e.email LIKE ?)';
            $params = array_merge($params, [$like, $like, $like, $like]);
        }
        if ($active !== '') { $where[] = 'e.is_active = ?'; $params[] = (int) $active; }

        $select = 'e.*, u.name AS user_name';
        $from   = 'employees e LEFT JOIN users u ON u.id = e.user_id';
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $result = Paginator::run($select, $from . ' ' . $whereSql, $params, 'e.full_name ASC', $page, 25);

        $this->view('employees/index', [
            'title'  => __('nav.employees'),
            'items'  => $result['rows'],
            'total'  => $result['total'],
            'page'   => $result['page'],
            'pages'  => $result['pages'],
            'q'      => $q,
            'active' => $active,
        ], 'layouts/main');
    }

    public function create(): void
    {
        $this->view('employees/form', [
            'title' => __('employees.add'),
            'e'     => null,
        ], 'layouts/main');
    }

    public function store(): void
    {
        $d = $this->collect(null);
        $id = Database::transaction(function () use ($d) {
            $id = Database::insert('employees', $d);
            AuditService::log('employee.create', 'employee', $id, null, $d);
            return $id;
        });
        Session::flash('success', __('employees.saved'));
        $this->redirect('/employees');
    }

    public function edit(int $id): void
    {
        $e = $this->mustFind($id);
        $this->view('employees/form', [
            'title' => __('employees.edit'),
            'e'     => $e,
        ], 'layouts/main');
    }

    public function update(int $id): void
    {
        $old = $this->mustFind($id);
        $d = $this->collect($id);
        Database::transaction(function () use ($id, $d, $old) {
            Database::update('employees', $d, 'id = ?', [$id]);
            AuditService::log('employee.update', 'employee', $id, $old, $d);
        });
        Session::flash('success', __('employees.saved'));
        $this->redirect('/employees');
    }

    public function toggle(int $id): void
    {
        $e = $this->mustFind($id);
        if ($e['user_id'] && (int) $e['user_id'] === Auth::id()) {
            Session::flash('danger', __('employees.no_self_disable'));
            $this->redirect('/employees');
        }
        Database::execute('UPDATE employees SET is_active = 1 - is_active WHERE id = ?', [$id]);
        AuditService::log('employee.toggle', 'employee', $id);
        Session::flash('success', __('employees.status_changed'));
        $this->redirect('/employees');
    }

    /** Attendance: list, mark, edit for a single employee. */
    public function attendance(int $empId): void
    {
        $emp = $this->mustFind($empId);
        $date = $this->request->query('date', date('Y-m-d'));
        $month = substr($date, 0, 7);

        $rows = Database::all(
            'SELECT * FROM employee_attendance WHERE employee_id = ? AND attendance_date LIKE ? ORDER BY attendance_date DESC',
            [$empId, $month . '%']
        );

        $today = Database::one('SELECT * FROM employee_attendance WHERE employee_id = ? AND attendance_date = ?', [$empId, $date]);

        $this->view('employees/attendance', [
            'title'  => __('employees.attendance', ['name' => $emp['full_name']]),
            'emp'    => $emp,
            'rows'   => $rows,
            'today'  => $today,
            'date'   => $date,
        ], 'layouts/main');
    }

    public function attendanceStore(int $empId): void
    {
        $emp = $this->mustFind($empId);
        $date = trim((string) ($this->request->input('date') ?? date('Y-m-d')));
        $status = (string) ($this->request->input('status') ?? 'present');
        $checkIn  = trim((string) ($this->request->input('check_in') ?? ''));
        $checkOut = trim((string) ($this->request->input('check_out') ?? ''));
        $notes    = trim((string) ($this->request->input('notes') ?? ''));

        if (!in_array($status, ['present','absent','leave','half_day','holiday'], true)) {
            Session::flash('danger', __('validation.invalid')); $this->redirect("/employees/$empId/attendance?date=$date");
        }
        if ($checkIn !== '' && !preg_match('/^\d{2}:\d{2}$/', $checkIn)) {
            Session::flash('danger', __('validation.time')); $this->redirect("/employees/$empId/attendance?date=$date");
        }
        if ($checkOut !== '' && !preg_match('/^\d{2}:\d{2}$/', $checkOut)) {
            Session::flash('danger', __('validation.time')); $this->redirect("/employees/$empId/attendance?date=$date");
        }

        $ci = $checkIn  !== '' ? "$date $checkIn:00" : null;
        $co = $checkOut !== '' ? "$date $checkOut:00" : null;

        try {
            Database::transaction(function () use ($empId, $date, $status, $ci, $co, $notes) {
                $existing = Database::one('SELECT id FROM employee_attendance WHERE employee_id = ? AND attendance_date = ?', [$empId, $date]);
                if ($existing) {
                    Database::update('employee_attendance', ['status' => $status, 'check_in' => $ci, 'check_out' => $co, 'notes' => $notes], 'id = ?', [(int) $existing['id']]);
                } else {
                    Database::insert('employee_attendance', ['employee_id' => $empId, 'attendance_date' => $date, 'status' => $status, 'check_in' => $ci, 'check_out' => $co, 'notes' => $notes, 'created_by' => Auth::id()]);
                }
            });
            Session::flash('success', __('employees.attendance_saved'));
        } catch (\Throwable $e) {
            Session::flash('danger', $e->getMessage());
        }
        $this->redirect("/employees/$empId/attendance?date=$date");
    }

    /** Tasks: list, create, update status, view detail. */
    public function tasks(): void
    {
        $q      = trim((string) ($this->request->query('q') ?? ''));
        $status = $this->request->query('status', '');
        $page   = $this->page();

        $where = []; $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(t.task_no LIKE ? OR t.title LIKE ?)';
            $params = array_merge($params, [$like, $like]);
        }
        if ($status !== '') { $where[] = 't.status = ?'; $params[] = $status; }

        $select = 't.*, e.full_name AS assignee_name, u.name AS assigner_name';
        $from   = 'employee_tasks t JOIN employees e ON e.id = t.assigned_to LEFT JOIN users u ON u.id = t.assigned_by';
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $result = Paginator::run($select, $from . ' ' . $whereSql, $params, 't.created_at DESC', $page, 25);

        $employees = Database::all('SELECT id, full_name FROM employees WHERE is_active = 1 ORDER BY full_name');

        $this->view('employees/tasks', [
            'title'   => __('employees.tasks'),
            'tasks'   => $result['rows'],
            'total'   => $result['total'],
            'page'    => $result['page'],
            'pages'   => $result['pages'],
            'q'       => $q,
            'status'  => $status,
            'employees' => $employees,
        ], 'layouts/main');
    }

    public function taskCreate(): void
    {
        $employees = Database::all('SELECT id, full_name FROM employees WHERE is_active = 1 ORDER BY full_name');
        $this->view('employees/task_form', [
            'title'       => __('employees.new_task'),
            'employees'   => $employees,
        ], 'layouts/main');
    }

    public function taskStore(): void
    {
        $title    = trim((string) ($this->request->input('title') ?? ''));
        $desc     = trim((string) ($this->request->input('description') ?? ''));
        $assigned = (int) ($this->request->input('assigned_to') ?? 0);
        $category = (string) ($this->request->input('category') ?? 'other');
        $priority = (string) ($this->request->input('priority') ?? 'normal');
        $dueDate  = trim((string) ($this->request->input('due_date') ?? ''));

        $errors = [];
        if ($title === '') { $errors['title'] = __('validation.required'); }
        if ($assigned <= 0) { $errors['assigned_to'] = __('validation.required'); }
        if (!in_array($category, ['installation','repair','maintenance','billing','support','other'], true)) { $errors['category'] = __('validation.invalid'); }
        if (!in_array($priority, ['low','normal','high','urgent'], true)) { $errors['priority'] = __('validation.invalid'); }
        if ($dueDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) { $errors['due_date'] = __('validation.date'); }

        if ($errors) {
            $employees = Database::all('SELECT id, full_name FROM employees WHERE is_active = 1 ORDER BY full_name');
            $this->view('employees/task_form', [
                'title'       => __('employees.new_task'),
                'employees'   => $employees,
                'old'         => ['title' => $title, 'description' => $desc, 'assigned_to' => $assigned, 'category' => $category, 'priority' => $priority, 'due_date' => $dueDate],
                'errors'      => $errors,
            ], 'layouts/main');
            return;
        }

        try {
            $taskNo = NumberSequence::next('task');
            $taskId = Database::insert('employee_tasks', [
                'task_no'      => $taskNo,
                'title'        => $title,
                'description'  => $desc,
                'assigned_to'  => $assigned,
                'assigned_by'  => Auth::id(),
                'category'     => $category,
                'priority'     => $priority,
                'status'       => 'pending',
                'due_date'     => $dueDate ?: null,
            ]);
            AuditService::log('task.create', 'employee_task', $taskId, null, compact('title','desc','assigned','category','priority','dueDate'));
            NotificationService::push((int) Database::value('SELECT user_id FROM employees WHERE id = ?', [$assigned]), __('employees.task_assigned', ['no' => $taskNo, 'title' => $title]), $title, '/employees/tasks/' . $taskId, 'info');
            Session::flash('success', __('employees.task_created'));
            $this->redirect('/employees/tasks/' . $taskId);
        } catch (\Throwable $e) {
            Session::flash('danger', $e->getMessage());
            $this->redirect('/employees/tasks/create');
        }
    }

    public function taskShow(int $id): void
    {
        $task = Database::one(
            'SELECT t.*, e.full_name AS assignee_name, u.name AS assigner_name
             FROM employee_tasks t
             JOIN employees e ON e.id = t.assigned_to
             LEFT JOIN users u ON u.id = t.assigned_by
             WHERE t.id = ?', [$id]
        );
        if (!$task) { Response::abort(404); }

        $updates = Database::all(
            'SELECT tu.*, e.full_name AS updater_name
             FROM employee_task_updates tu
             JOIN employees e ON e.id = tu.employee_id
             WHERE tu.task_id = ?
             ORDER BY tu.created_at DESC', [$id]
        );

        $employees = Database::all('SELECT id, full_name FROM employees WHERE is_active = 1 ORDER BY full_name');

        $this->view('employees/task_show', [
            'title'   => __('employees.task') . ' #' . $task['task_no'],
            'task'    => $task,
            'updates' => $updates,
            'employees' => $employees,
        ], 'layouts/main');
    }

    public function taskUpdate(int $id): void
    {
        $task = Database::one('SELECT * FROM employee_tasks WHERE id = ?', [$id]);
        if (!$task) { Response::abort(404); }

        $status   = (string) ($this->request->input('status') ?? '');
        $comment  = trim((string) ($this->request->input('comment') ?? ''));
        $empId    = (int) ($this->request->input('employee_id') ?? 0);

        if ($status !== '' && !in_array($status, ['pending','in_progress','completed','cancelled'], true)) {
            Session::flash('danger', __('validation.invalid')); $this->redirect("/employees/tasks/$id");
        }

        try {
            Database::transaction(function () use ($id, $task, $status, $comment, $empId) {
                $updates = ['updated_at' => date('Y-m-d H:i:s')];
                if ($status !== '' && $status !== $task['status']) {
                    $updates['status'] = $status;
                    if ($status === 'completed') { $updates['completed_at'] = date('Y-m-d H:i:s'); }
                    elseif ($task['status'] === 'completed') { $updates['completed_at'] = null; }
                }
                Database::update('employee_tasks', $updates, 'id = ?', [$id]);

                if ($comment !== '') {
                    Database::insert('employee_task_updates', [
                        'task_id'      => $id,
                        'employee_id'  => $empId ?: Auth::id(),
                        'update_type'  => $status === 'completed' ? 'completion' : ($status !== '' ? 'status_change' : 'comment'),
                        'body'         => $comment,
                    ]);
                }
                AuditService::log('task.update', 'employee_task', $id, $task, $updates);
            });
            Session::flash('success', __('employees.task_updated'));
        } catch (\Throwable $e) {
            Session::flash('danger', $e->getMessage());
        }
        $this->redirect("/employees/tasks/$id");
    }

    private function collect(?int $id): array
    {
        $in = $this->request->post();
        $employeeId = trim((string) ($in['employee_id'] ?? ''));
        $fullName   = trim((string) ($in['full_name'] ?? ''));
        $phone      = \App\Support\Phone::normalize($in['phone'] ?? '') ?? '';
        $email      = trim((string) ($in['email'] ?? ''));
        $designation= trim((string) ($in['designation'] ?? ''));
        $department = trim((string) ($in['department'] ?? ''));
        $joinDate   = trim((string) ($in['join_date'] ?? ''));
        $salary     = trim((string) ($in['salary'] ?? ''));
        $isActive   = !empty($in['is_active']) ? 1 : 0;

        $errors = [];
        if ($employeeId === '') { $errors['employee_id'] = __('validation.required'); }
        if ($fullName === '') { $errors['full_name'] = __('validation.required'); }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors['email'] = __('validation.email'); }
        if ($joinDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $joinDate)) { $errors['join_date'] = __('validation.date'); }
        if ($salary !== '' && !is_numeric($salary)) { $errors['salary'] = __('validation.money'); }

        // Unique employee_id check (excluding current record when editing)
        $dup = Database::value('SELECT COUNT(*) FROM employees WHERE employee_id = ? AND id <> ?', [$employeeId, $id ?? 0]);
        if ((int) $dup > 0) { $errors['employee_id'] = __('employees.employee_id_exists'); }

        if ($errors) {
            if ($this->request->isAjax()) {
                Response::json(['ok' => false, 'errors' => $errors], 422);
            }
            Session::flashInput($in, $errors);
            Session::flash('danger', __('errors.fix_form'));
            $back = $id ? url("/employees/$id/edit") : url('/employees/create');
            Response::redirect($back);
        }

        return [
            'employee_id' => $employeeId,
            'full_name'   => $fullName,
            'phone'       => $phone,
            'email'       => $email ?: null,
            'designation' => $designation ?: null,
            'department'  => $department ?: null,
            'join_date'   => $joinDate ?: null,
            'salary'      => $salary !== '' ? (float) $salary : null,
            'is_active'   => $isActive,
        ];
    }

    private function mustFind(int $id): array
    {
        $e = Database::one('SELECT * FROM employees WHERE id = ?', [$id]) ?? Response::abort(404);
        return $e;
    }
}
