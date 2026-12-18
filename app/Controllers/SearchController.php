<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Database};
use App\Models\Customer;

/** Global search (topbar). Results respect the caller's permissions and reseller scope. */
final class SearchController extends Controller
{
    public function index(): void
    {
        $q = trim((string) $this->request->query('q', ''));
        if (mb_strlen($q) < 2) { $this->json(['ok' => true, 'results' => []]); }
        $out = [];
        if (can('customers.view')) {
            foreach (Customer::search(['q' => $q], 1, 6)['rows'] as $c) {
                $out[] = ['type' => __('nav.customers'), 'title' => $c['full_name'], 'sub' => $c['customer_code'] . ' · ' . $c['phone'] . ($c['username'] ? ' · ' . $c['username'] : ''), 'url' => url('/customers/' . $c['id'])];
            }
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';
        if (can('routers.view')) {
            foreach (Database::all('SELECT id, name, lan_host FROM routers WHERE name LIKE ? OR lan_host LIKE ? LIMIT 3', [$like, $like]) as $r) {
                $out[] = ['type' => __('nav.routers'), 'title' => $r['name'], 'sub' => $r['lan_host'], 'url' => url('/routers/' . $r['id'])];
            }
        }
        if (can('packages.view')) {
            foreach (Database::all('SELECT id, name, code FROM packages WHERE name LIKE ? OR code LIKE ? LIMIT 3', [$like, $like]) as $p) {
                $out[] = ['type' => __('nav.packages'), 'title' => $p['name'], 'sub' => $p['code'], 'url' => url('/packages/' . $p['id'] . '/edit')];
            }
        }
        $this->json(['ok' => true, 'results' => $out]);
    }
}
