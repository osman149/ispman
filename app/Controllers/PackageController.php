<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller, Response, Session};
use App\Models\Package;
use App\Validators\PackageValidator;

final class PackageController extends Controller
{
    public function index(): void
    {
        $this->view('packages/index', ['title' => __('nav.packages'), 'packages' => Package::all()]);
    }

    public function create(): void
    {
        $this->view('packages/form', ['title' => __('packages.add'), 'package' => null]);
    }

    public function store(): void
    {
        $id = Package::save(null, $this->collect(null, '/packages/create'));
        Session::flash('success', __('packages.saved'));
        $this->redirect('/packages');
    }

    public function edit(int $id): void
    {
        $p = Package::find($id) ?? Response::abort(404);
        $this->view('packages/form', ['title' => __('packages.edit'), 'package' => $p]);
    }

    public function update(int $id): void
    {
        Package::find($id) ?? Response::abort(404);
        Package::save($id, $this->collect($id, "/packages/$id/edit"));
        Session::flash('success', __('packages.saved'));
        $this->redirect('/packages');
    }

    public function toggle(int $id): void
    {
        Package::find($id) ?? Response::abort(404);
        Package::toggle($id);
        $this->redirect('/packages');
    }

    private function collect(?int $id, string $back): array
    {
        $in = $this->request->post();
        $this->validate(PackageValidator::rules($id), $in, $back);
        $nz = fn($k) => ($v = trim((string) ($in[$k] ?? ''))) === '' ? null : $v;
        $hotspot = $in['auth_type'] === 'hotspot';
        return [
            'code' => strtoupper(trim($in['code'])), 'name' => trim($in['name']), 'auth_type' => $in['auth_type'],
            'download_kbps' => (int) $in['download_kbps'], 'upload_kbps' => (int) $in['upload_kbps'],
            'burst_download_kbps' => $nz('burst_download_kbps'), 'burst_upload_kbps' => $nz('burst_upload_kbps'),
            'price' => number_format((float) $in['price'], 2, '.', ''), 'reseller_price' => $nz('reseller_price') === null ? null : number_format((float) $in['reseller_price'], 2, '.', ''),
            'validity_days' => $hotspot ? (int) $in['validity_days'] : null, 'shared_users' => (int) $in['shared_users'],
            'mikrotik_profile' => trim($in['mikrotik_profile']), 'address_pool' => $nz('address_pool'), 'is_active' => !empty($in['is_active']) ? 1 : 0,
        ];
    }
}
