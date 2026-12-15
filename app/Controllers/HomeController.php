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
        $hero = hero_media();
        // На телефоне видна часть панорамы. Для preload и обоих слайдов нужен один файл.
        $posterSizes = hero_background() === 'current' ? '100vw' : '(max-width: 1023px) min(245vw, 1220px), 100vw';
        return View::page('pages/home', [
            'hero'     => $hero,
            'posterSizes' => $posterSizes,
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
        ], [
            'title'       => '',
            'h1'          => 'ТРЦ «Мадагаскар» в Чебоксарах — магазины, кафе, кино и развлечения',  // скрытый H1; меняется в SEO страницы «Главная»
            'path'        => '/',
            'schema'      => [shopping_center_schema()],
            'body_class'  => 'page-home',
            // Постер первого экрана — кандидат на LCP
            'preload' => poster_preload($hero['poster'], $posterSizes),
        ]);
    }
}
