<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\HttpException;
use App\Core\Settings;
use App\Core\View;

/** Экранирование для HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Экранирует и расставляет неразрывные пробелы: перед тире и после коротких предлогов/союзов (для заголовков). */
function typo(mixed $value): string
{
    return typo_glue(e($value));
}

/** Неразрывные пробелы в уже экранированном тексте: перед тире, в числах, после цифр и коротких предлогов. */
function typo_glue(string $s): string
{
    $s = preg_replace('/ (—|–)/u', '&nbsp;$1', $s);
    $s = preg_replace('/(?<=\d) (?=\d{3}(?!\d))/u', '&nbsp;', $s); // «290 000», «12 500»
    $s = preg_replace('/(?<=\d) (?=\pL)/u', '&nbsp;', $s); // «3 этаж», «20 %»
    return preg_replace('/(?<=^|\s|&nbsp;)(в|и|с|к|о|у|а|на|по|за|до|от|из|не|для|без|при)\s/iu', '$1&nbsp;', $s);
}

/** То же для HTML из редактора: правится только текст между тегами. */
function typo_html(string $html): string
{
    return preg_replace_callback('/(?<=>|^)([^<]+)/u', static fn ($m) => typo_glue($m[1]), $html);
}

function base_url(string $path = '/'): string
{
    $base = (string) Config::get('base_url', '');
    if ($base === '' && !empty($_SERVER['HTTP_HOST'])) {
        // Адрес не задан в config.php — берём тот, на котором открыт сайт (удобно до привязки основного домена)
        $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || ($_SERVER['SERVER_PORT'] ?? '') === '443';
        $base = ($https ? 'https://' : 'http://') . preg_replace('/[^a-z0-9.:\-]/i', '', (string) $_SERVER['HTTP_HOST']);
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/** Ссылка на статический файл с версией по времени изменения (сброс кэша после выкладки). */
function asset(string $path): string
{
    $path = '/assets/' . ltrim($path, '/');
    $file = PUB . $path;
    return is_file($file) ? $path . '?v=' . filemtime($file) : $path;
}

/** Иконка из SVG-спрайта (Lucide + соцсети). */
function icon(string $name, string $class = '', string $label = ''): string
{
    // В WebKit градиенты внутри внешнего <use> могут не отрисоваться.
    if ($name === 'butterfly') {
        return '<img class="icon brand-mark ' . e($class) . '" src="' . e(asset('brand/butterfly.svg')) . '" alt="' . e($label) . '">';
    }
    $aria = $label !== '' ? 'role="img" aria-label="' . e($label) . '"' : 'aria-hidden="true"';
    return '<svg class="icon ' . e($class) . '" ' . $aria . '><use href="' . e(asset('icons/sprite.svg')) . '#' . e($name) . '"></use></svg>';
}

function setting(string $key, string $default = ''): string
{
    return Settings::get($key, $default);
}

function partial(string $name, array $data = []): string
{
    return View::partial($name, $data);
}

function redirect(string $url, int $code = 302): never
{
    if ($code === 301) {
        // Браузеры запоминают 301 навсегда: если адрес потом вернут назад, получится петля. Просим перепроверять.
        header('Cache-Control: no-cache, max-age=0');
    }
    header('Location: ' . $url, true, $code);
    exit;
}

function abort(int $status): never
{
    throw new HttpException($status);
}

/** tel:-ссылка из телефона в любом формате: «8 (8352) 24-24-30» → tel:+78352242430 */
function phone_href(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (strlen($digits) === 11 && $digits[0] === '8') {
        $digits = '7' . substr($digits, 1);
    }
    return 'tel:+' . $digits;
}

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Русские формы слова: plural(5, 'арендатор', 'арендатора', 'арендаторов') */
function plural(int $n, string $one, string $few, string $many): string
{
    $n10 = $n % 10;
    $n100 = $n % 100;
    if ($n10 === 1 && $n100 !== 11) {
        return $one;
    }
    if ($n10 >= 2 && $n10 <= 4 && ($n100 < 10 || $n100 >= 20)) {
        return $few;
    }
    return $many;
}

const RU_MONTHS_GEN = ['', 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];

/** «12 декабря» или «12 декабря 2026» */
function ru_date(string $date, bool $withYear = false): string
{
    $ts = strtotime($date);
    if ($ts === false) {
        return '';
    }
    $s = (int) date('j', $ts) . ' ' . RU_MONTHS_GEN[(int) date('n', $ts)];
    return $withYear ? $s . ' ' . date('Y', $ts) : $s;
}

/** Диапазон дат как на макетах: «10–30 ноября», «13 ноября – 2 декабря», «до 31 декабря». */
function ru_date_range(?string $from, string $to): string
{
    if (!$from) {
        return 'до ' . ru_date($to);
    }
    $f = strtotime($from);
    $t = strtotime($to);
    if (date('Y-m', $f) === date('Y-m', $t)) {
        return date('j', $f) . '–' . ru_date($to);
    }
    return ru_date($from) . ' – ' . ru_date($to);
}

const IMAGE_WIDTHS = [640, 768, 1080, 1280, 1920];

/**
 * Адаптивная картинка WebP: ожидает файлы {base}-{width}.webp
 * (их создаёт конвертер при сборке и при загрузке в админке).
 * $base — путь без суффикса и расширения, например /assets/img/kids-playground
 */
function image_variants(string $base): array
{
    static $cache = [];
    if (isset($cache[$base])) {
        return $cache[$base];
    }
    // Конвертер не увеличивает маленькие оригиналы. Суффикс — верхняя граница ширины.
    $files = [];
    foreach (IMAGE_WIDTHS as $w) {
        $path = $base . '-' . $w . '.webp';
        if (is_file(PUB . $path) && ($size = getimagesize(PUB . $path))) {
            $files[$size[0]] ??= $path;
        }
    }
    $srcset = [];
    foreach ($files as $width => $path) {
        $srcset[] = $path . '?v=' . filemtime(PUB . $path) . ' ' . $width . 'w';
    }
    $src = in_array($base . '-1280.webp', $files, true) ? $base . '-1280.webp' : (reset($files) ?: $base);
    return $cache[$base] = [$src, implode(', ', $srcset)];
}

/**
 * Дополнительный набор для тяжёлых фотографий. Ширины задаёт scripts/build/responsive.cjs.
 * При неполной сборке или загрузке нового фото в админке остаётся обычный WebP.
 */
function avif_variants(string $base): array
{
    static $cache = [];
    if (isset($cache[$base])) {
        return $cache[$base];
    }
    $prefix = 'responsive' . $base . '-';
    $files = [];
    foreach (IMAGE_WIDTHS as $width) {
        $path = $prefix . $width . '.avif';
        if (is_file(PUB . '/assets/' . $path)) {
            $files[] = asset($path) . ' ' . $width . 'w';
        }
    }
    $mobile = $prefix . 'mobile.avif';
    return $cache[$base] = [implode(', ', $files), is_file(PUB . '/assets/' . $mobile) ? asset($mobile) : ''];
}

/** У preload и picture одинаковые условия выбора файла, чтобы не загружать оба формата. */
function poster_preload(string $base, string $sizes = '100vw'): string
{
    [$set, $mobile] = avif_variants($base);
    $link = '<link rel="preload" as="image" fetchpriority="high"';
    if ($set === '') {
        [$src, $webp] = image_variants($base);
        return $link . ' href="' . e($src) . '"' . ($webp ? ' imagesrcset="' . e($webp) . '" imagesizes="' . e($sizes) . '"' : '') . '>';
    }
    $link .= ' type="image/avif"';
    $small = $mobile ? $link . ' media="(max-width: 480px)" href="' . e($mobile) . '">' : '';
    return $small . $link . ($mobile ? ' media="(min-width: 481px)"' : '')
        . ' imagesrcset="' . e($set) . '" imagesizes="' . e($sizes) . '">';
}

function picture(string $base, string $alt, string $sizes = '100vw', array $attrs = [], ?array $mobile = null): string
{
    [$src, $srcset] = image_variants($base);
    $lazy = ($attrs['loading'] ?? 'lazy') === 'eager' ? '' : ' loading="lazy" decoding="async"';
    unset($attrs['loading']);
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . $k . '="' . e($v) . '"';
    }
    $img = '<img src="' . e($src) . '"'
        . ($srcset ? ' srcset="' . e($srcset) . '" sizes="' . e($sizes) . '"' : '')
        . ' alt="' . e($alt) . '"' . $lazy . $extra . '>';
    [$avif, $portrait] = avif_variants($base);
    $sources = '';
    if ($mobile) {
        $sources .= '<source media="(max-width: 767px)" srcset="' . e($mobile[1] ?: $mobile[0]) . '" sizes="100vw">';
    }
    if ($portrait && in_array($attrs['class'] ?? '', ['hero__media', 'rent-hero__img'], true)) {
        $sources .= '<source type="image/avif" media="(max-width: 480px)" srcset="' . e($portrait) . '">';
    }
    if ($avif) {
        $sources .= '<source type="image/avif" srcset="' . e($avif) . '" sizes="' . e($sizes) . '">';
    }
    return $sources ? '<picture>' . $sources . $img . '</picture>' : $img;
}

function current_path(): string
{
    return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
}

/** Активный пункт меню: точное совпадение или вложенная страница раздела. */
function is_active(string $href): bool
{
    $path = current_path();
    return $href === '/' ? $path === '/' : str_starts_with($path, $href);
}

/** Микроразметка ShoppingCenter (главная и контакты). */
function shopping_center_schema(): array
{
    $open = setting('hours_open');
    $close = setting('hours_close');
    return [
        '@context'  => 'https://schema.org',
        '@type'     => 'ShoppingCenter',
        'name'      => setting('site_name'),
        'url'       => base_url('/'),
        'logo'      => base_url('/assets/brand/logo.svg'),
        'image'     => base_url('/assets/img/og-default.jpg'),
        'telephone' => array_values(array_filter([setting('phone_main'), setting('phone_second')])),
        'email'     => setting('email'),
        'address'   => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => 'ул. Ленинского Комсомола, 21А',
            'addressLocality' => setting('city'),
            'addressCountry'  => 'RU',
        ],
        'geo' => ['@type' => 'GeoCoordinates', 'latitude' => setting('geo_lat'), 'longitude' => setting('geo_lon')],
        'openingHoursSpecification' => [[
            '@type'     => 'OpeningHoursSpecification',
            'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            'opens'     => $open,
            'closes'    => $close,
        ]],
        'sameAs' => array_values(array_filter([setting('social_vk'), setting('social_tg'), setting('social_max')])),
    ];
}

