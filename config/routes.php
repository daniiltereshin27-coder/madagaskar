<?php
/**
 * Маршруты сайта. URL совпадают с текущим madagatc.ru (см. current-site-urls.md).
 * @var App\Core\Router $router
 */

use App\Admin\Controller as AdminController;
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

// Админка
$router->get('/admin/', [AdminController::class, 'dashboard']);
$router->any('/admin/login/', [AdminController::class, 'login']);
$router->post('/admin/logout/', [AdminController::class, 'logout']);
$router->any('/admin/settings/', [AdminController::class, 'settings']);
$router->any('/admin/hero/', [AdminController::class, 'hero']);
$router->any('/admin/tenant-page/', [AdminController::class, 'tenantPage']);
$router->any('/admin/profile/', [AdminController::class, 'profile']);
$router->get('/admin/requests/', [AdminController::class, 'requests']);
$router->any('/admin/requests/{id:\d+}/', [AdminController::class, 'request']);
$router->get('/admin/requests/{id:\d+}/file/', [AdminController::class, 'requestFile']);
$router->get('/admin/{res:[a-z_]+}/', [AdminController::class, 'index']);
$router->any('/admin/{res:[a-z_]+}/new/', [AdminController::class, 'edit']);
$router->any('/admin/{res:[a-z_]+}/{id:\d+}/', [AdminController::class, 'edit']);
$router->post('/admin/{res:[a-z_]+}/{id:\d+}/delete/', [AdminController::class, 'delete']);

if (App\Core\Config::isDev()) {
    $router->get('/_ui/', [DevController::class, 'ui']);
}
