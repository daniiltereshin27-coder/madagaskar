<?php
/**
 * Установка базы данных.
 *
 *   php scripts/install.php                       — создать таблицы (если их нет) и первого администратора
 *   php scripts/install.php --seed                — то же + демо-данные (database/seed.php)
 *   php scripts/install.php --fresh --seed        — удалить все таблицы и создать заново (только для разработки!)
 *   php scripts/install.php --dump-seed           — записать демо-данные в database/seed.sql
 *   php scripts/install.php --admin=email:пароль  — создать или обновить администратора
 *
 * Схема написана для MySQL; для локальной разработки на SQLite она переводится автоматически.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;

if (PHP_SAPI !== 'cli') {
    exit("Запускайте из командной строки.\n");
}

$args = array_slice($argv, 1);
$has = static fn (string $flag): bool => in_array($flag, $args, true);
$driver = DB::driver();

/** Схема MySQL → SQLite (только то, что используется в schema.sql). */
function schema_for_driver(string $sql, string $driver): string
{
    if ($driver !== 'sqlite') {
        return $sql;
    }
    $sql = str_replace('INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
    $sql = preg_replace('/\)\s*ENGINE=[^;]+;/', ');', $sql);
    return str_replace(' UNSIGNED', '', $sql);
}

function split_sql(string $sql): array
{
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    return array_values(array_filter(array_map('trim', explode(';', $sql))));
}

function table_exists(string $table): bool
{
    try {
        DB::query("SELECT 1 FROM $table LIMIT 1");
        return true;
    } catch (Throwable) {
        return false;
    }
}

$tables = ['login_attempts', 'redirects', 'subscribers', 'requests', 'pages', 'adv_formats', 'adv_page', 'tenant_page', 'movies', 'home_blocks',
    'banners', 'event_images', 'events', 'promotions', 'tenant_images', 'tenant_category', 'tenants', 'categories',
    'sections', 'settings', 'users'];

if ($has('--dump-seed')) {
    $seed = require ROOT . '/database/seed.php';
    $out = "-- Демо-данные сайта ТРЦ «Мадагаскар». Сгенерировано: php scripts/install.php --dump-seed\n"
        . "-- Даты акций и мероприятий заданы относительно дня создания файла.\n\n";
    foreach ($seed as $table => $rows) {
        foreach ($rows as $row) {
            $vals = array_map(static fn ($v) => $v === null ? 'NULL' : (is_int($v) ? (string) $v : "'" . str_replace("'", "''", (string) $v) . "'"), $row);
            $out .= sprintf("INSERT INTO %s (%s) VALUES (%s);\n", $table, implode(', ', array_keys($row)), implode(', ', $vals));
        }
        $out .= "\n";
    }
    file_put_contents(ROOT . '/database/seed.sql', $out);
    echo "database/seed.sql записан.\n";
    exit(0);
}

if ($has('--fresh')) {
    if (!App\Core\Config::isDev()) {
        exit("--fresh доступен только при env = dev.\n");
    }
    if ($driver === 'sqlite') {
        DB::pdo()->exec('PRAGMA foreign_keys = OFF');
    } else {
        DB::pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
    }
    foreach ($tables as $t) {
        DB::pdo()->exec("DROP TABLE IF EXISTS $t");
    }
    if ($driver === 'sqlite') {
        DB::pdo()->exec('PRAGMA foreign_keys = ON');
    } else {
        DB::pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
    echo "Таблицы удалены.\n";
}

if (!table_exists('users')) {
    $schema = schema_for_driver((string) file_get_contents(ROOT . '/database/schema.sql'), $driver);
    foreach (split_sql($schema) as $stmt) {
        DB::pdo()->exec($stmt);
    }
    echo "Таблицы созданы ($driver).\n";
} else {
    // Сайт уже установлен: создаём только новые таблицы (и их индексы), существующие не трогаем
    $schema = schema_for_driver((string) file_get_contents(ROOT . '/database/schema.sql'), $driver);
    $created = [];
    foreach (split_sql($schema) as $stmt) {
        if (preg_match('/^CREATE TABLE (\w+)/i', $stmt, $m) && !table_exists($m[1])) {
            DB::pdo()->exec($stmt);
            $created[] = $m[1];
        } elseif (preg_match('/^CREATE INDEX \w+ ON (\w+)/i', $stmt, $m) && in_array($m[1], $created, true)) {
            DB::pdo()->exec($stmt);
        }
    }
    echo $created ? 'Добавлены таблицы: ' . implode(', ', $created) . "\n" : "Таблицы уже есть — схема не трогается.\n";

    // Новые колонки в существующих таблицах
    $columns = [
        ['tenants', 'on_home', 'TINYINT(1) NOT NULL DEFAULT 0'],
    ];
    foreach ($columns as [$table, $column, $def]) {
        $exists = $driver === 'sqlite'
            ? in_array($column, array_column(DB::all("PRAGMA table_info($table)"), 'name'), true)
            : (bool) DB::all("SHOW COLUMNS FROM $table LIKE " . DB::pdo()->quote($column));
        if (!$exists) {
            DB::pdo()->exec("ALTER TABLE $table ADD COLUMN $column $def");
            echo "Добавлена колонка $table.$column\n";
        }
    }
}

if ($has('--seed')) {
    $seed = require ROOT . '/database/seed.php';
    DB::pdo()->beginTransaction();
    foreach ($seed as $table => $rows) {
        foreach ($rows as $row) {
            DB::insert($table, $row);
        }
    }
    DB::pdo()->commit();
    echo 'Демо-данные загружены: ' . implode(', ', array_map(static fn ($t, $r) => "$t " . count($r), array_keys($seed), $seed)) . "\n";
}

// Администратор
$adminArg = null;
foreach ($args as $a) {
    if (str_starts_with($a, '--admin=')) {
        $adminArg = substr($a, 8);
    }
}
if ($adminArg !== null) {
    [$email, $pass] = array_pad(explode(':', $adminArg, 2), 2, '');
    $email = mb_strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 10) {
        exit("Нужен корректный e-mail и пароль не короче 10 символов: --admin=email:пароль\n");
    }
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    if (DB::value('SELECT id FROM users WHERE email = ?', [$email])) {
        DB::query("UPDATE users SET password_hash = ?, role = 'admin', active = 1 WHERE email = ?", [$hash, $email]);
        echo "Пароль администратора $email обновлён.\n";
    } else {
        DB::insert('users', ['email' => $email, 'name' => 'Администратор', 'password_hash' => $hash, 'role' => 'admin']);
        echo "Администратор $email создан.\n";
    }
} elseif ((int) DB::value('SELECT COUNT(*) FROM users') === 0) {
    echo "Пользователей нет. Создайте администратора: php scripts/install.php --admin=email:пароль\n";
}
