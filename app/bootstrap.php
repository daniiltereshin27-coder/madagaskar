<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('PUB', ROOT . '/public');

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = APP . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require APP . '/Core/helpers.php';

$configFile = ROOT . '/config/config.php';
if (!is_file($configFile)) {
    $configFile = ROOT . '/config/config.example.php';
}
App\Core\Config::load(require $configFile);

date_default_timezone_set(App\Core\Config::get('timezone', 'Europe/Moscow'));
mb_internal_encoding('UTF-8');

if (App\Core\Config::isDev()) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', ROOT . '/storage/logs/php-error.log');
}
