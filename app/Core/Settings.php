<?php
declare(strict_types=1);

namespace App\Core;

/** Настройки сайта: значения из таблицы settings поверх config/defaults.php. */
final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            $values = require ROOT . '/config/defaults.php';
            try {
                foreach (DB::all('SELECT name, value FROM settings') as $row) {
                    $values[$row['name']] = $row['value'];
                }
            } catch (\Throwable) {
                // База ещё не создана — работаем на значениях по умолчанию
            }
            self::$cache = $values;
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        return (string) (self::all()[$key] ?? $default);
    }

    public static function set(string $key, string $value): void
    {
        $exists = DB::value('SELECT COUNT(*) FROM settings WHERE name = ?', [$key]);
        if ($exists) {
            DB::query('UPDATE settings SET value = ? WHERE name = ?', [$value, $key]);
        } else {
            DB::insert('settings', ['name' => $key, 'value' => $value]);
        }
        self::$cache = null;
    }

    /** Часы работы на сегодня с учётом особых дат. */
    public static function todayHours(): string
    {
        $special = json_decode(self::get('hours_special', '{}'), true) ?: [];
        $today = date('Y-m-d');
        if (!empty($special[$today])) {
            return (string) $special[$today];
        }
        return self::get('hours_open') . '–' . self::get('hours_close');
    }
}
