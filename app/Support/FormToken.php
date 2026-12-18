<?php
declare(strict_types=1);
namespace App\Support;

use App\Core\Session;

/** One-time form tokens: a double-click or browser re-submit of a money form is rejected instead of repeated. */
final class FormToken
{
    public static function issue(): string
    {
        $t = bin2hex(random_bytes(16));
        $list = Session::get('_form_tokens', []);
        $list[] = $t;
        Session::set('_form_tokens', array_slice($list, -40));
        return $t;
    }

    /** Returns true exactly once per issued token. */
    public static function claim(?string $token): bool
    {
        $list = Session::get('_form_tokens', []);
        $i = array_search($token, $list, true);
        if ($token === null || $i === false) { return false; }
        unset($list[$i]);
        Session::set('_form_tokens', array_values($list));
        return true;
    }
}
