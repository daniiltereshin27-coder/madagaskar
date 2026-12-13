<?php
/**
 * Демо-данные для вёрстки и проверки до переноса контента с текущего сайта.
 * Слаги арендаторов совпадают с текущими адресами madagatc.ru; этажи, места и тексты — демонстрационные,
 * их заменит импорт (scripts/import/).
 * Даты акций и мероприятий считаются от сегодняшнего дня, чтобы демо не «протухало».
 */
declare(strict_types=1);

use App\Core\Str;

$d = static fn (int $days): string => date('Y-m-d', strtotime(($days >= 0 ? '+' : '') . $days . ' days'));
$dt = static fn (int $days, string $time): string => date('Y-m-d', strtotime(($days >= 0 ? '+' : '') . $days . ' days')) . ' ' . $time . ':00';
$img = static fn (string $name): string => '/uploads/demo/' . $name;

$week = static fn (string $h = '10:00–21:00'): string => json_encode(
    ['mon' => $h, 'tue' => $h, 'wed' => $h, 'thu' => $h, 'fri' => $h, 'sat' => $h, 'sun' => $h],
    JSON_UNESCAPED_UNICODE
);

// ---------- Разделы и категории ----------
$sections = [
    ['id' => 1, 'code' => 'shops', 'title' => 'Магазины', 'filter_label' => 'Подбор магазинов', 'all_label' => 'Все магазины', 'similar_label' => 'Похожие магазины', 'sort' => 1,
        'seo_title' => 'Магазины ТРЦ «Мадагаскар» в Чебоксарах', 'seo_description' => 'Магазины одежды, обуви, косметики, техники и товаров для дома в ТРЦ «Мадагаскар»: этажи, часы работы, акции.', 'seo_h1' => ''],
    ['id' => 2, 'code' => 'restaurants', 'title' => 'Еда', 'filter_label' => 'Подбор кафе', 'all_label' => 'Все кафе', 'similar_label' => 'Похожие заведения', 'sort' => 2,
        'seo_title' => 'Кафе и рестораны ТРЦ «Мадагаскар» в Чебоксарах', 'seo_description' => 'Кафе, рестораны, кофейни и фуд-корт ТРЦ «Мадагаскар»: где поесть, часы работы, акции.', 'seo_h1' => ''],
    ['id' => 3, 'code' => 'entertainment', 'title' => 'Развлечения', 'filter_label' => 'Подбор развлечений', 'all_label' => 'Все развлечения', 'similar_label' => 'Похожие развлечения', 'sort' => 3,
        'seo_title' => 'Развлечения для детей и взрослых в ТРЦ «Мадагаскар»', 'seo_description' => 'Батутный парк, детские площадки, VR и другие развлечения ТРЦ «Мадагаскар» в Чебоксарах.', 'seo_h1' => ''],
    ['id' => 4, 'code' => 'services', 'title' => 'Услуги', 'filter_label' => 'Подбор услуг', 'all_label' => 'Все услуги', 'similar_label' => 'Похожие услуги', 'sort' => 4,
        'seo_title' => 'Услуги в ТРЦ «Мадагаскар» в Чебоксарах', 'seo_description' => 'Аптека, ателье, автомойка и другие услуги в ТРЦ «Мадагаскар».', 'seo_h1' => ''],
];

$catTitles = [
    1 => ['Автотовары', 'Ювелирный салон', 'Сотовая связь', 'Товары для дома', 'Деньги и финансы', 'Интернет провайдер', 'Косметика',
        'Мужская одежда', 'Часы и аксессуары', 'Оптика', 'Услуги ремонта', 'Аптека', 'Алкоголь', 'Обувь', 'Подарки и сувениры',
        'Техника и электроника', 'Кассы', 'Продукты', 'Мебель', 'Нижнее белье', 'Кожгалантерея', 'Салон красоты', 'Игрушки',
        'Бижутерия', 'Книги', 'Парфюмерия', 'Туристическое агентство', 'Женская одежда', 'Цветы', 'Фейерверки',
        'Аксессуары для телефонов', 'Пункт доставки', 'Лотереи', 'Детская одежда', 'Студия загара'],
    2 => ['Кафе', 'Фастфуд', 'Кофейня', 'Суши', 'Десерты'],
    3 => ['Для детей', 'Активный отдых'],
    4 => ['Аптека', 'Ремонт', 'Автоуслуги', 'Лотереи', 'Другое'],
];
$categories = [];
$catId = [];
$cid = 0;
foreach ($catTitles as $sectionId => $titles) {
    sort($titles);
    foreach ($titles as $i => $title) {
        $cid++;
        $categories[] = ['id' => $cid, 'section_id' => $sectionId, 'title' => $title, 'slug' => Str::slug($title), 'sort' => $i];
        $catId[$sectionId][$title] = $cid;
    }
}

