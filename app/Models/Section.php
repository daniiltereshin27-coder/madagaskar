<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

/** Разделы каталога (магазины, еда, развлечения, услуги) и их категории. */
final class Section
{
    public const CODES = ['shops', 'restaurants', 'entertainment', 'services'];

    /** Этажи как на текущем сайте; park — «Уличный парк». */
    public const FLOORS = ['1' => '1 этаж', '2' => '2 этаж', '3' => '3 этаж', '4' => '4 этаж', 'park' => 'Уличный парк'];

    private static array $cache = [];

    public static function all(): array
    {
        return self::$cache['all'] ??= DB::all('SELECT * FROM sections ORDER BY sort, id');
    }

    public static function byCode(string $code): ?array
    {
        foreach (self::all() as $s) {
            if ($s['code'] === $code) {
                return $s;
            }
        }
        return null;
    }

    public static function byId(int $id): ?array
    {
        foreach (self::all() as $s) {
            if ((int) $s['id'] === $id) {
                return $s;
            }
        }
        return null;
    }

    /** Считаем места на выбранном этаже, сохраняя тематику даже при нулевом результате. */
    public static function categories(int $sectionId, string $floor = ''): array
    {
        return DB::all(
            'SELECT c.id, c.title, c.slug,
                    SUM(CASE WHEN ? IS NULL OR t.floor = ? THEN 1 ELSE 0 END) AS n
               FROM categories c
               JOIN tenant_category tc ON tc.category_id = c.id
               JOIN tenants t ON t.id = tc.tenant_id AND t.section_id = c.section_id AND t.active = 1
              WHERE c.section_id = ?
              GROUP BY c.id, c.title, c.slug, c.sort
              ORDER BY c.sort, c.title',
            [$floor === '' ? null : $floor, $floor, $sectionId]
        );
    }

    public static function floorLabel(string $floor): string
    {
        return self::FLOORS[$floor] ?? $floor . ' этаж';
    }
}
