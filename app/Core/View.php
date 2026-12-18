<?php
declare(strict_types=1);
namespace App\Core;

final class View
{
    /** Variables a view defines for its layout (e.g. $charts = true; $scripts = ...). */
    private static array $shared = [];

    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        self::$shared = [];
        $content = self::capture($view, $data);
        if ($layout === null) {
            return $content;
        }
        return self::capture($layout, array_merge($data, self::$shared, ['content' => $content]));
    }

    public static function partial(string $view, array $data = []): string
    {
        return self::capture($view, $data, false);
    }

    private static function capture(string $view, array $data, bool $collectShared = true): string
    {
        $file = BASE_PATH . '/app/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $view");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        if ($collectShared) {
            $defined = get_defined_vars();
            foreach (['charts', 'scripts'] as $key) {
                if (array_key_exists($key, $defined)) {
                    self::$shared[$key] = $defined[$key];
                }
            }
        }
        return (string) ob_get_clean();
    }
}