// ---------- Арендаторы: [слаг, название, этаж, место, категории, фото, сайт, телефон] ----------
$list = [
    1 => [
        ['acoola', 'Acoola', '2', '2-5', ['Детская одежда'], 'tenant-acoola', 'acoolakids.ru', '8 (8352) 59-00-60'],
        ['alltime', 'AllTime', '1', '1-12', ['Часы и аксессуары']],
        ['askona', 'Askona', '2', '2-20', ['Товары для дома', 'Мебель']],
        ['baden', 'Baden', '1', '1-8', ['Обувь']],
        ['chitay-gorod', 'Читай-город', '3', '3-4', ['Книги', 'Подарки и сувениры']],
        ['chudo-detki', 'Чудо-детки', '3', '3-10', ['Детская одежда', 'Игрушки'], 'tenant-chudo-detki'],
        ['colin-s', "Colin's", '2', '2-14', ['Мужская одежда', 'Женская одежда']],
        ['cozy-home', 'Cozy Home', '3', '3-15', ['Товары для дома']],
        ['crockid', 'Crockid', '2', '2-7', ['Детская одежда'], 'tenant-crockid'],
        ['demix', 'Demix', '2', '2-16', ['Обувь', 'Мужская одежда']],
        ['ekonika', 'Ekonika', '1', '1-5', ['Обувь', 'Кожгалантерея']],
        ['elis', 'Elis', '2', '2-11', ['Женская одежда']],
        ['familia', 'Familia', '2', '2-1', ['Женская одежда', 'Мужская одежда', 'Товары для дома']],
        ['gamma-d-oro', "Gamma D'oro", '1', '1-3', ['Ювелирный салон']],
        ['gibbon', 'Gibbon', '2', '2-8', ['Детская одежда'], 'tenant-gibbon'],
        ['gloria-jeans', 'Gloria Jeans', '1', '1-15', ['Женская одежда', 'Мужская одежда', 'Детская одежда']],
        ['henderson', 'Henderson', '1', '1-10', ['Мужская одежда']],
        ['kari', 'Kari', '3', '3-2', ['Обувь']],
        ['magnit', 'Магнит', '1', '1-1', ['Продукты']],
        ['mts', 'МТС', '1', '1-20', ['Сотовая связь', 'Техника и электроника']],
        ['ostin', "O'stin", '2', '2-3', ['Женская одежда', 'Мужская одежда']],
        ['rigla', 'Ригла', '1', '1-22', ['Аптека']],
        ['serginnetti', 'Serginnetti', '1', '1-6', ['Женская одежда']],
        ['sokolov', 'Sokolov', '1', '1-4', ['Ювелирный салон', 'Бижутерия']],
        ['top-top', 'Топ-Топ', '2', '2-9', ['Детская одежда', 'Обувь'], 'tenant-top-top'],
        ['yakhont', 'Яхонт', '1', '1-2', ['Ювелирный салон']],
        ['yves-rocher', 'Yves Rocher', '1', '1-18', ['Косметика', 'Парфюмерия']],
        ['zolla', 'Zolla', '2', '2-2', ['Женская одежда', 'Мужская одежда']],
    ],
    2 => [
        ['burger-king', 'Burger King', '4', '4-1', ['Фастфуд']],
        ['coffe-like', 'Coffee Like', '2', 'о2-6', ['Кофейня']],
        ['coffe-like-4-etazh', 'Coffee Like', '4', 'о4-1', ['Кофейня']],
        ['sushi-market', 'Суши Маркет', '4', '4-5', ['Суши']],
        ['kafe-varenik', 'Кафе «Вареник»', '4', '4-3', ['Кафе']],
        ['restoran-khinkali', 'Ресторан «Хинкали»', '4', '4-8', ['Кафе']],
        ['don-donuts', 'Don Donuts', '4', '4-6', ['Десерты']],
        ['domashnie-tortiki', 'Домашние тортики', '3', '3-20', ['Десерты']],
        ['fresh-bar', 'Fresh Bar', '2', 'о2-2', ['Кофейня']],
    ],
    3 => [
        ['razgon', 'Активный парк Razgon', '4', '4-10', ['Активный отдых', 'Для детей'], null],
        ['veselyy-gorodok', 'Весёлый городок', '4', '4-12', ['Для детей']],
        ['tri-pingvina', 'Три пингвина', '4', '4-14', ['Для детей']],
        ['vr-razgon', 'VR Razgon', '4', '4-11', ['Активный отдых']],
    ],
    4 => [
        ['apteka-rigla', 'Аптека «Ригла»', '1', '1-22', ['Аптека']],
        ['atele-granat', 'Ателье «Гранат»', '3', '3-25', ['Ремонт']],
        ['avtomoyka-s-class', 'Автомойка S-Class', 'park', 'П-1', ['Автоуслуги']],
        ['stoloto', 'Столото', '1', '1-24', ['Лотереи']],
        ['yamoguchiy', 'Ямогучий', '3', '3-26', ['Другое']],
    ],
];

