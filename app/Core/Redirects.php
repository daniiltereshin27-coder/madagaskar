<?php
declare(strict_types=1);

namespace App\Core;

/**
 * 301-редиректы: таблица redirects из админки + правила для служебных адресов старого сайта (1С-Битрикс).
 */
final class Redirects
{
    public static function find(string $path, string $query): ?string
    {
        // Поиск по магазинам на старом сайте жил отдельно
        if ($path === '/shops/search/') {
            return '/search/' . ($query !== '' ? '?' . $query : '');
        }

        try {
            $row = DB::one(
                'SELECT new_url FROM redirects WHERE old_url IN (?, ?) AND active = 1 LIMIT 1',
                [$path . ($query !== '' ? '?' . $query : ''), $path]
            );
            if ($row) {
                DB::query('UPDATE redirects SET hits = hits + 1 WHERE old_url IN (?, ?)', [$path . ($query !== '' ? '?' . $query : ''), $path]);
                return $row['new_url'];
            }
        } catch (\Throwable) {
            // нет БД — нет редиректов
        }
        return null;
    }
}
