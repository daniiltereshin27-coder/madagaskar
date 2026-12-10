<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

/** Арендаторы: магазины, кафе, развлечения, услуги. */
final class Tenant
{
    public const PER_PAGE = 24;

    /** Сортировки каталога (как на текущем сайте + «новые» из ТЗ). */
    public const SORTS = [
        'az'         => 'По алфавиту А–Я',
        'za'         => 'По алфавиту Я–А',
        'floor_asc'  => 'По этажам ↑',
        'floor_desc' => 'По этажам ↓',
        'new'        => 'Сначала новые',
    ];

    private const FLOOR_ORDER = "CASE t.floor WHEN '1' THEN 1 WHEN '2' THEN 2 WHEN '3' THEN 3 WHEN '4' THEN 4 ELSE 5 END";

    private const COLUMNS = 't.id, t.section_id, t.slug, t.title, t.floor, t.place, t.logo, t.photo, t.scheme_id, t.excerpt, t.tags, t.created_at, s.code AS section_code,
        (SELECT c.title FROM categories c JOIN tenant_category tc2 ON tc2.category_id = c.id WHERE tc2.tenant_id = t.id ORDER BY c.sort LIMIT 1) AS category';

    /**
     * Список для каталога.
     * @param array{floor?:string,cat?:string,sort?:string} $f
     * @return array{items: array, total: int}
     */
    public static function paginate(int $sectionId, array $f, int $page, int $perPage = self::PER_PAGE): array
    {
        $where = ['t.section_id = ?', 't.active = 1'];
        $params = [$sectionId];
        if (!empty($f['floor'])) {
            $where[] = 't.floor = ?';
            $params[] = $f['floor'];
        }
        if (!empty($f['cat'])) {
            $where[] = 't.id IN (SELECT tc.tenant_id FROM tenant_category tc JOIN categories c ON c.id = tc.category_id WHERE c.section_id = ? AND c.slug = ?)';
            $params[] = $sectionId;
            $params[] = $f['cat'];
        }
        $sql = ' FROM tenants t JOIN sections s ON s.id = t.section_id WHERE ' . implode(' AND ', $where);
        $total = (int) DB::value('SELECT COUNT(*)' . $sql, $params);

        $order = match ($f['sort'] ?? 'az') {
            'za'         => 't.title DESC',
            'floor_asc'  => self::FLOOR_ORDER . ', t.title',
            'floor_desc' => self::FLOOR_ORDER . ' DESC, t.title',
            'new'        => 't.created_at DESC, t.id DESC',
            default      => 't.title',
        };
        $offset = max(0, ($page - 1) * $perPage);
        $items = DB::all('SELECT ' . self::COLUMNS . $sql . " ORDER BY $order LIMIT $perPage OFFSET $offset", $params);

        return ['items' => self::withPromoFlag($items), 'total' => $total];
    }

    public static function find(string $sectionCode, string $slug): ?array
    {
        $t = DB::one(
            'SELECT t.*, s.code AS section_code FROM tenants t JOIN sections s ON s.id = t.section_id
              WHERE s.code = ? AND t.slug = ? AND t.active = 1',
            [$sectionCode, $slug]
        );
        if (!$t) {
            return null;
        }
        $t['hours'] = json_decode((string) $t['hours'], true) ?: [];
        $t['socials'] = json_decode((string) $t['socials'], true) ?: [];
        $t['images'] = DB::all('SELECT image FROM tenant_images WHERE tenant_id = ? ORDER BY sort, id', [$t['id']]);
        $t['categories'] = DB::all(
            'SELECT c.id, c.title, c.slug FROM categories c JOIN tenant_category tc ON tc.category_id = c.id WHERE tc.tenant_id = ? ORDER BY c.sort',
            [$t['id']]
        );
        return $t;
    }

