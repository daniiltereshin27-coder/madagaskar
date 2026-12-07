<?php
/**
 * Маршруты сайта. URL совпадают с текущим madagatc.ru (см. current-site-urls.md).
 * @var App\Core\Router $router
 */

use App\Controllers\DevController;
use App\Controllers\HomeController;

$router->get('/', [HomeController::class, 'index']);

// Каталог арендаторов — один шаблон для четырёх разделов
// $router->get('/{section:shops|restaurants|entertainment|services}/', [CatalogController::class, 'index']);
// $router->get('/{section:shops|restaurants|entertainment|services}/{slug}/', [CatalogController::class, 'show']);
// Остальные страницы подключаются на шаге 2 (вёрстка шаблонов).

if (App\Core\Config::isDev()) {
    $router->get('/_ui/', [DevController::class, 'ui']);
}
