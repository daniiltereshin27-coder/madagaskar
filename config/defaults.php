<?php
/**
 * Значения настроек по умолчанию. Любое из них переопределяется в админке → «Настройки»
 * (таблица settings). Здесь — то, что показывается, пока в базе пусто.
 */
return [
    'site_name'      => 'ТРЦ «Мадагаскар»',
    'site_name_short'=> 'Мадагаскар',
    'city'           => 'Чебоксары',
    'address'        => 'г. Чебоксары, ул. Ленинского Комсомола, 21А',
    'address_short'  => 'ул. Л. Комсомола, 21А',
    'geo_lat'        => '56.0983',
    'geo_lon'        => '47.2869',
    'phone_main'     => '8 (8352) 24-24-30',
    'phone_second'   => '8 (8352) 24-24-33',
    'email'          => 'info@madagatc.ru',
    'email_requests' => 'info@madagatc.ru',   // куда приходят заявки с форм
    'email_rent'     => 'broker@madagatc.ru',
    'phone_rent'     => '8 (8352) 24-24-30',

    // Часы работы ТРЦ: обычные + особые даты (JSON: {"2026-12-31":"10:00–18:00","2027-01-01":"выходной"})
    'hours_open'     => '10:00',
    'hours_close'    => '21:00',
    'hours_special'  => '{}',

    // Соцсети
    'social_vk'      => 'https://vk.com/madagascartc',
    'social_tg'      => 'https://t.me/madagatc',
    'social_dzen'    => 'https://dzen.ru/madagatc',

    // Внешние ссылки
    'url_reklama'    => 'https://reklamatc.ru/',
    'url_kino'       => 'https://madagascarkino.ru/cheboksary',

    // 2ГИС (схема ТРЦ) и Яндекс
    'dgis_key'          => '',
    'dgis_object_id'    => '',
    'metrika_id'        => '30249687',
    'webmaster_meta'    => '',
    'yandex_maps_key'   => '',

    // Логотип и фавикон (пути к загруженным файлам). Пусто — используется условный логотип.
    'logo_path'      => '',
    'favicon_path'   => '',

    // Первый экран главной
    'hero_title'     => 'Мадагаскар — место, где хочется остаться',
    'hero_subtitle'  => 'Магазины, кафе, кино и развлечения для всей семьи',
    'hero_button'    => 'Смотреть акции',
    'hero_link'      => '/promotions/',
    'hero_video_mp4' => '/assets/video/hero-butterfly.mp4',
    'hero_video_webm'=> '/assets/video/hero-butterfly.webm',
    'hero_poster'    => '/assets/img/hero-poster',
];
