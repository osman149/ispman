<?php
declare(strict_types=1);
namespace App\Controllers\Portal;

use App\Core\{Controller, Database, Response, Session};

/**
 * Captive portal (walled garden).
 *
 * Shown to customers whose service is suspended because they exceeded their
 * package data quota, or whose account is otherwise suspended.
 */
final class CaptiveController extends Controller
{
    public function show(): void
    {
        $c = Session::get('portal_customer');
        if (!$c) {
            $this->redirect('/portal/login');
        }

        $cid = (int) $c['id'];
        $customer = Database::one(
            'SELECT id, full_name, customer_code, status, suspension_reason FROM customers WHERE id = ? AND deleted_at IS NULL',
            [$cid]
        ) ?? Response::abort(404);

        // Refresh the session status so the UI stays in sync.
        if ($customer) {
            Session::set('portal_customer', array_merge($c, [
                'status'       => $customer['status'],
                'suspension_reason' => $customer['suspension_reason'],
            ]));
        }

        $conn = Database::one(
            'SELECT co.id, co.username, co.status AS conn_status, pk.name AS package_name, pk.data_quota_mb
             FROM connections co
             JOIN packages pk ON pk.id = co.package_id
             WHERE co.customer_id = ?
             ORDER BY co.id DESC LIMIT 1',
            [$cid]
        );

        $usage = null;
        if ($conn) {
            $usage = Database::one(
                'SELECT u.bytes_in, u.bytes_out, u.quota_mb, u.quota_exceeded, u.auto_suspended, u.cycle_start, u.cycle_end
                 FROM usage_accounts u
                 WHERE u.connection_id = ?
                 ORDER BY u.id DESC LIMIT 1',
                [(int) $conn['id']]
            );
        }

        $this->view('portal/captive', [
            'title'       => __('portal.captive_title'),
            'customer'    => $customer,
            'connection'  => $conn,
            'usage'       => $usage,
        ], 'layouts/portal');
    }
}