$descriptions = [
    'acoola' => '<p>Acoola — бренд модной детской одежды и аксессуаров для детей и подростков. В коллекциях — актуальные тренды, удобные фасоны и яркие решения для школы, прогулок, спорта и особых случаев.</p><p>Мы создаём стильную и комфортную одежду, в которой детям удобно расти, учиться, активно отдыхать и выражать свою индивидуальность.</p>',
    'razgon' => '<p>Активный парк Razgon — батуты, поролоновая яма, скалодром и полоса препятствий. Подходит для детей от 3 лет и взрослых, есть инструкторы и зона для родителей.</p>',
    'veselyy-gorodok' => '<p>Детская игровая площадка с лабиринтом, горками и сухим бассейном. Для малышей — отдельная мягкая зона.</p>',
];
$photos = ['razgon' => '/assets/img/kids-trampoline', 'veselyy-gorodok' => '/assets/img/kids-playground'];

// ID организаций в 2ГИС для схемы этажей (scripts/import/dgis.php)
$dgis = [
    'acoola' => '70000001023834202',
    'askona' => '70000001030691763',
    'baden' => '70000001006753269',
    'chitay-gorod' => '70000001006755094',
    'coffe-like' => '70000001034532743',
    'coffe-like-4-etazh' => '70000001034532743',
    'colin-s' => '7459615163924143',
    'crockid' => '70000001032612991',
    'don-donuts' => '70000001027670293',
    'ekonika' => '7459615163916696',
    'elis' => '7459615163916723',
    'familia' => '70000001026877361',
    'gloria-jeans' => '7459615163916732',
    'henderson' => '7459615163919191',
    'kari' => '7459615163917935',
    'magnit' => '7459615163917851',
    'mts' => '7459615163921559',
    'ostin' => '7459615163917387',
    'razgon' => '70000001020352162',
    'rigla' => '70000001019017800',
    'top-top' => '70000001023771738',
    'tri-pingvina' => '7459615163912212',
    'yves-rocher' => '70000001026566013',
    'zolla' => '7459615163916719',
];

$tenants = [];
$tenantCategory = [];
$tenantId = [];
$tid = 0;
foreach ($list as $sectionId => $rows) {
    foreach ($rows as $i => $r) {
        $tid++;
        [$slug, $title, $floor, $place, $cats] = $r;
        $photo = isset($r[5]) && $r[5] ? $img($r[5]) : ($photos[$slug] ?? '');
        $catLower = mb_strtolower($cats[0]);
        $floorText = $floor === 'park' ? 'уличный парк' : $floor . ' этаж';
        $tenants[] = [
            'id' => $tid,
            'section_id' => $sectionId,
            'slug' => $slug,
            'title' => $title,
            'floor' => $floor,
            'place' => $place,
            'logo' => is_file(dirname(__DIR__) . "/public/uploads/logos/{$slug}.webp") ? "/uploads/logos/{$slug}.webp" : '',  // scripts/import/logos.php
            'photo' => $photo,
            'scheme_id' => $dgis[$slug] ?? '',
            'excerpt' => '',
            'description' => $descriptions[$slug] ?? "<p>$title — {$catLower} в ТРЦ «Мадагаскар», {$floorText}. Подробное описание появится после переноса контента с текущего сайта.</p>",
            'phone' => $r[7] ?? '',
            'hours' => $sectionId === 2 ? $week('10:00–22:00') : $week(),
            'website' => $r[6] ?? '',
            'socials' => $slug === 'acoola' ? json_encode(['vk' => 'https://vk.com/acoolakids']) : '{}',
            'tags' => implode(', ', array_map('mb_strtolower', $cats)),
            'active' => 1,
            'sort' => $i,
            'created_at' => date('Y-m-d H:i:s', strtotime('-' . (200 - $tid) . ' days')),
        ];
        foreach ($cats as $c) {
            $tenantCategory[] = ['tenant_id' => $tid, 'category_id' => $catId[$sectionId][$c]];
        }
        $tenantId[$slug] = $tid;
    }
}

