<?php
declare(strict_types=1);

/**
 * Front controller: все запросы, кроме существующих файлов, приходят сюда.
 */

// Встроенный сервер PHP (локальная разработка): отдаём статику как есть
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\HttpException;
use App\Core\Router;
use App\Controllers\ErrorController;

if (App\Core\Config::get('noindex')) {
    header('X-Robots-Tag: noindex, nofollow');  // закрыто от индексации до запуска (config.php → noindex)
}

$router = new Router();
require ROOT . '/config/routes.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (HttpException $e) {
    // Адрес совпал с шаблоном маршрута, но записи нет (например, старый слаг) — сначала смотрим таблицу редиректов
    if ($e->status === 404) {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/');
        $target = \App\Core\Redirects::find($uri['path'] ?? '/', $uri['query'] ?? '');
        if ($target !== null) {
            redirect($target, 301);
        }
    }
    (new ErrorController())->show($e->status);
} catch (Throwable $e) {
    error_log((string) $e);
    if (App\Core\Config::isDev()) {
        http_response_code(500);
        echo '<pre style="padding:24px;white-space:pre-wrap">' . e((string) $e) . '</pre>';
    } else {
        (new ErrorController())->show(500);
    }
}
