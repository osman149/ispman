<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_START', microtime(true));

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
    if (str_starts_with($class, 'PHPMailer\\PHPMailer\\')) {
        $file = BASE_PATH . '/lib/PHPMailer/src/' . substr($class, strlen('PHPMailer\\PHPMailer\\')) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

if (is_file(BASE_PATH . '/vendor/autoload.php')) { require BASE_PATH . '/vendor/autoload.php'; }
if (is_file(BASE_PATH . '/lib/dompdf/autoload.inc.php')) { require BASE_PATH . '/lib/dompdf/autoload.inc.php'; }
require BASE_PATH . '/app/Support/helpers.php';
App\Core\Config::load();
date_default_timezone_set((string) App\Core\Config::get('timezone', 'Asia/Dhaka'));
mb_internal_encoding('UTF-8');
