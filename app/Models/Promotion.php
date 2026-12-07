<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

/**
 * Акции. Действующая = включена, не в архиве и дата окончания не прошла.
 * Проверка по дате есть в каждом запросе, поэтому акция пропадает с сайта сразу,
 * даже если ночной cron (scripts/cron/archive.php) ещё не отработал.
 */
final class Promotion
{
    public const ACTIVE = 'active = 1 AND archived = 0 AND date_to >= ?';

    private const COLUMNS = 'p.id, p.slug, p.title, p.subtitle, p.image, p.tenant_id, p.date_from, p.date_to,
        t.title AS tenant_title, t.slug AS tenant_slug, s.code AS section_code';

    private const FROM = ' FROM promotions p LEFT JOIN tenants t ON t.id = p.tenant_id LEFT JOIN sections s ON s.id = t.section_id ';

    /** @param string $section код раздела или 'mall' (акции самого ТРЦ без арендатора) */
    public static function active(string $section = '', int $limit = 0): array
    {
        $where = 'p.active = 1 AND p.archived = 0 AND p.date_to >= ?';
        $params = [date('Y-m-d')];
        if ($section === 'mall') {
            $where .= ' AND p.tenant_id IS NULL';
        } elseif ($section !== '') {
            $where .= ' AND s.code = ?';
            $params[] = $section;
        }
        return DB::all(
            'SELECT ' . self::COLUMNS . self::FROM . 'WHERE ' . $where . ' ORDER BY p.sort, p.date_to, p.id DESC' . ($limit ? " LIMIT $limit" : ''),
            $params
        );
    }

    /** Разделы, по которым есть действующие акции — для чипсов фильтра. */
    public static function sectionsWithPromos(): array
    {
        $rows = DB::all(
            'SELECT DISTINCT COALESCE(s.code, \'mall\') AS code' . self::FROM . 'WHERE p.active = 1 AND p.archived = 0 AND p.date_to >= ?',
            [date('Y-m-d')]
        );
        return array_column($rows, 'code');
    }

    /** Акция по слагу без учёта даты: контроллер сам решает, отдавать или уводить 301 на список. */
    public static function find(string $slug): ?array
    {
        return DB::one('SELECT p.*, t.title AS tenant_title, t.slug AS tenant_slug, t.floor AS tenant_floor, t.place AS tenant_place, s.code AS section_code'
            . self::FROM . 'WHERE p.slug = ? AND p.active = 1', [$slug]);
    }

    public static function isExpired(array $p): bool
    {
        return (int) $p['archived'] === 1 || $p['date_to'] < date('Y-m-d');
    }

    public static function byTenant(int $tenantId): array
    {
        return DB::all('SELECT ' . self::COLUMNS . self::FROM . 'WHERE p.tenant_id = ? AND p.active = 1 AND p.archived = 0 AND p.date_to >= ? ORDER BY p.date_to',
            [$tenantId, date('Y-m-d')]);
    }

    public static function others(int $excludeId, int $limit = 3): array
    {
        return DB::all('SELECT ' . self::COLUMNS . self::FROM . 'WHERE p.id <> ? AND p.active = 1 AND p.archived = 0 AND p.date_to >= ? ORDER BY p.sort, p.date_to LIMIT ' . $limit,
            [$excludeId, date('Y-m-d')]);
    }

    public static function search(string $q, int $limit = 12): array
    {
        $like = '%' . mb_strtolower($q) . '%';
        return DB::all('SELECT ' . self::COLUMNS . self::FROM
            . 'WHERE p.active = 1 AND p.archived = 0 AND p.date_to >= ? AND (LOWER(p.title) LIKE ? OR LOWER(p.subtitle) LIKE ? OR LOWER(t.title) LIKE ?) ORDER BY p.date_to LIMIT ' . $limit,
            [date('Y-m-d'), $like, $like, $like]);
    }

    /** Подпись даты для карточки: «до 31 декабря» или «с 10 декабря» для будущих. */
    public static function dateLabel(array $p): string
    {
        if ($p['date_from'] && $p['date_from'] > date('Y-m-d')) {
            return 'с ' . ru_date($p['date_from']);
        }
        return 'до ' . ru_date($p['date_to']);
    }

    public static function url(array $p): string
    {
        return '/promotions/' . $p['slug'] . '/';
    }
}
