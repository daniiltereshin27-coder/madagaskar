<?php
declare(strict_types=1);

namespace App\Admin;

use App\Core\DB;
use RuntimeException;

/**
 * Формы «ключ → значение»: настройки сайта, первый экран главной, страницы «Арендаторам» и «Реклама».
 * Типы: text, email, url, textarea, html, image, video, file (PDF), rows (повторяющиеся строки), hours_special, tenants, lines, images.
 */
final class SettingsForm
{
    public static function site(): array
    {
        return [
            'Контакты' => [
                ['address', 'Адрес полностью', 'text'],
                ['phone_main', 'Телефон', 'text', 'col' => 'half'],
                ['phone_second', 'Второй телефон', 'text', 'col' => 'half'],
                ['email', 'E-mail для посетителей', 'email', 'col' => 'half'],
                ['email_requests', 'E-mail для заявок с форм', 'text', 'col' => 'half', 'help' => 'Можно несколько через запятую. Сюда приходят уведомления о новых заявках.'],
                ['email_rent', 'E-mail отдела аренды', 'email', 'col' => 'half', 'help' => 'Заявки на аренду дополнительно уходят сюда.'],
                ['phone_rent', 'Телефон отдела аренды', 'text', 'col' => 'half'],
            ],
            'Режим работы' => [
                ['hours_open', 'Открытие', 'text', 'col' => 'half', 'help' => 'Например, 10:00'],
                ['hours_close', 'Закрытие', 'text', 'col' => 'half', 'help' => 'Например, 21:00'],
                ['hours_special', 'Особые даты', 'hours_special', 'help' => 'Праздничные дни: дата и режим («10:00–18:00» или «выходной»). Прошедшие даты можно удалять.'],
            ],
            'Карта и как добраться' => [
                ['geo_lat', 'Широта', 'text', 'col' => 'half'],
                ['geo_lon', 'Долгота', 'text', 'col' => 'half'],
                ['map_embed_src', 'Карта из Конструктора Яндекс.Карт', 'url', 'help' => 'Адрес src из кода вставки (https://yandex.ru/map-widget/v1/?um=constructor:…). Пусто — стандартный виджет.'],
                ['route_transport', 'На общественном транспорте', 'html'],
                ['route_car', 'На автомобиле', 'html'],
                ['parking_text', 'Парковка', 'html'],
            ],
            'Соцсети и ссылки' => [
                ['social_vk', 'ВКонтакте', 'url', 'col' => 'third'],
                ['social_tg', 'Telegram', 'url', 'col' => 'third'],
                ['social_max', 'MAX', 'url', 'col' => 'third', 'help' => 'Ссылка на канал ТРЦ в MAX'],
                ['url_kino', 'Сайт кинотеатра', 'url', 'col' => 'half'],
            ],
            '2ГИС и Яндекс' => [
                ['dgis_object_id', 'ID комплекса в 2ГИС', 'text', 'col' => 'half', 'help' => 'Для схемы этажей в окне «Карта ТРЦ». Пусто — вместо схемы ссылка на 2ГИС.'],
                ['metrika_id', 'Номер счётчика Яндекс Метрики', 'text', 'col' => 'half'],
                ['webmaster_meta', 'Код подтверждения Яндекс Вебмастера', 'text', 'col' => 'half', 'help' => 'Только значение content из мета-тега yandex-verification'],
            ],
            'Логотип и фавикон' => [
                ['logo_path', 'Логотип', 'image', 'single' => true, 'dir' => 'site', 'col' => 'half', 'help' => 'PNG с прозрачным фоном. Пусто — фирменный логотип сайта.'],
                ['favicon_path', 'Фавикон', 'image', 'single' => true, 'dir' => 'site', 'col' => 'half', 'help' => 'Квадратная картинка от 512×512. Пусто — стандартная бабочка.'],
            ],
        ];
    }

