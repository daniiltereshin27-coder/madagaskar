<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Content;
use App\Models\Tenant;

final class HomeController
{
    public function index(): string
    {
        $poster = setting('hero_poster');
        return View::page('pages/home', [
            'slides'   => Content::banners('hero'),
            'carousel' => Content::banners('carousel'),
            'floors'   => Tenant::floors(),
            'tabs'     => [
                'shops'         => ['Магазины', Tenant::forHome('shops')],
                'restaurants'   => ['Еда', Tenant::forHome('restaurants')],
                'entertainment' => ['Развлечения', Tenant::forHome('entertainment')],
            ],
            'shoppers' => Content::homeBlocks('shoppers'),
            'kids'     => Content::homeBlocks('kids'),
            'movies'   => Content::movies(),
        ], [
            'title'       => '',
            'h1'          => 'ТРЦ «Мадагаскар» в Чебоксарах — магазины, кафе, кино и развлечения',  // скрытый H1; меняется в SEO страницы «Главная»
            'path'        => '/',
            'schema'      => [shopping_center_schema()],
            'body_class'  => 'page-home',
            // Постер первого экрана — кандидат на LCP
            'preload'     => '    <link rel="preload" as="image" href="' . e($poster) . '-1280.webp" imagesrcset="'
                . e($poster) . '-640.webp 640w, ' . e($poster) . '-1280.webp 1280w, ' . e($poster) . '-1920.webp 1920w" imagesizes="100vw">' . "\n",
        ]);
    }
}
