<?php
/**
 * Логотипы арендаторов с текущего сайта madagatc.ru.
 *
 *   php scripts/import/logos.php            — скачать логотипы всех арендаторов из базы, убрать фон, записать в базу
 *   php scripts/import/logos.php acoola     — только указанные слаги
 *   php scripts/import/logos.php --offline  — не скачивать заново, обработать уже скачанные (storage/import/logos/)
 *
 * Для каждого арендатора открывается его страница на старом сайте (/{раздел}/{слаг}/),
 * берётся картинка логотипа, фон (белый или однотонный «квадрат») делается прозрачным,
 * пустые поля обрезаются, результат сохраняется в public/uploads/logos/{слаг}.webp (до 600×300).
 */
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Admin\Logo;
use App\Core\DB;

if (PHP_SAPI !== 'cli') {
    exit;
}

const OLD_SITE = 'https://madagatc.ru';

/**
 * Логотипы, которым не хватает автоматики (опции — в app/Admin/Logo.php).
 * Остальные: однотонный фон по краям убирается сам, белые буквы на цветной плашке перекрашиваются в её цвет.
 */
const OVERRIDES = [
    'kari'               => ['plate' => '#a4357a', 'tint' => 'auto'],                // белые буквы на малиновой плашке
    'rigla'              => ['keep' => true, 'tint' => '#3c4048'],                    // светло-серая надпись
    'yamoguchiy'         => ['tint' => '#22252b'],                                    // тёмная «иконка приложения»
    'domashnie-tortiki'  => ['circle' => 0.47, 'keep' => true],                       // эмблема на пёстром фоне
    'cozy-home'          => ['dark' => 0.62, 'inset' => 18],                          // буквы на плашке с рамкой
    'vr-razgon'          => ['precrop' => 3],                                         // светлый шов по краю JPEG
];

$args = array_slice($argv, 1);
$offline = in_array('--offline', $args, true);
$downloadOnly = in_array('--download-only', $args, true);
$only = array_values(array_filter($args, static fn ($a) => !str_starts_with($a, '--')));

$rawDir = ROOT . '/storage/import/logos';
$outDir = PUB . '/uploads/logos';
foreach ([$rawDir, $outDir] as $d) {
    if (!is_dir($d)) {
        mkdir($d, 0775, true);
    }
}

$ctx = stream_context_create(['http' => ['timeout' => 20, 'header' => "User-Agent: Mozilla/5.0 (site migration)\r\n"]]);

$tenants = DB::all('SELECT t.id, t.slug, t.title, s.code FROM tenants t JOIN sections s ON s.id = t.section_id ORDER BY t.title');
$stats = ['ok' => 0, 'nologo' => 0, 'fail' => 0];

foreach ($tenants as $t) {
    if ($only && !in_array($t['slug'], $only, true)) {
        continue;
    }
    $raw = glob($rawDir . '/' . $t['slug'] . '.*')[0] ?? null;

    if (!$offline || !$raw) {
        $html = @file_get_contents(OLD_SITE . '/' . $t['code'] . '/' . $t['slug'] . '/', false, $ctx);
        // Логотип на странице арендатора — первая картинка из /upload/ шириной 244
        if (!$html || !preg_match('#<img\s+data-src="(/upload/[^"]+\.(png|jpe?g|webp|gif|svg))"\s+width="244"#i', $html, $m)) {
            echo "—  {$t['title']}: логотип на старом сайте не найден\n";
            $stats['nologo']++;
            continue;
        }
        $bytes = @file_get_contents(OLD_SITE . $m[1], false, $ctx);
        if (!$bytes) {
            echo "!  {$t['title']}: не скачался " . $m[1] . "\n";
            $stats['fail']++;
            continue;
        }
        foreach (glob($rawDir . '/' . $t['slug'] . '.*') ?: [] as $old) {
            unlink($old);
        }
        $raw = $rawDir . '/' . $t['slug'] . '.' . strtolower($m[2] === 'jpeg' ? 'jpg' : $m[2]);
        file_put_contents($raw, $bytes);
    }

    if ($downloadOnly) {
        echo 'raw ' . $t['title'] . ': ' . basename($raw) . "\n";
        $stats['ok']++;
        continue;
    }

    try {
        $path = '/uploads/logos/' . $t['slug'] . '.webp';
        $info = Logo::process($raw, PUB . $path, OVERRIDES[$t['slug']] ?? []);
        DB::query('UPDATE tenants SET logo = ? WHERE id = ?', [$path, $t['id']]);
        echo "ok {$t['title']}: {$info}\n";
        $stats['ok']++;
    } catch (Throwable $e) {
        echo "!  {$t['title']}: " . $e->getMessage() . "\n";
        $stats['fail']++;
    }
}

echo "\nГотово: {$stats['ok']} логотипов, без логотипа на старом сайте — {$stats['nologo']}, ошибок — {$stats['fail']}.\n";
