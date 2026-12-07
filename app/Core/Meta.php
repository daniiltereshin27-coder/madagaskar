<?php
declare(strict_types=1);

namespace App\Core;

/** SEO-данные страницы с шаблонами по умолчанию. */
final class Meta
{
    public static function fill(array $meta): array
    {
        $site = Settings::get('site_name_short') . ' ' . Settings::get('city');
        $title = $meta['title'] ?? '';
        $path = $meta['path'] ?? (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

        $meta = array_filter($meta, static fn ($v) => $v !== null && $v !== '');
        $meta['h1'] ??= $title;
        // Шаблон title по умолчанию: «Название — Мадагаскар Чебоксары»
        $meta['title'] = $title === '' ? 'ТРЦ «Мадагаскар» — ' . Settings::get('city') . ': магазины, кафе, кино и развлечения' : $title . ' — ' . $site;
        $meta += [
            'description' => 'Торгово-развлекательный центр «Мадагаскар» в Чебоксарах: магазины, кафе, кино, развлечения для детей, акции и мероприятия.',
            'canonical'   => base_url($path),
            'og_image'    => base_url('/assets/img/og-default.jpg'),
            'og_type'     => 'website',
            'robots'      => '',
            'breadcrumbs' => [],
            'schema'      => [],
            'body_class'  => '',
        ];

        // Хлебные крошки → BreadcrumbList
        if ($meta['breadcrumbs']) {
            $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Главная', 'item' => base_url('/')]];
            foreach ($meta['breadcrumbs'] as $i => [$name, $href]) {
                $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $name, 'item' => base_url($href)];
            }
            $meta['schema'][] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
        }
        return $meta;
    }
}