/** Основное меню (порядок — как в ТЗ). */
function site_menu(): array
{
    return [
        ['Акции', '/promotions/'],
        ['Развлечения', '/entertainment/'],
        ['Еда', '/restaurants/'],
        ['Мероприятия в ТРЦ', '/events/'],
        ['Магазины', '/shops/'],
        ['Услуги', '/services/'],
        ['Контакты', '/contacts/'],
    ];
}

/** Соцсети из настроек: [код иконки, подпись, ссылка]. */
function site_socials(): array
{
    return array_values(array_filter([
        ['vk', 'ВКонтакте', setting('social_vk')],
        ['telegram', 'Telegram', setting('social_tg')],
        ['max', 'MAX', setting('social_max')],
    ], static fn ($s) => $s[2] !== ''));
}

/**
 * Варианты первого экрана главной (переключатель partials/hero-switch.php): бабочка и фон выбираются отдельно
 * и сочетаются. Выбор берётся из ?hero=… и ?bg=… (запоминается в cookie) или из cookie.
 * Значение — [подпись, часть имени файла]; null — прежний вариант без приставки.
 */
function hero_variants(): array
{
    return [
        'current' => ['Сейчас', null],
        'violet'  => ['Фиолетовая', 'violet'],
        'logo'    => ['Под логотип', 'logo'],
        'source'  => ['Исходник', 'source'],  // отдельный ролик, с фонами не сочетается
    ];
}