// «Показывать на главной»: в магазинах, еде и развлечениях — по 8 арендаторов, сначала с фото
foreach ([1, 2, 3] as $sid) {
    $pick = array_filter($tenants, static fn ($t) => $t['section_id'] === $sid);
    usort($pick, static fn ($x, $y) => [$x['photo'] === '' ? 1 : 0, $x['sort'] ?? 0, $x['title']] <=> [$y['photo'] === '' ? 1 : 0, $y['sort'] ?? 0, $y['title']]);
    $ids = array_column(array_slice($pick, 0, 8), 'id');
    foreach ($tenants as &$t) {
        if (in_array($t['id'], $ids, true)) {
            $t['on_home'] = 1;
        }
    }
    unset($t);
}

// ---------- Акции ----------
$promo = static function (string $slug, string $title, ?string $tenant, int $from, int $to, string $image, string $body = '', string $subtitle = '') use ($d, $img, $tenantId): array {
    return [
        'slug' => $slug, 'title' => $title, 'subtitle' => $subtitle, 'image' => $img($image),
        'tenant_id' => $tenant ? $tenantId[$tenant] : null, 'date_from' => $d($from), 'date_to' => $d($to),
        'body' => $body ?: '<p>Подробности акции уточняйте в магазине. Количество товара ограничено.</p>', 'active' => 1, 'archived' => 0,
    ];
};
$promotions = [
    $promo('sezonnye-skidki-v-magazinakh-trts', 'Сезонные скидки в магазинах ТРЦ', null, -6, 14, 'promo-bags',
        '<p>Скидки до 50% в магазинах одежды, обуви и товаров для дома. Список участников — на стойке информации на 1 этаже.</p>'),
    $promo('dni-vygody-v-yakhont', 'Дни выгоды в Яхонт', 'yakhont', -3, 14, 'promo-jewelry',
        '<p>В магазине «Яхонт» — дни выгоды! Действуют специальные скидки на ювелирные украшения из золота, серебра и с драгоценными камнями.</p><p>Выбирайте кольца, серьги, подвески и браслеты по привлекательным ценам и порадуйте себя или близких особенным подарком.</p><p>Подробности акции, ассортимент товаров и условия уточняйте в магазине «Яхонт» на 1 этаже ТРЦ «Мадагаскар».</p>',
        'Скидки на ювелирные украшения'),
    $promo('skidki-na-kosmetiku', 'Скидки на косметику до 30%', 'yves-rocher', -1, 16, 'promo-cosmetics'),
    $promo('vtoroy-roll-v-podarok', 'Второй ролл в подарок', 'sushi-market', -10, 25, 'promo-sushi'),
    $promo('skidka-20-na-zimnyuyu-obuv', 'Скидка 20% на зимнюю обувь', 'kari', -5, 13, 'promo-boots'),
    $promo('novogodnie-podarki', 'Новогодние подарки', 'chitay-gorod', 3, 25, 'promo-books'),
    $promo('skidki-na-igrushki', 'Скидки на игрушки до 25%', 'chudo-detki', -4, 10, 'promo-toys'),
    $promo('kofe-po-spetsialnoy-tsene', 'Кофе по специальной цене', 'coffe-like', -2, 24, 'promo-coffee'),
    $promo('skidki-na-domashniy-tekstil', 'Скидки на домашний текстиль до 40%', 'cozy-home', -6, 25, 'promo-textile'),
    // Прошедшая акция — проверка автоархива
    $promo('osennyaya-kollektsiya-ekonika-premium', 'Осенняя коллекция Ekonika Premium', 'ekonika', -60, -10, 'promo-boots'),
];

