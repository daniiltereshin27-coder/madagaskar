<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

/** Простые блоки контента: баннеры, карточки главной, кино, текстовые страницы, страница «Арендаторам». */
final class Content
{
    /** @param string $place hero | carousel */
    public static function banners(string $place): array
    {
        $today = date('Y-m-d');
        return DB::all(
            'SELECT * FROM banners WHERE place = ? AND active = 1
               AND (date_from IS NULL OR date_from <= ?) AND (date_to IS NULL OR date_to >= ?)
             ORDER BY sort, id',
            [$place, $today, $today]
        );
    }

    /** @param string $type shoppers | kids */
    public static function homeBlocks(string $type): array
    {
        return DB::all('SELECT * FROM home_blocks WHERE type = ? AND active = 1 ORDER BY sort, id', [$type]);
    }

    public static function page(string $slug): ?array
    {
        return DB::one('SELECT * FROM pages WHERE slug = ? AND active = 1', [$slug]);
    }

    public static function tenantPage(): array
    {
        $json = DB::value('SELECT data FROM tenant_page ORDER BY id LIMIT 1');
        return json_decode((string) $json, true) ?: [];
    }

    /** Страница «Реклама»: тексты, цифры, шаги, менеджер, медиакит (adv_page.data). */
    public static function advPage(): array
    {
        $json = DB::value('SELECT data FROM adv_page ORDER BY id LIMIT 1');
        return json_decode((string) $json, true) ?: [];
    }

    /** Включённые рекламные форматы по порядку. */
    public static function advFormats(): array
    {
        return DB::all('SELECT * FROM adv_formats WHERE active = 1 ORDER BY sort, id');
    }
}
