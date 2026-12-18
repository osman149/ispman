<?php
declare(strict_types=1);
namespace App\Validators;

use App\Core\Database;

final class CustomerValidator
{
    public static function rules(?int $customerId = null): array
    {
        return [
            'full_name'       => ['required', 'max:150'],
            'father_name'     => ['nullable', 'max:150'],
            'phone'           => ['required', 'phone_bd'],
            'alt_phone'       => ['nullable', 'phone_bd'],
            'email'           => ['nullable', 'email', 'max:150'],
            'nid_number'      => ['nullable', fn($v) => preg_match('/^\d{10}$|^\d{13}$|^\d{17}$/', (string) $v) ? null : __('validation.nid')],
            'address'         => ['required', 'max:500'],
            'area_id'         => ['nullable', 'integer', 'exists:areas,id'],
            'status'          => ['required', 'in:prospect,pending_install,active,suspended,disconnected'],
            'billing_mode'    => ['required', 'in:fixed_monthly,calendar,anniversary'],
            'billing_day'     => ['required_if:billing_mode,fixed_monthly', 'integer', 'between:1,28'],
            'anniversary_date'=> ['nullable', 'date'],
            'grace_days'      => ['required', 'integer', 'between:0,60'],
            'registered_at'   => ['required', 'date'],
            'package_id'      => ['required', 'integer', 'exists:packages,id'],
            'router_id'       => ['required', 'integer', 'exists:routers,id'],
            'username'        => ['nullable', 'username', function ($v, $d) use ($customerId) {
                $sql = 'SELECT COUNT(*) FROM connections WHERE router_id = ? AND username = ?' . ($customerId ? ' AND customer_id <> ?' : '');
                $p = [(int) ($d['router_id'] ?? 0), $v] + ($customerId ? [2 => $customerId] : []);
                return Database::value($sql, array_values($p)) > 0 ? __('validation.unique') : null;
            }],
            'password'        => ['nullable', 'min:8', 'max:64'],
            'static_ip'       => ['nullable', Rules::ip()],
            'mac_address'     => ['nullable', Rules::mac()],
        ];
    }
}
