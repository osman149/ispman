<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database, Response, Session, Validator};
use App\Services\AuditService;

final class AreaController extends Controller
{
    public function index(): void
    {
        $areas = Database::all('SELECT a.*, (SELECT COUNT(*) FROM customers c WHERE c.area_id = a.id AND c.deleted_at IS NULL) AS customers FROM areas a ORDER BY a.name');
        $this->view('settings/areas', ['title' => __('nav.areas'), 'areas' => $areas]);
    }

    public function store(): void
    {
        $in = $this->request->post();
        $this->validate(['name' => ['required', 'max:100', 'unique:areas,name'], 'name_bn' => ['nullable', 'max:100'], 'district' => ['nullable', 'max:80']], $in, '/areas');
        $id = Database::insert('areas', ['name' => trim($in['name']), 'name_bn' => trim($in['name_bn'] ?? '') ?: null, 'district' => trim($in['district'] ?? '') ?: null]);
        AuditService::log('area.create', 'area', $id, null, ['name' => $in['name']]);
        Session::flash('success', __('areas.saved'));
        $this->redirect('/areas');
    }

    public function toggle(int $id): void
    {
        Database::one('SELECT id FROM areas WHERE id = ?', [$id]) ?? Response::abort(404);
        Database::execute('UPDATE areas SET is_active = 1 - is_active WHERE id = ?', [$id]);
        AuditService::log('area.toggle', 'area', $id);
        $this->redirect('/areas');
    }
}
