<?php
declare(strict_types=1);
namespace App\Validators;

use App\Core\Database;

final class RouterValidator
{
    public static function rules(?int $id = null, bool $creating = true): array
    {
        return [
            'name'            => ['required', 'max:100', 'unique:routers,name' . ($id ? ",$id" : '')],
            'lan_host'        => ['required', Rules::host()],
            'api_port'        => ['required', 'integer', 'between:1,65535'],
            'ros_version'     => ['required', 'in:6,7,unknown'],
            'credential_mode' => ['required', 'in:agent_local,stored_encrypted'],
            'agent_id'        => ['nullable', 'integer', 'exists:agents,id'],
            'location'        => ['nullable', 'max:150'],
            'api_username'    => ['required_if:credential_mode,stored_encrypted', 'max:80'],
            'api_password'    => $creating ? ['required_if:credential_mode,stored_encrypted', 'max:128'] : ['nullable', 'max:128'],
        ];
    }
}