/** Фоны: прежний и настоящий атриум ТРЦ (купол; объёмные буквы «Мадагаскар»). */
function hero_backgrounds(): array
{
    return [
        'current' => ['Прежний', null],
        'dome1'   => ['Купол 1', 'dome-1'],
        'dome2'   => ['Купол 2', 'dome-2'],
        'sign1'   => ['Буквы 1', 'sign-1'],
        'sign2'   => ['Буквы 2', 'sign-2'],
    ];
}

/** Выбор посетителя: параметр адреса → cookie → «current». */
function hero_choice(string $name, array $options): string
{
    static $chosen = [];
    if (isset($chosen[$name])) {
        return $chosen[$name];
    }
    if (!App\Core\Config::get('hero_switch', true)) {
        return $chosen[$name] = 'current';
    }
    $asked = $_GET[$name] ?? $_COOKIE[$name] ?? 'current';
    $value = is_string($asked) && isset($options[$asked]) ? $asked : 'current';
    if (isset($_GET[$name]) && !headers_sent()) {
        setcookie($name, $value, ['expires' => time() + 86400 * 30, 'path' => '/', 'samesite' => 'Lax']);
    }
    return $chosen[$name] = $value;
}

function hero_variant(): string
{
    return hero_choice('hero', hero_variants());
}

