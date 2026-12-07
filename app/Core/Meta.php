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

        return $meta + [
            'title'       => $title === '' ? 'ТРЦ «Мадагаскар» — ' . Settings::get('city') : $title . ' — ' . $site,
            'h1'          => $title,
            'description' => 'Торгово-развлекательный центр «Мадагаскар» в Чебоксарах: магазины, кафе, кино, развлечения для детей, акции и мероприятия.',
            'canonical'   => base_url($path),
            'og_image'    => base_url('/assets/img/og-default.jpg'),
            'og_type'     => 'website',
            'robots'      => '',
            'breadcrumbs' => [],
            'schema'      => [],
            'body_class'  => '',
        ];
    }
}
