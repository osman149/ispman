<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Session};
use App\Services\AuditService;
use App\Support\Paginator;

final class AuditController extends Controller
{
    public function index(): void
    {
        $where = ['1=1']; $params = [];
        $f = array_intersect_key($_GET, array_flip(['q', 'user_id', 'entity_type', 'from', 'to']));
        if (($f['q'] ?? '') !== '') { $where[] = '(a.action LIKE ? OR a.entity_id = ?)'; $params[] = '%' . addcslashes($f['q'], '%_\\') . '%'; $params[] = $f['q']; }
        if (($f['user_id'] ?? '') !== '') { $where[] = 'a.user_id = ?'; $params[] = (int) $f['user_id']; }
        if (($f['entity_type'] ?? '') !== '') { $where[] = 'a.entity_type = ?'; $params[] = $f['entity_type']; }
        if (($f['from'] ?? '') !== '') { $where[] = 'a.created_at >= ?'; $params[] = $f['from'] . ' 00:00:00'; }
        if (($f['to'] ?? '') !== '') { $where[] = 'a.created_at <= ?'; $params[] = $f['to'] . ' 23:59:59'; }
        $result = Paginator::run('a.*, u.name AS user_name', 'audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE ' . implode(' AND ', $where), $params, 'a.id DESC', $this->page(), 30);
        $this->view('audit/index', [
            'title' => __('nav.audit'), 'result' => $result, 'filters' => $f,
            'users' => \App\Core\Database::all('SELECT id, name FROM users ORDER BY name'),
            'types' => array_column(\App\Core\Database::all('SELECT DISTINCT entity_type FROM audit_logs WHERE entity_type IS NOT NULL ORDER BY 1'), 'entity_type'),
        ]);
    }

    public function verify(): void
    {
        $broken = AuditService::verifyChain();
        Session::flash($broken === null ? 'success' : 'danger', $broken === null ? __('audit.intact') : __('audit.broken', ['id' => $broken]));
        $this->redirect('/audit');
    }
}
