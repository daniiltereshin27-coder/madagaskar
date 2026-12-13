<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Content;
use App\Models\Event;
use App\Models\Promotion;
use App\Models\Tenant;

/** Страницы: «Арендаторам», «Реклама», контакты, поиск, политика. */
final class PageController
{
    public function tenant(): string
    {
        $data = Content::tenantPage();
        return View::page('pages/rent', [
            'rent'    => $data,  // не 'data': это имя занято внутри View
            'tenants' => Tenant::bySlugs($data['tenants'] ?? []),
        ], [
            'title'       => 'Арендаторам — аренда торговых площадей',
            'h1'          => $data['hero_title'] ?? 'Аренда в ТРЦ «Мадагаскар»',
            'description' => 'Аренда помещений в ТРЦ «Мадагаскар» в Чебоксарах: 25 500 м² торговой площади, 12 500 посетителей в сутки, индивидуальные условия.',
            'path'        => '/tenant/',
            'breadcrumbs' => [['Арендаторам', '/tenant/']],
            'body_class'  => 'page-rent',
        ]);
    }

    public function advertising(): string
    {
        $data = Content::advPage();
        return View::page('pages/advertising', [
            'adv'     => $data,  // не 'data': это имя занято внутри View
            'formats' => Content::advFormats(),
            'kit'     => mediakit($data['mediakit'] ?? ''),
        ], [
            'title'       => 'Реклама в ТРЦ «Мадагаскар»',
            'h1'          => $data['hero_title'] ?? 'Реклама в ТРЦ «Мадагаскар»',
            'description' => 'Реклама в ТРЦ «Мадагаскар» в Чебоксарах: видеоэкраны, промо-стойки, брендирование, соцсети и мероприятия. 12 500 посетителей в сутки. Оставьте заявку.',
            'path'        => '/advertising/',
            'breadcrumbs' => [['Реклама', '/advertising/']],
            'body_class'  => 'page-adv',
        ]);
    }

    public function contacts(): string
    {
        return View::page('pages/contacts', [], [
            'title'       => 'Контакты и как добраться',
            'h1'          => 'Контакты и как добраться',
            'description' => 'Адрес, телефоны и часы работы ТРЦ «Мадагаскар» в Чебоксарах. Как добраться на транспорте и автомобиле, бесплатная парковка.',
            'path'        => '/contacts/',
            'breadcrumbs' => [['Контакты', '/contacts/']],
            'schema'      => [shopping_center_schema()],
        ]);
    }

    public function search(): string
    {
        $q = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 100));
        $results = ['tenants' => [], 'promotions' => [], 'events' => []];
        if (mb_strlen($q) >= 2) {
            $results = [
                'tenants'    => Tenant::search($q),
                'promotions' => Promotion::search($q),
                'events'     => Event::search($q),
            ];
        }
        return View::page('pages/search', ['q' => $q, 'results' => $results], [
            'title'       => $q !== '' ? 'Поиск: ' . $q : 'Поиск',
            'h1'          => 'Поиск',
            'path'        => '/search/',
            'robots'      => 'noindex, follow',
            'breadcrumbs' => [['Поиск', '/search/']],
        ]);
    }

    public function privacy(): string
    {
        $page = Content::page('privacy') ?? abort(404);
        return View::page('pages/text', ['page' => $page], [
            'title'       => $page['seo_title'] ?: $page['title'],
            'h1'          => $page['seo_h1'] ?: $page['title'],
            'description' => $page['seo_description'] ?: 'Политика обработки персональных данных посетителей сайта ТРЦ «Мадагаскар».',
            'path'        => '/privacy/',
            'breadcrumbs' => [[$page['title'], '/privacy/']],
        ]);
    }
}