// ---------- Мероприятия ----------
$event = static function (string $slug, string $title, string $startsAt, string $image, string $body, int $lottery = 0, string $time = '') use ($img): array {
    return ['slug' => $slug, 'title' => $title, 'starts_at' => $startsAt, 'time_text' => $time, 'place' => 'Атриум, 1 этаж',
        'image' => $img($image), 'body' => $body, 'lottery' => $lottery, 'active' => 1];
};
$events = [
    $event('zimnyaya-skazka-v-madagaskare', 'Зимняя сказка в Мадагаскаре', $dt(5, '12:00'), 'event-winter-tale',
        '<p>Приглашаем вас на волшебную праздничную программу «Зимняя сказка в Мадагаскаре»! В этот день наш торгово-развлекательный центр превратится в настоящую зимнюю страну: вас ждут встреча с Дедом Морозом и Снегурочкой, увлекательное интерактивное шоу, весёлые конкурсы, подарки и море новогоднего настроения.</p><p>Праздник подойдёт для всей семьи: дети смогут поучаствовать в играх и мастер-классах, сделать яркие фотографии в тематической фотозоне, а родители — насладиться атмосферой волшебства и провести время вместе с близкими.</p>',
        1, 'с 12:00 до 16:00'),
    $event('spektakl-dlya-detey', 'Спектакль для детей', $dt(12, '13:00'), 'event-kids-show',
        '<p>Весёлый спектакль с любимыми сказочными героями для детей от 3 лет. Вход свободный.</p>'),
    $event('master-klass-po-yelochnym-igrushkam', 'Мастер-класс по ёлочным игрушкам', $dt(3, '15:00'), 'event-master-class',
        '<p>Распишем ёлочные шары вместе с художником. Все материалы предоставим, нужна только хорошая фантазия.</p>'),
    $event('novogodniy-rozygrysh-podarkov', 'Новогодний розыгрыш подарков', $dt(20, '17:00'), 'event-snow-queen',
        '<p>Совершайте покупки от 2000 ₽, регистрируйте чеки и участвуйте в розыгрыше призов от магазинов ТРЦ.</p>', 1),
    $event('den-rozhdeniya-madagaskar', 'День рождения Мадагаскара', $dt(-22, '12:00'), 'event-birthday',
        '<p>Праздничная программа, торт и подарки для гостей в честь дня рождения ТРЦ.</p>'),
    $event('kontsert-v-madagaskare', 'Концерт в Мадагаскаре', $dt(-15, '18:00'), 'event-concert',
        '<p>Живой концерт в атриуме: поп-хиты и любимые песни.</p>'),
    $event('paskhalnaya-yarmarka', 'Пасхальная ярмарка', $dt(-230, '11:00'), 'event-easter',
        '<p>Ярмарка ремесленников, куличи, роспись яиц и мастер-классы для детей.</p>'),
];
$eventImages = [];
foreach ([1, 2, 3, 4] as $i) {
    $eventImages[] = ['event_id' => 1, 'image' => $img('event-gallery-' . $i), 'sort' => $i];
}

// ---------- Баннеры ----------
$banners = [
    ['place' => 'hero', 'title' => '«Зимняя сказка» 12 декабря в Мадагаскаре', 'image' => '/uploads/banners/banner-winter', 'link' => '/events/zimnyaya-skazka-v-madagaskare/', 'sort' => 1, 'active' => 1],
    ['place' => 'hero', 'title' => 'Семейный уикенд в Мадагаскаре', 'image' => '/uploads/banners/banner-family', 'link' => '/events/', 'sort' => 2, 'active' => 1],
    ['place' => 'carousel', 'title' => 'Большие скидки в любимых магазинах', 'image' => '/uploads/banners/banner-sale', 'link' => '/promotions/', 'sort' => 1, 'active' => 1],
    ['place' => 'carousel', 'title' => 'Семейный уикенд в Мадагаскаре', 'image' => '/uploads/banners/banner-family', 'link' => '/events/', 'sort' => 2, 'active' => 1],
    ['place' => 'carousel', 'title' => '«Зимняя сказка» 12 декабря', 'image' => '/uploads/banners/banner-winter', 'link' => '/events/zimnyaya-skazka-v-madagaskare/', 'sort' => 3, 'active' => 1],
    ['place' => 'carousel', 'title' => 'Большие скидки — до 30%', 'image' => '/uploads/banners/banner-sale', 'link' => '/promotions/', 'sort' => 4, 'active' => 1],
];