    public static function hero(): array
    {
        return [
            'Слайд с текстом (копия первого слайда)' => [
                ['hero_title', 'Заголовок', 'text', 'help' => 'Пустые заголовок и кнопка — слайда с текстом не будет.'],
                ['hero_subtitle', 'Подзаголовок', 'text'],
                ['hero_button', 'Текст кнопки', 'text', 'col' => 'half'],
                ['hero_link', 'Ссылка кнопки', 'text', 'col' => 'half'],
            ],
            'Видео' => [
                ['hero_video_mp4', 'Видео MP4', 'video', 'ext' => ['mp4'], 'col' => 'half', 'help' => 'До 10 секунд, без звука, до 8 МБ.'],
                ['hero_video_webm', 'Видео WebM', 'video', 'ext' => ['webm'], 'col' => 'half', 'help' => 'Тот же ролик в WebM — он легче.'],
                ['hero_poster', 'Постер (кадр до загрузки видео и для режима экономии)', 'image', 'dir' => 'home', 'help' => '1920×1080.'],
            ],
            'Блок «Детям»' => [
                ['kids_title', 'Заголовок', 'text', 'col' => 'half'],
                ['kids_text', 'Короткий текст', 'text', 'col' => 'half', 'help' => 'Карточки блока — в «Карточки «Покупателям» и «Детям»».'],
            ],
            'Блок «Видеопоздравление»' => [
                ['greeting_title', 'Заголовок', 'text', 'col' => 'half'],
                ['greeting_text', 'Текст об услуге', 'text', 'col' => 'half', 'help' => 'Заявки с формы приходят на e-mail для заявок и в «Заявки».'],
            ],
        ];
    }

    public static function tenantPage(): array
    {
        return [
            'Первый экран' => [
                ['hero_title', 'Заголовок (H1)', 'text'],
                ['hero_subtitle', 'Подзаголовок', 'text'],
                ['hero_button', 'Текст кнопки', 'text', 'col' => 'half'],
                ['hero_image', 'Фото', 'image', 'dir' => 'tenant-page', 'col' => 'half'],
            ],
            'О ТРЦ' => [
                ['about_title', 'Заголовок', 'text'],
                ['about_text', 'Текст', 'html', 'help' => 'Первый абзац выводится крупнее. Пустой текст — блока не будет.'],
                ['about_signature', 'Подпись под текстом', 'text', 'help' => 'Например, «С любовью, ваш ТРЦ «Мадагаскар»»'],
                ['about_images', 'Фото (1–2)', 'images', 'dir' => 'tenant-page', 'help' => 'Горизонтальные, от 1280 px. Показываются первые два.'],
            ],
            '«Мадагаскар» в цифрах' => [
                ['stats', '', 'rows', 'columns' => ['value' => ['Значение', 'text'], 'label' => ['Подпись', 'text']], 'help' => 'Например, «43 000 м²» — «общая площадь». Лучше 4 или 8 штук — так ровнее сетка.'],
            ],
            'Почему выбирают нас' => [
                ['advantages', '', 'rows', 'columns' => ['icon' => ['Иконка', 'icon'], 'title' => ['Заголовок', 'text'], 'text' => ['Пояснение', 'text']]],
            ],
            'Логотипы арендаторов' => [
                ['tenants', 'Кого показать', 'tenants', 'help' => 'Логотипы берутся из карточек арендаторов. Удерживайте Ctrl, чтобы выбрать несколько.'],
            ],
            'Фото ТРЦ' => [
                ['gallery', '', 'images', 'dir' => 'tenant-page'],
            ],
            'Контакты и форма' => [
                ['manager_title', 'Подпись', 'text', 'col' => 'third', 'help' => '«Менеджер по аренде»'],
                ['manager_phone', 'Телефон', 'text', 'col' => 'third'],
                ['manager_email', 'E-mail', 'email', 'col' => 'third'],
                ['manager_text', 'Текст в карточке менеджера', 'text', 'help' => 'Одна-две строки: чем поможет менеджер.'],
                ['profiles', 'Профили в форме заявки', 'lines', 'help' => 'По одному на строку.'],
            ],
        ];
    }

