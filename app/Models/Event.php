<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;

/** Мероприятия в ТРЦ. Предстоящие — с сегодняшнего дня и позже, остальные — «Прошедшие». */
final class Event
{
    public const PAST_PER_PAGE = 12;

    private const COLUMNS = 'id, slug, title, starts_at, ends_at, time_text, place, image, excerpt, lottery';

    private static function todayStart(): string
    {
        return date('Y-m-d') . ' 00:00:00';
    }

    public static function upcoming(int $limit = 0): array
    {
        return DB::all(
            'SELECT ' . self::COLUMNS . ' FROM events WHERE active = 1 AND COALESCE(ends_at, starts_at) >= ? ORDER BY starts_at' . ($limit ? " LIMIT $limit" : ''),
            [self::todayStart()]
        );
    }

    /** @return array{items: array, total: int} */
    public static function past(int $page, int $perPage = self::PAST_PER_PAGE): array
    {
        $params = [self::todayStart()];
        $where = ' FROM events WHERE active = 1 AND COALESCE(ends_at, starts_at) < ?';
        $offset = max(0, ($page - 1) * $perPage);
        return [
            'items' => DB::all('SELECT ' . self::COLUMNS . $where . " ORDER BY starts_at DESC LIMIT $perPage OFFSET $offset", $params),
            'total' => (int) DB::value('SELECT COUNT(*)' . $where, $params),
        ];
    }

    /** Ближайшее мероприятие с розыгрышем — для блока «Розыгрыш» над списком. */
    public static function nextLottery(): ?array
    {
        return DB::one('SELECT ' . self::COLUMNS . ' FROM events WHERE active = 1 AND lottery = 1 AND starts_at >= ? ORDER BY starts_at LIMIT 1', [self::todayStart()]);
    }

    public static function find(string $slug): ?array
    {
        $e = DB::one('SELECT * FROM events WHERE slug = ? AND active = 1', [$slug]);
        if ($e) {
            $e['images'] = DB::all('SELECT image FROM event_images WHERE event_id = ? ORDER BY sort, id', [$e['id']]);
        }
        return $e;
    }

    public static function isPast(array $e): bool
    {
        return ($e['ends_at'] ?: $e['starts_at']) < self::todayStart();
    }

    public static function others(int $excludeId, int $limit = 3): array
    {
        $items = DB::all('SELECT ' . self::COLUMNS . ' FROM events WHERE active = 1 AND id <> ? AND starts_at >= ? ORDER BY starts_at LIMIT ' . $limit,
            [$excludeId, self::todayStart()]);
        if (count($items) < $limit) {
            $items = array_merge($items, DB::all('SELECT ' . self::COLUMNS . ' FROM events WHERE active = 1 AND id <> ? AND starts_at < ? ORDER BY starts_at DESC LIMIT ' . ($limit - count($items)),
                [$excludeId, self::todayStart()]));
        }
        return $items;
    }

    public static function search(string $q, int $limit = 12): array
    {
        $like = '%' . mb_strtolower($q) . '%';
        return DB::all('SELECT ' . self::COLUMNS . ' FROM events WHERE active = 1 AND (LOWER(title) LIKE ? OR LOWER(excerpt) LIKE ?) ORDER BY starts_at DESC LIMIT ' . $limit,
            [$like, $like]);
    }

    /** «12 декабря, 12:00» или «12 декабря, с 12:00 до 16:00» */
    public static function when(array $e, bool $withYear = false): string
    {
        $date = ru_date($e['starts_at'], $withYear);
        if ($e['time_text'] !== '') {
            return $date . ', ' . $e['time_text'];
        }
        $time = date('H:i', strtotime($e['starts_at']));
        return $time === '00:00' ? $date : $date . ', ' . $time;
    }

    public static function url(array $e): string
    {
        return '/events/' . $e['slug'] . '/';
    }
}