// ---------- Главная: «Для покупателей» и «Детям» ----------
$homeBlocks = [
    ['type' => 'shoppers', 'title' => 'Бесплатная парковка', 'text' => '520 машиномест у входа в ТРЦ', 'icon' => 'square-parking', 'tone' => 'sky', 'link' => '/contacts/#parking', 'sort' => 1],
    ['type' => 'shoppers', 'title' => 'Wi-Fi', 'text' => 'Бесплатный интернет на всех этажах', 'icon' => 'wifi', 'tone' => 'lavender', 'link' => '', 'sort' => 2],
    ['type' => 'shoppers', 'title' => 'Комната матери и ребёнка', 'text' => 'Пеленальный столик и место для кормления', 'icon' => 'baby', 'tone' => 'rose', 'link' => '', 'sort' => 3],
    ['type' => 'shoppers', 'title' => 'Банкоматы', 'text' => 'Банкоматы крупных банков на 1 этаже', 'icon' => 'banknote', 'tone' => 'mint', 'link' => '', 'sort' => 4],
    ['type' => 'shoppers', 'title' => 'Детские зоны отдыха', 'text' => 'Игровые площадки и развлечения для детей на 4 этаже', 'icon' => 'toy-brick', 'tone' => 'peach', 'link' => '/entertainment/', 'sort' => 5],
    ['type' => 'shoppers', 'title' => 'Эксклюзивные магазины', 'text' => 'Одежда, обувь, украшения и товары для дома известных брендов', 'icon' => 'shopping-bag', 'tone' => 'lemon', 'link' => '/shops/', 'sort' => 6],
    ['type' => 'kids', 'title' => 'Весёлый городок — 4 этаж', 'text' => 'Лабиринты, горки и сухой бассейн. Пока дети играют, родители могут выпить кофе рядом.', 'image' => '/assets/img/kids-playground', 'link' => '/entertainment/veselyy-gorodok/', 'sort' => 1],
    ['type' => 'kids', 'title' => 'Батутный парк Razgon — 4 этаж', 'text' => 'Батуты, поролоновая яма и полоса препятствий — энергии хватит на весь день.', 'image' => '/assets/img/kids-trampoline', 'link' => '/entertainment/razgon/', 'sort' => 2],
    ['type' => 'kids', 'title' => 'Детские магазины — 2 и 3 этаж', 'text' => 'Одежда, обувь и игрушки для детей любого возраста — от первых шагов до школы.', 'image' => '/assets/img/kids-stores', 'link' => '/shops/?cat=detskaya-odezhda', 'sort' => 3],
    ['type' => 'kids', 'title' => 'Комната матери и ребёнка — 3 этаж', 'text' => 'Тихое место, где можно покормить и переодеть малыша.', 'image' => '/assets/img/kids-mother-room', 'link' => '', 'sort' => 4],
];
foreach ($homeBlocks as &$b) {
    $b += ['icon' => '', 'tone' => 'peach', 'image' => '', 'active' => 1];
}
unset($b);

// ---------- Страница «Арендаторам» ----------
$tenantPage = [
    'hero_title' => 'Аренда в ТРЦ «Мадагаскар»',
    'hero_subtitle' => 'Мы заинтересованы в успехе наших партнёров, поэтому предлагаем индивидуальные условия каждому арендатору',
    'hero_button' => 'Заявка на аренду',
    'hero_image' => '/assets/img/rent/rent-facade',
    // Тексты и цифры — со страницы «Арендаторам» текущего сайта
    'about_title' => 'Яркий бренд с грамотной концепцией',
    'about_text' => '<p>Яркий, амбициозный, привлекающий внимание — это торгово-развлекательный центр «Мадагаскар».</p>'
        . '<p>ТРЦ расположен в Новоюжном районе Чебоксар, где живут 290 000 человек. Каждый день к нам приходят 12 500 посетителей, а за месяц — 400 000 постоянных покупателей.</p>'
        . '<p>«Мадагаскар» — это новые тенденции моды, стиль и магазины, которые есть только у нас. Модные показы брендов, свет софитов, открытые и закрытые вечеринки.</p>'
        . '<p>А ещё — остров детства и незабываемых впечатлений. На 4 этаже — зона развлечений с самым большим в Чебоксарах батутным парком Razgon и VR-парком. Самые классные дни рождения и праздники — у нас!</p>',
    'about_signature' => 'Ждём каждый день. С любовью, ваш ТРЦ «Мадагаскар»',
    'about_images' => ['/assets/img/rent/rent-atrium', '/assets/img/rent/rent-atrium-2'],
    'stats' => [
        ['value' => '2012', 'label' => 'год открытия ТРЦ'],
        ['value' => '43 000+ м²', 'label' => 'позитивных покупок и развлечений'],
        ['value' => '25 500 м²', 'label' => 'торговой площади'],
        ['value' => '140+', 'label' => 'арендаторов на 4 этажах'],
        ['value' => '12 500', 'label' => 'посетителей в сутки'],
        ['value' => '400 000', 'label' => 'покупателей в месяц'],
        ['value' => '520', 'label' => 'машиномест на 2-уровневом паркинге'],
        ['value' => '60 000+', 'label' => 'подписчиков в соцсетях'],
    ],
    'advantages' => [
        ['icon' => 'butterfly', 'title' => 'Яркая концепция и нестандартный маркетинг', 'text' => 'Модные показы, праздники и вечеринки — о «Мадагаскаре» говорят в городе'],
        ['icon' => 'car', 'title' => 'Удобная дорожная развязка', 'text' => 'Новоюжный район на 290 000 жителей и бесплатная парковка на 520 мест'],
        ['icon' => 'users', 'title' => '12 500 посетителей в сутки', 'text' => 'Около 400 000 покупателей приходят к нам каждый месяц'],
        ['icon' => 'shield-check', 'title' => '100% заполненность площадей', 'text' => 'Все торговые помещения заняты — покупатели приходят в живой ТРЦ'],
        ['icon' => 'map-pinned', 'title' => 'Понятная планировка без мёртвых зон', 'text' => 'Покупатели легко находят любой магазин на четырёх этажах'],
        ['icon' => 'gamepad-2', 'title' => 'Крупнейшая зона отдыха и развлечений в городе', 'text' => 'Батутный парк Razgon, VR, кинотеатр и детские площадки на 4 этаже'],
    ],
    'tenants' => ['magnit', 'ostin', 'askona', 'chitay-gorod', 'crockid', 'acoola', 'henderson', 'zolla'],
    'gallery' => array_map(static fn ($i) => "/assets/img/rent/rent-photo-$i", range(1, 8)),
    'manager_title' => 'Менеджер по аренде',
    'manager_text'  => 'Расскажем о свободных помещениях и условиях аренды, пришлём планировки.',
    'manager_phone' => '8 (8352) 24-24-30',
    'manager_email' => 'broker@madagatc.ru',
    'profiles' => ['Одежда и обувь', 'Детские товары', 'Еда и напитки', 'Развлечения', 'Услуги', 'Товары для дома', 'Другое'],
];

