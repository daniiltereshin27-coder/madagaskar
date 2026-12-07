<?php
/**
 * Маршруты сайта. URL совпадают с текущим madagatc.ru (см. current-site-urls.md).
 * @var App\Core\Router $router
 */

use App\Controllers\CatalogController;
use App\Controllers\DevController;
use App\Controllers\EventController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\PromotionController;

$router->get('/', [HomeController::class, 'index']);

// Каталог арендаторов — один шаблон для четырёх разделов
$router->get('/{section:shops|restaurants|entertainment|services}/', [CatalogController::class, 'index']);
$router->get('/{section:shops|restaurants|entertainment|services}/{slug:[a-z0-9-]+}/', [CatalogController::class, 'show']);

$router->get('/promotions/', [PromotionController::class, 'index']);
$router->get('/promotions/{slug:[a-z0-9-]+}/', [PromotionController::class, 'show']);

$router->get('/events/', [EventController::class, 'index']);
$router->get('/events/{slug:[a-z0-9-]+}/', [EventController::class, 'show']);

$router->get('/tenant/', [PageController::class, 'tenant']);
$router->get('/contacts/', [PageController::class, 'contacts']);
$router->get('/search/', [PageController::class, 'search']);
$router->get('/privacy/', [PageController::class, 'privacy']);

if (App\Core\Config::isDev()) {
    $router->get('/_ui/', [DevController::class, 'ui']);
}
