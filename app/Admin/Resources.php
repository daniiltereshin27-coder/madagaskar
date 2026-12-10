<?php
declare(strict_types=1);

namespace App\Admin;

use App\Core\DB;
use App\Models\Event;
use App\Models\Promotion;
use App\Models\Section;

/**
 * Описание разделов админки: таблица, колонки списка, фильтры и поля формы.
 * По этому описанию работает один общий CRUD (ResourceController) — новый раздел добавляется здесь же.
 *
 * Типы полей: text, textarea, html (визуальный редактор), number, checkbox, date, datetime, select, multiselect,
 * slug, image, gallery, file, hours, socials, password, url, seo (раскрывается в title/description/H1).
 */
final class Resources
{
    public const TONES = ['peach' => 'Персиковый', 'lemon' => 'Лимонный', 'lavender' => 'Лавандовый', 'sky' => 'Голубой', 'mint' => 'Мятный', 'rose' => 'Розовый'];
    public const AGES = ['0+' => '0+', '6+' => '6+', '12+' => '12+', '16+' => '16+', '18+' => '18+'];

    public static function get(string $name): ?array
    {
        $all = self::all();
        return isset($all[$name]) ? $all[$name] + ['name' => $name] : null;
    }

    public static function all(): array
    {
        $yes = static fn ($v) => (int) $v === 1 ? '<span class="pill pill--ok">Да</span>' : '<span class="pill">Нет</span>';
        $onOff = static fn (array $r) => (int) $r['active'] === 1 ? '<span class="pill pill--ok">Показывается</span>' : '<span class="pill">Скрыт</span>';
        $thumb = static fn (?string $img) => $img ? '<img class="thumb" src="' . e(Uploads::preview($img)) . '" alt="" loading="lazy">' : '<span class="thumb thumb--empty"></span>';

        return [
            // ---------------------------------------------------------------- Арендаторы
            'tenants' => [
                'title'   => 'Арендаторы',
                'one'     => 'арендатора',
                'table'   => 'tenants',
                'from'    => 'tenants t JOIN sections s ON s.id = t.section_id',
                'select'  => 't.*, s.title AS section_title, s.code AS section_code',
                'alias'   => 't',
                'order'   => 's.sort, t.title',
                'search'  => ['t.title', 't.tags', 't.place'],
                'filters' => [
                    'section' => ['label' => 'Раздел', 'where' => 't.section_id = ?', 'options' => self::sectionOptions(...)],
                    'floor'   => ['label' => 'Этаж', 'where' => 't.floor = ?', 'options' => static fn () => Section::FLOORS],
                    'active'  => ['label' => 'Статус', 'where' => 't.active = ?', 'options' => static fn () => ['1' => 'Показываются', '0' => 'Скрыты']],
                ],
                'columns' => [
                    ['', static fn ($r) => $r['logo'] ? '<img class="thumb thumb--logo" src="' . e($r['logo']) . '" alt="">' : '<span class="thumb thumb--empty"></span>'],
                    ['Название', static fn ($r) => '<b>' . e($r['title']) . '</b>'],
                    ['Раздел', static fn ($r) => e($r['section_title'])],
                    ['Этаж и место', static fn ($r) => e(Section::floorLabel($r['floor']) . ($r['place'] !== '' ? ' · ' . $r['place'] : ''))],
                    ['На сайте', $onOff],
                ],
                'url' => static fn ($r) => isset($r['section_code']) ? '/' . $r['section_code'] . '/' . $r['slug'] . '/' : null,
                'fields' => [
                    ['group' => 'Основное'],
                    ['name' => 'title', 'label' => 'Название', 'type' => 'text', 'required' => true, 'col' => 'half'],
                    ['name' => 'slug', 'label' => 'Адрес страницы (ЧПУ)', 'type' => 'slug', 'source' => 'title', 'scope' => 'section_id', 'col' => 'half',
                        'help' => 'Латиница, цифры и дефис. Пусто — создастся из названия. Меняйте осторожно: старый адрес перестанет открываться.'],
                    ['name' => 'section_id', 'label' => 'Раздел', 'type' => 'select', 'required' => true, 'options' => self::sectionOptions(...), 'col' => 'half'],
                    ['name' => 'categories', 'label' => 'Категории', 'type' => 'multiselect',
                        'pivot' => ['table' => 'tenant_category', 'fk' => 'tenant_id', 'key' => 'category_id'],
                        'filter_by' => 'section_id',
                        'grouped' => static function (): array {
                            $out = [];
                            foreach (DB::all('SELECT c.id, c.title, c.section_id, s.title AS section FROM categories c JOIN sections s ON s.id = c.section_id ORDER BY s.sort, c.sort, c.title') as $c) {
                                $out[$c['section_id']]['title'] = $c['section'];
                                $out[$c['section_id']]['items'][$c['id']] = $c['title'];
                            }
                            return $out;
                        },
                        'help' => 'Показаны категории выбранного раздела.'],
                    ['name' => 'floor', 'label' => 'Этаж', 'type' => 'select', 'required' => true, 'options' => static fn () => Section::FLOORS, 'col' => 'third'],
                    ['name' => 'place', 'label' => 'Место', 'type' => 'text', 'col' => 'third', 'help' => 'Номер помещения на схеме, например 2-14'],
                    ['name' => 'scheme_id', 'label' => 'ID организации в 2ГИС', 'type' => 'text', 'col' => 'third', 'help' => 'Номер из ссылки 2gis.ru/…/firm/НОМЕР — «Показать на схеме» сразу откроет магазин'],
                    ['group' => 'Картинки'],
                    ['name' => 'logo', 'label' => 'Логотип', 'type' => 'image', 'dir' => 'logos', 'single' => true, 'logo' => true, 'col' => 'half',
                        'help' => 'PNG или JPG от 400 px по ширине. Однотонный фон (белый или цветная плашка) убирается автоматически.'],
                    ['name' => 'photo', 'label' => 'Главное фото', 'type' => 'image', 'dir' => 'tenants', 'col' => 'half',
                        'help' => 'Фото магазина для карточки и страницы, от 1280 px по ширине.'],
                    ['name' => 'gallery', 'label' => 'Галерея', 'type' => 'gallery', 'dir' => 'tenants', 'table' => 'tenant_images', 'fk' => 'tenant_id'],
                    ['group' => 'Описание'],
                    ['name' => 'excerpt', 'label' => 'Коротко (для карточки и поиска)', 'type' => 'textarea', 'rows' => 2, 'max' => 500],
                    ['name' => 'description', 'label' => 'Описание', 'type' => 'html'],
                    ['group' => 'Контакты и режим работы'],
                    ['name' => 'phone', 'label' => 'Телефон', 'type' => 'text', 'col' => 'half'],
                    ['name' => 'website', 'label' => 'Сайт', 'type' => 'url', 'col' => 'half'],
                    ['name' => 'hours', 'label' => 'Часы работы', 'type' => 'hours',
                        'help' => 'Пусто — по режиму ТРЦ. Для выходного дня напишите «выходной».'],
                    ['name' => 'socials', 'label' => 'Соцсети', 'type' => 'socials'],
                    ['name' => 'tags', 'label' => 'Слова для поиска', 'type' => 'text',
                        'help' => 'Через запятую: что ещё ищут по этому магазину (бренды, товары, старые названия).'],
                    ['group' => 'Показ'],
                    ['name' => 'active', 'label' => 'Показывать на сайте', 'type' => 'checkbox', 'default' => 1, 'col' => 'half'],
                    ['name' => 'sort', 'label' => 'Порядок', 'type' => 'number', 'default' => 0, 'col' => 'half', 'help' => 'Меньше — выше в списке «по умолчанию».'],
                    ['name' => 'seo', 'type' => 'seo'],
                ],
                'after_save' => static function (int $id, array $row): void {
                    // Категории только своего раздела
                    DB::query('DELETE FROM tenant_category WHERE tenant_id = ? AND category_id IN (SELECT id FROM categories WHERE section_id <> ?)', [$id, (int) $row['section_id']]);
                },
            ],

            // ---------------------------------------------------------------- Категории
            'categories' => [
                'title'   => 'Категории',
                'one'     => 'категорию',
                'table'   => 'categories',
                'from'    => 'categories c JOIN sections s ON s.id = c.section_id',
                'select'  => 'c.*, s.title AS section_title, (SELECT COUNT(*) FROM tenant_category tc WHERE tc.category_id = c.id) AS tenants_count',
                'alias'   => 'c',
                'order'   => 's.sort, c.sort, c.title',
                'search'  => ['c.title'],
                'per_page'=> 200,
                'filters' => ['section' => ['label' => 'Раздел', 'where' => 'c.section_id = ?', 'options' => self::sectionOptions(...)]],
                'columns' => [
                    ['Название', static fn ($r) => '<b>' . e($r['title']) . '</b>'],
                    ['Раздел', static fn ($r) => e($r['section_title'])],
                    ['Арендаторов', static fn ($r) => (string) (int) $r['tenants_count']],
                    ['Порядок', static fn ($r) => (string) (int) $r['sort']],
                ],
                'fields' => [
                    ['name' => 'section_id', 'label' => 'Раздел', 'type' => 'select', 'required' => true, 'options' => self::sectionOptions(...), 'col' => 'half'],
                    ['name' => 'title', 'label' => 'Название', 'type' => 'text', 'required' => true, 'col' => 'half'],
                    ['name' => 'slug', 'label' => 'Код для адреса фильтра', 'type' => 'slug', 'source' => 'title', 'scope' => 'section_id', 'col' => 'half'],
                    ['name' => 'sort', 'label' => 'Порядок', 'type' => 'number', 'default' => 0, 'col' => 'half'],
                ],
            ],

            // ---------------------------------------------------------------- Разделы каталога (только правка)
            'sections' => [
                'title'   => 'Разделы каталога',
                'one'     => 'раздел',
                'table'   => 'sections',
                'order'   => 'sort',
                'create'  => false,
                'delete'  => false,
                'columns' => [
                    ['Название', static fn ($r) => '<b>' . e($r['title']) . '</b>'],
                    ['Адрес', static fn ($r) => '/' . e($r['code']) . '/'],
                ],
                'url' => static fn ($r) => '/' . $r['code'] . '/',
                'fields' => [
                    ['name' => 'title', 'label' => 'Название', 'type' => 'text', 'required' => true, 'col' => 'half'],
                    ['name' => 'sort', 'label' => 'Порядок', 'type' => 'number', 'col' => 'half'],
                    ['name' => 'filter_label', 'label' => 'Заголовок фильтра', 'type' => 'text', 'col' => 'third', 'help' => '«Подбор магазинов»'],
                    ['name' => 'all_label', 'label' => 'Пункт «все»', 'type' => 'text', 'col' => 'third', 'help' => '«Все магазины»'],
                    ['name' => 'similar_label', 'label' => 'Блок похожих', 'type' => 'text', 'col' => 'third', 'help' => '«Похожие магазины»'],
                    ['name' => 'seo', 'type' => 'seo'],
                ],
            ],

            // ---------------------------------------------------------------- Акции
            'promotions' => [
                'title'   => 'Акции',
                'one'     => 'акцию',
                'table'   => 'promotions',
                'from'    => 'promotions p LEFT JOIN tenants t ON t.id = p.tenant_id',
                'select'  => 'p.*, t.title AS tenant_title',
                'alias'   => 'p',
                'order'   => 'p.archived, p.date_to DESC, p.id DESC',
                'search'  => ['p.title', 'p.subtitle', 't.title'],
                'filters' => [
                    'state' => ['label' => 'Статус', 'options' => static fn () => ['current' => 'Действуют и будущие', 'archive' => 'Архив'],
                        'sql' => static fn (string $v) => $v === 'archive'
                            ? ['(p.archived = 1 OR p.date_to < ?)', [date('Y-m-d')]]
                            : ['(p.archived = 0 AND p.date_to >= ?)', [date('Y-m-d')]]],
                ],
                'columns' => [
                    ['', static fn ($r) => $thumb($r['image'])],
                    ['Акция', static fn ($r) => '<b>' . e($r['title']) . '</b>' . ($r['tenant_title'] ? '<small>' . e($r['tenant_title']) . '</small>' : '<small>ТРЦ</small>')],
                    ['Даты', static fn ($r) => e(ru_date_range($r['date_from'], $r['date_to']))],
                    ['Статус', static function ($r) {
                        if (Promotion::isExpired($r)) {
                            return '<span class="pill">Архив</span>';
                        }
                        if ((int) $r['active'] !== 1) {
                            return '<span class="pill">Скрыта</span>';
                        }
                        return $r['date_from'] && $r['date_from'] > date('Y-m-d') ? '<span class="pill pill--wait">Скоро</span>' : '<span class="pill pill--ok">Действует</span>';
                    }],
                ],
                'url' => static fn ($r) => '/promotions/' . $r['slug'] . '/',
                'fields' => [
                    ['group' => 'Основное'],
                    ['name' => 'title', 'label' => 'Название', 'type' => 'text', 'required' => true, 'col' => 'half'],
                    ['name' => 'slug', 'label' => 'Адрес страницы (ЧПУ)', 'type' => 'slug', 'source' => 'title', 'col' => 'half'],
                    ['name' => 'subtitle', 'label' => 'Подзаголовок', 'type' => 'text', 'col' => 'half', 'help' => 'Например, «Скидка 20% на всё»'],
                    ['name' => 'tenant_id', 'label' => 'Арендатор', 'type' => 'select', 'col' => 'half', 'empty' => '— акция ТРЦ —',
                        'options' => static fn () => array_column(DB::all('SELECT id, title FROM tenants ORDER BY title'), 'title', 'id')],
                    ['name' => 'date_from', 'label' => 'Начало', 'type' => 'date', 'col' => 'half'],
                    ['name' => 'date_to', 'label' => 'Окончание', 'type' => 'date', 'required' => true, 'col' => 'half',
                        'help' => 'На следующий день акция автоматически уйдёт в архив.'],
                    ['name' => 'image', 'label' => 'Картинка', 'type' => 'image', 'dir' => 'promotions', 'help' => 'Горизонтальная, от 1280 px по ширине.'],
                    ['name' => 'body', 'label' => 'Текст', 'type' => 'html'],
                    ['group' => 'Показ'],
                    ['name' => 'active', 'label' => 'Показывать на сайте', 'type' => 'checkbox', 'default' => 1, 'col' => 'half'],
                    ['name' => 'sort', 'label' => 'Порядок', 'type' => 'number', 'default' => 0, 'col' => 'half'],
                    ['name' => 'seo', 'type' => 'seo'],
                ],
                'before_save' => static function (array $row): array {
                    if ($row['date_from'] && $row['date_from'] > $row['date_to']) {
                        throw new \RuntimeException('Дата начала позже даты окончания.');
                    }
                    // Продлили акцию — достаём из архива
                    $row['archived'] = $row['date_to'] < date('Y-m-d') ? 1 : 0;
                    return $row;
                },
            ],

            // ---------------------------------------------------------------- Мероприятия
            'events' => [
                'title'   => 'Мероприятия',
                'one'     => 'мероприятие',
                'table'   => 'events',
                'order'   => 'starts_at DESC',
                'search'  => ['title', 'place'],
                'filters' => [
                    'state' => ['label' => 'Когда', 'options' => static fn () => ['future' => 'Предстоящие', 'past' => 'Прошедшие'],
                        'sql' => static fn (string $v) => $v === 'past'
                            ? ['COALESCE(ends_at, starts_at) < ?', [date('Y-m-d 00:00:00')]]
                            : ['COALESCE(ends_at, starts_at) >= ?', [date('Y-m-d 00:00:00')]]],
                ],
                'columns' => [
                    ['', static fn ($r) => $thumb($r['image'])],
                    ['Мероприятие', static fn ($r) => '<b>' . e($r['title']) . '</b>' . ((int) $r['lottery'] ? '<small>с формой лотереи</small>' : '')],
                    ['Когда', static fn ($r) => e(Event::when($r, true))],
                    ['На сайте', $onOff],
                ],
                'url' => static fn ($r) => '/events/' . $r['slug'] . '/',
                'fields' => [
                    ['group' => 'Основное'],
                    ['name' => 'title', 'label' => 'Название', 'type' => 'text', 'required' => true, 'col' => 'half'],
                    ['name' => 'slug', 'label' => 'Адрес страницы (ЧПУ)', 'type' => 'slug', 'source' => 'title', 'col' => 'half'],
                    ['name' => 'starts_at', 'label' => 'Начало', 'type' => 'datetime', 'required' => true, 'col' => 'third'],
                    ['name' => 'ends_at', 'label' => 'Окончание', 'type' => 'datetime', 'col' => 'third', 'help' => 'Для многодневных'],
                    ['name' => 'time_text', 'label' => 'Время текстом', 'type' => 'text', 'col' => 'third', 'help' => '«с 12:00 до 16:00» — вместо точного времени'],
                    ['name' => 'place', 'label' => 'Место проведения', 'type' => 'text', 'help' => 'Например, «Атриум, 1 этаж»'],
                    ['name' => 'image', 'label' => 'Картинка', 'type' => 'image', 'dir' => 'events', 'help' => 'Горизонтальная, от 1280 px по ширине.'],
                    ['name' => 'gallery', 'label' => 'Фотоотчёт', 'type' => 'gallery', 'dir' => 'events', 'table' => 'event_images', 'fk' => 'event_id'],
                    ['name' => 'excerpt', 'label' => 'Коротко (для карточки)', 'type' => 'textarea', 'rows' => 2, 'max' => 500],
                    ['name' => 'body', 'label' => 'Текст', 'type' => 'html'],
                    ['group' => 'Лотерея'],
                    ['name' => 'lottery', 'label' => 'Показывать форму лотереи (номер чека, фото чека)', 'type' => 'checkbox'],
                    ['name' => 'rules_url', 'label' => 'Правила акции', 'type' => 'file', 'dir' => 'files', 'allowed' => ['pdf', 'doc', 'docx'],
                        'help' => 'PDF или Word. Можно вставить и ссылку на страницу.'],
                    ['group' => 'Показ'],
                    ['name' => 'active', 'label' => 'Показывать на сайте', 'type' => 'checkbox', 'default' => 1],
                    ['name' => 'seo', 'type' => 'seo'],
                ],
                'before_save' => static function (array $row): array {
                    if ($row['ends_at'] && $row['ends_at'] < $row['starts_at']) {
                        throw new \RuntimeException('Окончание раньше начала.');
                    }
                    return $row;
                },
            ],

            // ---------------------------------------------------------------- Баннеры
            'banners' => [
                'title'   => 'Баннеры',
                'one'     => 'баннер',
                'table'   => 'banners',
                'order'   => 'place DESC, sort, id',
                'search'  => ['title', 'link'],
                'filters' => ['place' => ['label' => 'Где', 'where' => 'place = ?', 'options' => static fn () => ['hero' => 'Главный слайдер', 'carousel' => 'Карусель на главной']]],
                'columns' => [
                    ['', static fn ($r) => $thumb($r['image'])],
                    ['Баннер', static fn ($r) => '<b>' . e($r['title'] ?: 'Без названия') . '</b><small>' . e($r['link']) . '</small>'],
                    ['Где', static fn ($r) => $r['place'] === 'hero' ? 'Главный слайдер' : 'Карусель'],
                    ['Даты показа', static fn ($r) => $r['date_to'] ? e(ru_date_range($r['date_from'], $r['date_to'])) : ($r['date_from'] ? 'с ' . e(ru_date($r['date_from'])) : 'всегда')],
                    ['Порядок', static fn ($r) => (string) (int) $r['sort']],
                    ['На сайте', static function ($r) {
                        $today = date('Y-m-d');
                        if ((int) $r['active'] !== 1) {
                            return '<span class="pill">Скрыт</span>';
                        }
                        if ($r['date_to'] && $r['date_to'] < $today) {
                            return '<span class="pill">Показ окончен</span>';
                        }
                        return $r['date_from'] && $r['date_from'] > $today ? '<span class="pill pill--wait">Скоро</span>' : '<span class="pill pill--ok">Показывается</span>';
                    }],
                ],
                'fields' => [
                    ['name' => 'place', 'label' => 'Где показывать', 'type' => 'select', 'required' => true, 'col' => 'half',
                        'options' => static fn () => ['hero' => 'Главный слайдер (первый экран)', 'carousel' => 'Карусель на главной']],
                    ['name' => 'title', 'label' => 'Название', 'type' => 'text', 'col' => 'half', 'help' => 'Для админки и подписи картинки (alt)'],
                    ['name' => 'image', 'label' => 'Картинка', 'type' => 'image', 'dir' => 'banners', 'required' => true, 'col' => 'half',
                        'help' => 'Слайдер — 1920×800, карусель — 1280×720.'],
                    ['name' => 'image_mobile', 'label' => 'Картинка для телефона', 'type' => 'image', 'dir' => 'banners', 'col' => 'half',
                        'help' => 'Необязательно. Вертикальная, 750×1000.'],
                    ['name' => 'link', 'label' => 'Ссылка', 'type' => 'text', 'help' => 'Адрес на сайте (/promotions/…) или полный адрес https://…'],
                    ['name' => 'date_from', 'label' => 'Показывать с', 'type' => 'date', 'col' => 'third'],
                    ['name' => 'date_to', 'label' => 'по', 'type' => 'date', 'col' => 'third'],
                    ['name' => 'sort', 'label' => 'Порядок', 'type' => 'number', 'default' => 0, 'col' => 'third'],
                    ['name' => 'active', 'label' => 'Показывать', 'type' => 'checkbox', 'default' => 1],
                ],
            ],

            // ---------------------------------------------------------------- Карточки главной
            'home_blocks' => [
                'title'   => 'Карточки «Покупателям» и «Детям»',
                'one'     => 'карточку',
                'table'   => 'home_blocks',
                'order'   => 'type DESC, sort, id',
                'filters' => ['type' => ['label' => 'Блок', 'where' => 'type = ?', 'options' => static fn () => ['shoppers' => 'Для покупателей', 'kids' => 'Детям']]],
                'columns' => [
                    ['', static fn ($r) => $r['image'] ? $thumb($r['image']) : '<span class="thumb thumb--icon tone-' . e($r['tone']) . '">' . icon($r['icon'] ?: 'star') . '</span>'],
                    ['Карточка', static fn ($r) => '<b>' . e($r['title']) . '</b><small>' . e($r['text']) . '</small>'],
                    ['Блок', static fn ($r) => $r['type'] === 'kids' ? 'Детям' : 'Для покупателей'],
                    ['Порядок', static fn ($r) => (string) (int) $r['sort']],
                    ['На сайте', $onOff],
                ],
                'fields' => [
                    ['name' => 'type', 'label' => 'Блок', 'type' => 'select', 'required' => true, 'col' => 'half', 'options' => static fn () => ['shoppers' => 'Для покупателей (иконка)', 'kids' => 'Детям (фото)']],
                    ['name' => 'title', 'label' => 'Заголовок', 'type' => 'text', 'required' => true, 'col' => 'half'],
                    ['name' => 'text', 'label' => 'Текст', 'type' => 'textarea', 'rows' => 2, 'max' => 500],
                    ['name' => 'icon', 'label' => 'Иконка', 'type' => 'icon', 'col' => 'half'],
                    ['name' => 'tone', 'label' => 'Цвет кружка', 'type' => 'select', 'options' => static fn () => self::TONES, 'col' => 'half'],
                    ['name' => 'image', 'label' => 'Фото (для блока «Детям»)', 'type' => 'image', 'dir' => 'home'],
                    ['name' => 'link', 'label' => 'Ссылка', 'type' => 'text', 'col' => 'half'],
                    ['name' => 'sort', 'label' => 'Порядок', 'type' => 'number', 'default' => 0, 'col' => 'half'],
                    ['name' => 'active', 'label' => 'Показывать', 'type' => 'checkbox', 'default' => 1],
                ],
            ],

            // ---------------------------------------------------------------- Кино
            'movies' => [
                'title'   => 'Кино',
                'one'     => 'фильм',
                'table'   => 'movies',
                'order'   => 'active DESC, sort, premiere, id',
                'search'  => ['title', 'genre'],
                'columns' => [
                    ['', static fn ($r) => $thumb($r['poster'])],
                    ['Фильм', static fn ($r) => '<b>' . e($r['title']) . '</b><small>' . e(trim($r['genre'] . ' · ' . $r['age'], ' ·')) . '</small>'],
                    ['Премьера', static fn ($r) => $r['premiere'] ? e(ru_date($r['premiere'], true)) : '—'],
                    ['Порядок', static fn ($r) => (string) (int) $r['sort']],
                    ['На сайте', $onOff],
                ],
                'fields' => [
                    ['name' => 'title', 'label' => 'Название', 'type' => 'text', 'required' => true],
                    ['name' => 'genre', 'label' => 'Жанр', 'type' => 'text', 'col' => 'third'],
                    ['name' => 'age', 'label' => 'Возраст', 'type' => 'select', 'options' => static fn () => self::AGES, 'empty' => '—', 'empty_value' => '', 'col' => 'third'],
                    ['name' => 'premiere', 'label' => 'Премьера', 'type' => 'date', 'col' => 'third'],
                    ['name' => 'poster', 'label' => 'Постер', 'type' => 'image', 'dir' => 'movies', 'help' => 'Вертикальный, 2:3, от 600 px по ширине.'],
                    ['name' => 'link', 'label' => 'Ссылка на расписание / покупку билета', 'type' => 'url'],
                    ['name' => 'sort', 'label' => 'Порядок', 'type' => 'number', 'default' => 0, 'col' => 'half'],
                    ['name' => 'active', 'label' => 'Показывать', 'type' => 'checkbox', 'default' => 1, 'col' => 'half'],
                ],
            ],

            // ---------------------------------------------------------------- Страницы (SEO разделов и текстовые)
            'pages' => [
                'title'   => 'Страницы и SEO',
                'one'     => 'страницу',
                'table'   => 'pages',
                'order'   => 'id',
                'create'  => false,
                'delete'  => false,
                'columns' => [
                    ['Страница', static fn ($r) => '<b>' . e($r['title']) . '</b>'],
                    ['Адрес', static fn ($r) => e(self::pagePath($r['slug']))],
                    ['Title', static fn ($r) => $r['seo_title'] !== '' ? e($r['seo_title']) : '<span class="muted">по шаблону</span>'],
                ],
                'url' => static fn ($r) => self::pagePath($r['slug']),
                'fields' => [
                    ['name' => 'title', 'label' => 'Название', 'type' => 'text', 'required' => true],
                    ['name' => 'body', 'label' => 'Текст страницы', 'type' => 'html', 'when' => static fn ($r) => ($r['slug'] ?? '') === 'privacy'],
                    ['name' => 'seo', 'type' => 'seo'],
                ],
            ],

            // ---------------------------------------------------------------- Редиректы
            'redirects' => [
                'title'   => 'Редиректы 301',
                'one'     => 'редирект',
                'table'   => 'redirects',
                'order'   => 'id DESC',
                'search'  => ['old_url', 'new_url'],
                'per_page'=> 100,
                'columns' => [
                    ['Старый адрес', static fn ($r) => '<code>' . e($r['old_url']) . '</code>'],
                    ['Новый адрес', static fn ($r) => '<code>' . e($r['new_url']) . '</code>'],
                    ['Переходов', static fn ($r) => (string) (int) $r['hits']],
                    ['Включён', static fn ($r) => $yes($r['active'])],
                ],
                'fields' => [
                    ['name' => 'old_url', 'label' => 'Старый адрес', 'type' => 'text', 'required' => true, 'unique' => true,
                        'help' => 'Путь без домена: /shops/old-name/ или /news/123/?id=5'],
                    ['name' => 'new_url', 'label' => 'Новый адрес', 'type' => 'text', 'required' => true,
                        'help' => 'Путь на сайте (/shops/new-name/) или полный адрес https://…'],
                    ['name' => 'active', 'label' => 'Включён', 'type' => 'checkbox', 'default' => 1],
                ],
                'before_save' => static function (array $row): array {
                    $old = trim($row['old_url']);
                    if (preg_match('#^https?://[^/]+(/.*)?$#i', $old, $m)) {
                        $old = $m[1] ?? '/';   // вставили адрес целиком — оставляем путь
                    }
                    $row['old_url'] = '/' . ltrim($old, '/');
                    if (!preg_match('#^(/|https?://)#i', $row['new_url'])) {
                        $row['new_url'] = '/' . ltrim($row['new_url'], '/');
                    }
                    if (rtrim($row['old_url'], '/') === rtrim($row['new_url'], '/')) {
                        throw new \RuntimeException('Старый и новый адрес совпадают.');
                    }
                    return $row;
                },
            ],

            // ---------------------------------------------------------------- Пользователи (только администратор)
            'users' => [
                'title'   => 'Пользователи',
                'one'     => 'пользователя',
                'table'   => 'users',
                'order'   => 'role, email',
                'role'    => 'admin',
                'columns' => [
                    ['Пользователь', static fn ($r) => '<b>' . e($r['name'] ?: $r['email']) . '</b><small>' . e($r['email']) . '</small>'],
                    ['Роль', static fn ($r) => $r['role'] === 'admin' ? 'Администратор' : 'Контент-менеджер'],
                    ['Последний вход', static fn ($r) => $r['last_login_at'] ? e(date('d.m.Y H:i', strtotime($r['last_login_at']))) : '—'],
                    ['Доступ', static fn ($r) => $yes($r['active'])],
                ],
                'fields' => [
                    ['name' => 'name', 'label' => 'Имя', 'type' => 'text', 'col' => 'half'],
                    ['name' => 'email', 'label' => 'E-mail (логин)', 'type' => 'email', 'required' => true, 'unique' => true, 'col' => 'half'],
                    ['name' => 'role', 'label' => 'Роль', 'type' => 'select', 'required' => true, 'col' => 'half',
                        'options' => static fn () => ['editor' => 'Контент-менеджер — всё, кроме пользователей и настроек', 'admin' => 'Администратор — полный доступ']],
                    ['name' => 'password_hash', 'label' => 'Пароль', 'type' => 'password', 'col' => 'half',
                        'help' => 'Не короче 10 символов. При редактировании оставьте пустым, чтобы не менять.'],
                    ['name' => 'active', 'label' => 'Доступ открыт', 'type' => 'checkbox', 'default' => 1],
                ],
                'before_save' => static function (array $row, ?array $old): array {
                    $row['email'] = mb_strtolower(trim($row['email']));
                    $me = Auth::user();
                    if ($old && (int) $old['id'] === (int) $me['id'] && ($row['role'] !== 'admin' || (int) $row['active'] !== 1)) {
                        throw new \RuntimeException('Нельзя снять с себя роль администратора или закрыть себе доступ.');
                    }
                    if (!$old && !isset($row['password_hash'])) {
                        throw new \RuntimeException('Задайте пароль новому пользователю.');
                    }
                    return $row;
                },
                'can_delete' => static fn ($r) => (int) $r['id'] !== (int) Auth::user()['id'],
            ],
        ];
    }

    public static function sectionOptions(): array
    {
        return array_column(DB::all('SELECT id, title FROM sections ORDER BY sort'), 'title', 'id');
    }

    /** Адрес на сайте для записи из pages (системные страницы → свой URL). */
    public static function pagePath(string $slug): string
    {
        return $slug === 'home' ? '/' : '/' . $slug . '/';
    }
}