// ---------- Страница «Реклама» (ТЗ «Реклама в ТРЦ»; фото площадок — демо, заменить реальными) ----------
$advPage = [
    'hero_title' => 'Реклама в ТРЦ «Мадагаскар»',
    'hero_subtitle' => 'Ваш бренд увидят 12 500 человек в день — в самом семейном ТРЦ Чебоксар',
    'hero_button' => 'Оставить заявку',
    'hero_button_kit' => 'Скачать медиакит',
    'hero_image' => '/assets/img/adv/adv-hero',
    'stats_title' => 'Аудитория ТРЦ в цифрах',
    'stats' => [
        ['value' => '12 500', 'label' => 'посетителей в сутки'],
        ['value' => '400 000', 'label' => 'покупателей в месяц'],
        ['value' => '290 000', 'label' => 'жителей Новоюжного района'],
        ['value' => '60 000+', 'label' => 'подписчиков в соцсетях ТРЦ'],
        ['value' => '520', 'label' => 'машиномест на парковке'],
        ['value' => '140+', 'label' => 'арендаторов на 4 этажах'],
    ],
    'formats_title' => 'Рекламные форматы',
    'why_title' => 'Почему у нас',
    'why' => [
        ['icon' => 'users', 'title' => 'Семейная аудитория', 'text' => 'Родители с детьми приходят на весь день'],
        ['icon' => 'shopping-bag', 'title' => 'Покупатели, готовые тратить', 'text' => 'Люди приходят за покупками, а не просто мимо'],
        ['icon' => 'coins', 'title' => 'Формат под любой бюджет', 'text' => 'От поста в соцсетях до экрана в атриуме'],
        ['icon' => 'key-round', 'title' => 'Под ключ', 'text' => 'Поможем с макетом и пришлём фотоотчёт'],
    ],
    'steps_title' => 'Как это работает',
    'steps' => [
        ['title' => 'Заявка', 'text' => 'Оставьте заявку или позвоните'],
        ['title' => 'Подбор', 'text' => 'Предложим формат, место и даты'],
        ['title' => 'Макет', 'text' => 'Согласуем макет и запуск'],
        ['title' => 'Размещение', 'text' => 'Запускаем и присылаем отчёт'],
    ],
    'form_title' => 'Заявка на рекламу',
    'manager_title' => 'Менеджер по рекламе',
    'manager_text'  => 'Подберём формат и место под вашу задачу, пришлём цены и свободные даты.',
    'manager_phone' => '8 (8352) 24-24-30',
    'manager_email' => 'info@madagatc.ru',
    'mediakit' => '',
    'mediakit_title' => 'Медиакит ТРЦ',
    'email_requests' => '',
];
$advFormats = [];
foreach ([
    ['adv-screens', 'Видеоэкраны в атриуме', 'Ролики до 30 секунд в самом людном месте ТРЦ'],
    ['adv-promo', 'Промо-стойки и дегустации', 'Живой контакт с покупателями на этажах'],
    ['adv-escalator', 'Брендирование эскалаторов и лифтов', 'Ваш бренд по пути в магазины'],
    ['adv-totem', 'Цифровые стойки на этажах', 'Экраны у входов и в зонах навигации'],
    ['adv-social', 'Соцсети ТРЦ', 'Посты и сторис для 60 000+ подписчиков'],
    ['adv-events', 'Мероприятия и розыгрыши', 'Партнёрство в праздниках ТРЦ'],
] as $i => [$photo, $title, $text]) {
    $advFormats[] = ['title' => $title, 'text' => $text, 'image' => '/assets/img/adv/' . $photo, 'sort' => ($i + 1) * 10, 'active' => 1];
}