    public static function advPage(): array
    {
        return [
            'Первый экран' => [
                ['hero_title', 'Заголовок (H1)', 'text', 'help' => 'H1 можно переопределить и в «Страницы и SEO».'],
                ['hero_subtitle', 'Подзаголовок', 'text'],
                ['hero_button', 'Кнопка заявки', 'text', 'col' => 'half'],
                ['hero_button_kit', 'Кнопка медиакита', 'text', 'col' => 'half', 'help' => 'Показывается, только если загружен медиакит.'],
                ['hero_image', 'Фото', 'image', 'dir' => 'adv-page', 'help' => 'Широкое фото атриума, от 1920 px.'],
            ],
            'Аудитория в цифрах' => [
                ['stats_title', 'Заголовок', 'text'],
                ['stats', '', 'rows', 'columns' => ['value' => ['Цифра', 'text'], 'label' => ['Подпись', 'text']], 'help' => 'Лучше 3 или 6 штук — так ровнее сетка.'],
                ['stats_note', 'Строка под цифрами', 'text', 'help' => 'Необязательно. Пусто — строки нет.'],
            ],
            'Рекламные форматы' => [
                ['formats_title', 'Заголовок', 'text', 'help' => 'Сами форматы (фото, название, описание, порядок) — в разделе «Рекламные форматы». Из них же список в форме заявки.'],
            ],
            'Почему у нас' => [
                ['why_title', 'Заголовок', 'text'],
                ['why', '', 'rows', 'columns' => ['icon' => ['Иконка', 'icon'], 'title' => ['Заголовок', 'text'], 'text' => ['Текст', 'text']]],
            ],
            'Как это работает' => [
                ['steps_title', 'Заголовок', 'text'],
                ['steps', '', 'rows', 'columns' => ['title' => ['Шаг', 'text'], 'text' => ['Пояснение', 'text']], 'help' => 'Номера 01, 02… ставятся сами.'],
            ],
            'Заявка и менеджер' => [
                ['form_title', 'Заголовок формы', 'text', 'col' => 'half'],
                ['email_requests', 'E-mail для заявок по рекламе', 'text', 'col' => 'half', 'help' => 'Можно несколько через запятую. Пусто — на общий e-mail заявок из настроек сайта.'],
                ['manager_title', 'Подпись', 'text', 'col' => 'third', 'help' => '«Менеджер по рекламе»'],
                ['manager_phone', 'Телефон', 'text', 'col' => 'third'],
                ['manager_email', 'E-mail', 'email', 'col' => 'third'],
                ['manager_text', 'Текст в карточке менеджера', 'text', 'help' => 'Одна-две строки: чем поможет менеджер.'],
            ],
            'Медиакит' => [
                ['mediakit', 'Файл PDF', 'file', 'ext' => ['pdf'], 'dir' => 'files', 'max_mb' => 20, 'col' => 'half', 'help' => 'Только PDF, до 20 МБ. Пока файла нет, кнопки «Скачать медиакит» на странице не видно.'],
                ['mediakit_title', 'Название в карточке', 'text', 'col' => 'half', 'help' => '«Медиакит ТРЦ»'],
            ],
        ];
    }

    /** Ключи всех полей формы. */
    public static function keys(array $groups): array
    {
        $keys = [];
        foreach ($groups as $fields) {
            foreach ($fields as $f) {
                $keys[] = $f[0];
            }
        }
        return $keys;
    }