    /** Похожие: та же категория, затем тот же раздел. */
    public static function similar(array $tenant, int $limit = 4): array
    {
        $catIds = array_map(static fn ($c) => (int) $c['id'], $tenant['categories']);
        $items = [];
        if ($catIds) {
            $in = implode(',', $catIds);
            $items = DB::all(
                'SELECT DISTINCT ' . self::COLUMNS . ' FROM tenants t JOIN sections s ON s.id = t.section_id
                   JOIN tenant_category tc ON tc.tenant_id = t.id
                  WHERE tc.category_id IN (' . $in . ') AND t.id <> ? AND t.active = 1
                  ORDER BY t.sort, t.title LIMIT ' . $limit,
                [$tenant['id']]
            );
        }
        if (count($items) < $limit) {
            $exclude = array_merge([(int) $tenant['id']], array_map(static fn ($t) => (int) $t['id'], $items));
            $more = DB::all(
                'SELECT ' . self::COLUMNS . ' FROM tenants t JOIN sections s ON s.id = t.section_id
                  WHERE t.section_id = ? AND t.active = 1 AND t.id NOT IN (' . implode(',', $exclude) . ')
                  ORDER BY t.sort, t.title LIMIT ' . ($limit - count($items)),
                [$tenant['section_id']]
            );
            $items = array_merge($items, $more);
        }
        return self::withPromoFlag($items);
    }

    /** Для табов на главной. */
    public static function forHome(string $sectionCode, int $limit = 8): array
    {
        return self::withPromoFlag(DB::all(
            'SELECT ' . self::COLUMNS . ' FROM tenants t JOIN sections s ON s.id = t.section_id
              WHERE s.code = ? AND t.active = 1
              ORDER BY CASE WHEN t.photo <> \'\' THEN 0 ELSE 1 END, t.sort, t.title LIMIT ' . $limit,
            [$sectionCode]
        ));
    }

    /** Этажи для главной: число арендаторов и несколько названий. */
    public static function floors(): array
    {
        $rows = DB::all("SELECT floor, title FROM tenants WHERE active = 1 AND floor IN ('1','2','3','4') ORDER BY sort, title");
        $floors = [];
        foreach (['1', '2', '3', '4'] as $f) {
            $floors[$f] = ['count' => 0, 'names' => []];
        }
        foreach ($rows as $r) {
            $floors[$r['floor']]['count']++;
            if (count($floors[$r['floor']]['names']) < 4) {
                $floors[$r['floor']]['names'][] = $r['title'];
            }
        }
        return $floors;
    }

    public static function bySlugs(array $slugs): array
    {
        if (!$slugs) {
            return [];
        }
        $rows = DB::all(
            'SELECT ' . self::COLUMNS . ' FROM tenants t JOIN sections s ON s.id = t.section_id
              WHERE t.active = 1 AND t.slug IN (' . implode(',', array_fill(0, count($slugs), '?')) . ')',
            array_values($slugs)
        );
        $bySlug = array_column($rows, null, 'slug');
        return array_values(array_filter(array_map(static fn ($s) => $bySlug[$s] ?? null, $slugs)));
    }

    public static function search(string $q, int $limit = 24): array
    {
        $like = '%' . mb_strtolower($q) . '%';
        return self::withPromoFlag(DB::all(
            'SELECT ' . self::COLUMNS . ' FROM tenants t JOIN sections s ON s.id = t.section_id
              WHERE t.active = 1 AND (LOWER(t.title) LIKE ? OR LOWER(t.tags) LIKE ? OR LOWER(t.slug) LIKE ?)
              ORDER BY CASE WHEN LOWER(t.title) LIKE ? THEN 0 ELSE 1 END, s.sort, t.title LIMIT ' . $limit,
            [$like, $like, $like, mb_strtolower($q) . '%']
        ));
    }

    public static function url(array $t): string
    {
        return '/' . $t['section_code'] . '/' . $t['slug'] . '/';
    }

    /** «2 этаж · Место 2-5» */
    public static function location(array $t): string
    {
        $s = Section::floorLabel((string) $t['floor']);
        return $t['place'] !== '' ? $s . ' · Место ' . $t['place'] : $s;
    }

    /** Помечает арендаторов, у которых есть действующие акции (ссылка «Акции» в карточке). */
    private static function withPromoFlag(array $items): array
    {
        if (!$items) {
            return $items;
        }
        $ids = array_map(static fn ($t) => (int) $t['id'], $items);
        $with = DB::all(
            'SELECT DISTINCT tenant_id FROM promotions WHERE tenant_id IN (' . implode(',', $ids) . ') AND ' . Promotion::ACTIVE,
            [date('Y-m-d')]
        );
        $set = array_flip(array_map(static fn ($r) => (int) $r['tenant_id'], $with));
        foreach ($items as &$t) {
            $t['has_promos'] = isset($set[(int) $t['id']]);
        }
        return $items;
    }
}