// ---------- Страницы ----------
$privacy = <<<'HTML'
<p><strong>Текст политики предоставляет заказчик.</strong> Ниже — структура документа, которую нужно заполнить и проверить у юриста.</p>
<h2>1. Общие положения</h2>
<p>Настоящая политика определяет порядок обработки персональных данных посетителей сайта madagatc.ru и меры по их защите в соответствии с Федеральным законом № 152-ФЗ «О персональных данных».</p>
<h2>2. Оператор</h2>
<p>Наименование, ИНН, ОГРН и адрес оператора персональных данных.</p>
<h2>3. Какие данные мы обрабатываем</h2>
<p>Имя, номер телефона, адрес электронной почты, номер чека и иные данные, которые посетитель указывает в формах сайта; данные о посещении сайта, собираемые сервисом Яндекс Метрика.</p>
<h2>4. Цели обработки</h2>
<p>Ответ на обращения, оформление заявок на аренду и видеопоздравления, участие в розыгрышах, рассылка новостей ТРЦ (с согласия посетителя), улучшение работы сайта.</p>
<h2>5. Сроки и порядок хранения</h2>
<p>Сроки хранения, порядок уничтожения данных и отзыва согласия.</p>
<h2>6. Права посетителя</h2>
<p>Порядок получения сведений об обработке, уточнения и удаления данных. Контакт для обращений: info@madagatc.ru.</p>
HTML;
// Системные страницы — только для SEO-полей из админки (тексты у них в своих разделах)
$pages = [
    ['slug' => 'home', 'title' => 'Главная', 'body' => null, 'active' => 1],
    ['slug' => 'promotions', 'title' => 'Акции', 'body' => null, 'active' => 1],
    ['slug' => 'events', 'title' => 'Мероприятия', 'body' => null, 'active' => 1],
    ['slug' => 'tenant', 'title' => 'Арендаторам', 'body' => null, 'active' => 1],
    ['slug' => 'advertising', 'title' => 'Реклама', 'body' => null, 'active' => 1,
        'seo_title' => 'Реклама в ТРЦ «Мадагаскар»',
        'seo_description' => 'Реклама в ТРЦ «Мадагаскар» в Чебоксарах: видеоэкраны, промо-стойки, брендирование, соцсети и мероприятия. 12 500 посетителей в сутки. Оставьте заявку.',
        'seo_h1' => 'Реклама в ТРЦ «Мадагаскар»'],
    ['slug' => 'contacts', 'title' => 'Контакты', 'body' => null, 'active' => 1],
    ['slug' => 'privacy', 'title' => 'Политика обработки персональных данных', 'body' => $privacy, 'active' => 1],
];

return [
    'sections' => $sections,
    'categories' => $categories,
    'tenants' => $tenants,
    'tenant_category' => $tenantCategory,
    'tenant_images' => [
        ['tenant_id' => $tenantId['acoola'], 'image' => $img('tenant-acoola'), 'sort' => 1],
    ],
    'promotions' => $promotions,
    'events' => $events,
    'event_images' => $eventImages,
    'banners' => $banners,
    'home_blocks' => $homeBlocks,
    'tenant_page' => [['id' => 1, 'data' => json_encode($tenantPage, JSON_UNESCAPED_UNICODE)]],
    'adv_page' => [['id' => 1, 'data' => json_encode($advPage, JSON_UNESCAPED_UNICODE)]],
    'adv_formats' => $advFormats,
    'pages' => $pages,
];
