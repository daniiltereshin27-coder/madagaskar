<?php
declare(strict_types=1);

/**
 * Выгрузка базы для хостинга: один SQL-файл (структура MySQL + текущий контент) для импорта через phpMyAdmin.
 *
 *   php scripts/export-mysql.php <файл.sql> --admin=email:пароль [--public=<папка public сборки>]
 *
 * Берёт контент из базы, указанной в config.php (на разработке — storage/dev.sqlite).
 * Не переносит заявки, попытки входа и пользователей разработки: вместо них — один администратор из --admin.
 * Ссылки на файлы, которых нет в public/ (например, тестовый медиакит), обнуляются.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;

if (PHP_SAPI !== 'cli') {
    exit;
}

$out = $argv[1] ?? '';
$admin = null;
$public = PUB;
foreach (array_slice($argv, 2) as $a) {
    if (str_starts_with($a, '--admin=')) {
        $admin = explode(':', substr($a, 8), 2) + [1 => ''];
    } elseif (str_starts_with($a, '--public=')) {
        $public = rtrim(substr($a, 9), '/\\');
    }
}
if ($out === '' || $admin === null || !filter_var($admin[0], FILTER_VALIDATE_EMAIL) || strlen($admin[1]) < 10) {
    exit("Использование: php scripts/export-mysql.php <файл.sql> --admin=email:пароль (пароль от 10 символов)\n");
}

$skip = ['requests', 'login_attempts', 'users', 'subscribers'];

$q = static function (mixed $v): string {
    if ($v === null) {
        return 'NULL';
    }
    if (is_int($v) || is_float($v)) {
        return (string) $v;
    }
    return "'" . str_replace(['\\', "'", "\0", "\r", "\n"], ['\\\\', "\\'", '\\0', '\\r', '\\n'], (string) $v) . "'";
};

/** Путь к файлу в public/, которого нет на диске, — пустая строка (не тащим на хостинг битые ссылки). */
$fileOk = static fn (string $path): bool => $path === '' || !str_starts_with($path, '/uploads/files/') || is_file($public . $path);

$schema = (string) file_get_contents(ROOT . '/database/schema.sql');
preg_match_all('/^CREATE TABLE (\w+)/m', $schema, $m);

$sql = "-- Сайт ТРЦ «Мадагаскар»: структура и контент для MySQL 8 / MariaDB 10.6+.\n"
    . "-- Импорт: phpMyAdmin → выбрать пустую базу → «Импорт» → этот файл (кодировка utf-8).\n\n"
    . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n"
    . preg_replace('/^\s*--.*$/m', '', $schema) . "\n";

foreach ($m[1] as $table) {
    if (in_array($table, $skip, true)) {
        continue;
    }
    $rows = DB::all("SELECT * FROM $table ORDER BY 1");
    if (!$rows) {
        continue;
    }
    $sql .= "\n-- $table\n";
    foreach ($rows as $row) {
        if ($table === 'adv_page') {
            $data = json_decode((string) $row['data'], true) ?: [];
            if (!$fileOk((string) ($data['mediakit'] ?? ''))) {
                $data['mediakit'] = '';
            }
            $row['data'] = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $cols = array_keys($row);
        $sql .= 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_map($q, array_values($row))) . ");\n";
    }
}

$sql .= "\n-- Администратор (пароль можно сменить в админке → /admin/profile/ (ссылка с именем в меню админки))\n"
    . 'INSERT INTO users (email, name, password_hash, role, active) VALUES ('
    . $q(mb_strtolower($admin[0])) . ", 'Администратор', " . $q(password_hash($admin[1], PASSWORD_DEFAULT)) . ", 'admin', 1);\n"
    . "\nSET FOREIGN_KEY_CHECKS = 1;\n";

file_put_contents($out, $sql);
echo "Записано: $out (" . round(strlen($sql) / 1024) . " КБ)\n";
