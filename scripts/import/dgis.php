<?php
/**
 * ID организаций в 2ГИС для схемы этажей — со страниц арендаторов на текущем сайте madagatc.ru.
 *
 *   php scripts/import/dgis.php          — все арендаторы из базы
 *   php scripts/import/dgis.php acoola   — только указанные слаги
 *
 * На старых страницах виджет схемы 2ГИС инициализируется с options.initialFirm — этот номер
 * записывается в tenants.scheme_id. Пустой номер на старом сайте — поле не трогаем.
 */
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\DB;

if (PHP_SAPI !== 'cli') {
    exit;
}

const OLD_SITE = 'https://madagatc.ru';
const COMPLEX_ID = '7459722538001070'; // id самого ТРЦ — у некоторых страниц старого сайта он стоит вместо id магазина

$only = array_values(array_filter(array_slice($argv, 1), static fn ($a) => !str_starts_with($a, '--')));
$ctx = stream_context_create(['http' => ['timeout' => 20, 'header' => "User-Agent: Mozilla/5.0 (site migration)\r\n"]]);

$tenants = DB::all('SELECT t.id, t.slug, t.title, t.scheme_id, s.code FROM tenants t JOIN sections s ON s.id = t.section_id ORDER BY t.title');
$stats = ['ok' => 0, 'none' => 0, 'fail' => 0];

foreach ($tenants as $t) {
    if ($only && !in_array($t['slug'], $only, true)) {
        continue;
    }
    $html = @file_get_contents(OLD_SITE . '/' . $t['code'] . '/' . $t['slug'] . '/', false, $ctx);
    if (!$html) {
        echo "!  {$t['title']}: страница не открылась\n";
        $stats['fail']++;
        continue;
    }
    if (!preg_match("#initialFirm:\s*'(\d+)'#", $html, $m) || $m[1] === COMPLEX_ID) {
        echo "—  {$t['title']}: ID в 2ГИС на старом сайте не указан\n";
        $stats['none']++;
        continue;
    }
    DB::query('UPDATE tenants SET scheme_id = ? WHERE id = ?', [$m[1], $t['id']]);
    echo "ok {$t['title']}: {$m[1]}\n";
    $stats['ok']++;
}

echo "\nГотово: {$stats['ok']} с ID, {$stats['none']} без ID, {$stats['fail']} ошибок\n";
