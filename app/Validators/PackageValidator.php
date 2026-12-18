<?php
declare(strict_types=1);
namespace App\Validators;

final class PackageValidator
{
    public static function rules(?int $id = null): array
    {
        return [
            'code'               => ['required', 'max:30', 'username', 'unique:packages,code' . ($id ? ",$id" : '')],
            'name'               => ['required', 'max:100'],
            'auth_type'          => ['required', 'in:pppoe,hotspot'],
            'download_kbps'      => ['required', 'integer', 'between:64,10000000'],
            'upload_kbps'        => ['required', 'integer', 'between:64,10000000'],
            'price'              => ['required', Rules::money()],
            'reseller_price'     => ['nullable', Rules::money()],
            'validity_days'      => ['required_if:auth_type,hotspot', 'integer', 'between:1,3650'],
            'shared_users'       => ['required', 'integer', 'between:1,50'],
            'mikrotik_profile'   => ['required', Rules::profileName()],
            'address_pool'       => ['nullable', Rules::profileName()],
            'burst_download_kbps'=> ['nullable', 'integer', 'between:64,10000000'],
            'burst_upload_kbps'  => ['nullable', 'integer', 'between:64,10000000'],
        ];
    }
}
