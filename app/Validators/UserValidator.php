<?php
declare(strict_types=1);
namespace App\Validators;

final class UserValidator
{
    public static function rules(?int $id = null): array
    {
        return [
            'name'     => ['required', 'max:120'],
            'username' => ['required', 'username', 'unique:users,username' . ($id ? ",$id" : '')],
            'email'    => ['nullable', 'email', 'max:150', 'unique:users,email' . ($id ? ",$id" : '')],
            'phone'    => ['nullable', 'phone_bd'],
            'role_id'  => ['required', 'integer', 'exists:roles,id'],
            'locale'   => ['required', 'in:en,bn'],
            'password' => $id ? ['nullable', Rules::password(), 'confirmed'] : ['required', Rules::password(), 'confirmed'],
        ];
    }
}