    /** Значения из POST (с загрузкой файлов) поверх текущих. Строки для settings, массивы — для JSON. */
    public static function collect(array $groups, array $current): array
    {
        $out = [];
        $errors = [];
        $in = static fn (string $k): string => trim((string) ($_POST[$k] ?? ''));
        foreach ($groups as $fields) {
            foreach ($fields as $f) {
                [$key, $label, $type] = $f;
                switch ($type) {
                    case 'text':
                    case 'textarea':
                        $out[$key] = mb_substr($in($key), 0, 2000);
                        break;
                    case 'email':
                        $out[$key] = $in($key);
                        if ($out[$key] !== '' && !filter_var($out[$key], FILTER_VALIDATE_EMAIL)) {
                            $errors[] = "«{$label}»: проверьте адрес.";
                        }
                        break;
                    case 'url':
                        $v = $in($key);
                        $out[$key] = $v === '' || preg_match('#^https?://#i', $v) ? $v : 'https://' . $v;
                        break;
                    case 'html':
                        $out[$key] = Html::clean((string) ($_POST[$key] ?? ''));
                        break;
                    case 'image':
                        $out[$key] = isset($_POST['_del_' . $key]) ? '' : (string) ($current[$key] ?? '');
                        break;
                    case 'video':
                    case 'file':
                        $out[$key] = isset($_POST['_del_' . $key]) ? '' : (string) ($current[$key] ?? '');
                        break;
                    case 'rows':
                        $rows = [];
                        $cols = array_keys($f['columns']);
                        foreach ((array) ($_POST[$key] ?? []) as $r) {
                            $item = [];
                            foreach ($cols as $c) {
                                $item[$c] = mb_substr(trim((string) ($r[$c] ?? '')), 0, 255);
                            }
                            if (implode('', $item) !== '') {
                                $rows[] = $item;
                            }
                        }
                        $out[$key] = $rows;
                        break;
                    case 'hours_special':
                        $map = [];
                        foreach ((array) ($_POST[$key] ?? []) as $r) {
                            $d = trim((string) ($r['date'] ?? ''));
                            $t = trim((string) ($r['text'] ?? ''));
                            if ($d !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && $t !== '') {
                                $map[$d] = mb_substr($t, 0, 60);
                            }
                        }
                        ksort($map);
                        $out[$key] = json_encode((object) $map, JSON_UNESCAPED_UNICODE);
                        break;
                    case 'tenants':
                        $slugs = array_column(DB::all('SELECT slug FROM tenants'), 'slug');
                        $out[$key] = array_values(array_intersect((array) ($_POST[$key] ?? []), $slugs));
                        break;
                    case 'lines':
                        $out[$key] = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) ($_POST[$key] ?? '')))));
                        break;
                    case 'images':
                        $list = (array) ($current[$key] ?? []);
                        $del = (array) ($_POST[$key . '_del'] ?? []);
                        $out[$key] = array_values(array_filter($list, static fn ($img) => !in_array($img, $del, true)));
                        break;
                }
            }
        }
        if ($errors) {
            throw new RuntimeException(implode("\n", $errors));
        }

        // Файлы — после проверок
        foreach ($groups as $fields) {
            foreach ($fields as $f) {
                [$key, , $type] = $f;
                if ($type === 'image' && Uploads::has($key)) {
                    $base = Uploads::image(Uploads::take($key), $f['dir'] ?? 'site');
                    $out[$key] = !empty($f['single']) ? Uploads::preview($base) : $base;
                } elseif ($type === 'video' && Uploads::has($key)) {
                    $out[$key] = Uploads::file(Uploads::take($key), 'video', $f['ext']);
                } elseif ($type === 'file' && Uploads::has($key)) {
                    $file = Uploads::take($key);
                    if (($file['size'] ?? 0) > ($f['max_mb'] ?? 20) * 1048576) {
                        throw new RuntimeException("«{$f[1]}»: файл больше " . ($f['max_mb'] ?? 20) . ' МБ.');
                    }
                    $out[$key] = Uploads::file($file, $f['dir'] ?? 'files', $f['ext']);
                } elseif ($type === 'images') {
                    for ($i = 0, $n = Uploads::count($key . '_new'); $i < $n; $i++) {
                        if (Uploads::has($key . '_new', $i)) {
                            $out[$key][] = Uploads::image(Uploads::take($key . '_new', $i), $f['dir']);
                        }
                    }
                }
            }
        }

        // Для таблицы settings всё — строки
        return array_merge($current, $out);
    }
}
