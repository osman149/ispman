<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Response, Session};
use App\Network\SessionManager;
use App\Network\RouterManager;

/**
 * Network Reconciliation via direct API.
 */
final class DirectReconcileController extends Controller
{
    public function index(): void
    {
        $this->authorize('network.operate');
        $routers = RouterManager::getOperationalRouters();
        $reports = [];
        foreach ($routers as $router) {
            $reports[] = SessionManager::reconcileRouter($router);
        }
        $this->view('direct/reconcile/index', [
            'title' => __('net.reconciliation'),
            'active' => 'reconcile',
            'routers' => $routers,
            'reports' => $reports,
        ], 'layouts/direct');
    }

    public function run(int $id): void
    {
        $this->authorize('network.operate');
        $router = RouterManager::find($id) ?? Response::abort(404);
        $report = SessionManager::reconcileRouter($router);
        Session::flash('success', __('net.reconcile_done', [
            'router' => $router['name'],
            'missing' => count($report['missing_on_router']),
            'extra' => count($report['extra_on_router']),
        ]));
        $this->redirect('/direct/reconcile');
    }

    /** AJAX: get reconciliation report for a router. */
    public function report(int $id): void
    {
        $this->authorize('network.operate');
        if (!$this->request->isAjax()) {
            Response::abort(403);
        }
        $router = RouterManager::find($id) ?? Response::abort(404);
        $report = SessionManager::reconcileRouter($router);
        $this->json($report);
    }

    private function authorize(string $perm): void
    {
        if (!Auth::can($perm)) {
            Response::abort(403);
        }
    }
}