function hero_background(): string
{
    $bg = hero_choice('bg', hero_backgrounds());
    return hero_variant() === 'source' ? 'current' : $bg;
}

/** Поиск на первом экране не показываем, где он закрывает ролик («Исходник») или буквы «Мадагаскар» на фоне. */
function hero_has_search(): bool
{
    return hero_variant() !== 'source' && !str_starts_with(hero_background(), 'sign');
}

/** Постер и ролик: hero-poster-{фон}-{бабочка}, hero-{фон}-{бабочка}. */
function hero_media(): array
{
    $slug = implode('-', array_filter([hero_backgrounds()[hero_background()][1], hero_variants()[hero_variant()][1]]));
    if ($slug === '') {
        return ['poster' => setting('hero_poster'), 'webm' => setting('hero_video_webm'), 'mp4' => setting('hero_video_mp4')];
    }
    // Ролика может ещё не быть — тогда показываем только постер
    $video = static fn (string $ext): string => is_file(PUB . "/assets/video/hero-$slug.$ext") ? "/assets/video/hero-$slug.$ext" : '';
    return ['poster' => '/assets/img/hero-poster-' . $slug, 'webm' => $video('webm'), 'mp4' => $video('mp4')];
}

/**
 * Медиакит (PDF из админки): ссылка, формат и размер для подписи «PDF, 4 МБ».
 * Файла нет на диске — null, и кнопки «Скачать медиакит» на странице не выводятся.
 */
function mediakit(string $path): ?array
{
    if ($path === '' || str_contains($path, '..') || !is_file(PUB . $path)) {
        return null;
    }
    $bytes = (int) filesize(PUB . $path);
    $size = $bytes >= 1048576
        ? str_replace('.', ',', (string) round($bytes / 1048576, $bytes >= 10485760 ? 0 : 1)) . ' МБ'
        : max(1, (int) round($bytes / 1024)) . ' КБ';
    return ['url' => $path, 'ext' => strtoupper(pathinfo($path, PATHINFO_EXTENSION)), 'size' => $size];
}
