<?php
declare(strict_types=1);
namespace App\Core;

final class Lang
{
    private static array $cache = [];
    private static string $locale = 'en';

    public static function init(): void
    {
        $locales = array_keys((array) Config::get('locales', ['en' => 'English']));
        $loc = Session::get('locale') ?? Auth::user()['locale'] ?? Config::get('default_locale', 'en');
        self::$locale = in_array($loc, $locales, true) ? $loc : 'en';
    }

    public static function locale(): string { return self::$locale; }
    public static function set(string $loc): void
    {
        if (array_key_exists($loc, (array) Config::get('locales'))) {
            Session::set('locale', $loc);
            self::$locale = $loc;
        }
    }

    public static function get(string $key, array $repl = []): string
    {
        $text = self::lookup(self::$locale, $key) ?? self::lookup('en', $key) ?? $key;
        foreach ($repl as $k => $v) {
            $text = str_replace(':' . $k, (string) $v, $text);
        }
        return $text;
    }

    private static function lookup(string $loc, string $key): ?string
    {
        self::$cache[$loc] ??= (is_file($f = BASE_PATH . "/lang/$loc.php") ? require $f : []);
        return self::$cache[$loc][$key] ?? null;
    }

    /** Convert ASCII digits to Bengali digits when the Bengali locale is active. */
    public static function digits(string $s): string
    {
        return self::$locale === 'bn' ? strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']) : $s;
    }
}
