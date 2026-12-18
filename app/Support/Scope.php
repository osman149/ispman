<?php
declare(strict_types=1);
namespace App\Support;

use App\Core\Auth;

final class Scope
{
    /** SQL fragment restricting rows to a reseller user's own customers. $alias is the customers table alias. */
    public static function customers(string $alias, array &$params): string
    {
        $rid = Auth::user()['reseller_id'] ?? null;
        if ($rid === null) { return '1=1'; }
        $params[] = $rid;
        return "$alias.reseller_id = ?";
    }
}
