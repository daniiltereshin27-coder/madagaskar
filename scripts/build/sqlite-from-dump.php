<?php
declare(strict_types=1);

/**
 * Локальная копия сайта без MySQL: загружает SQL-файл сборки (database/install.sql, синтаксис MySQL) в файл SQLite.
 *
 *   php scripts/build/sqlite-from-dump.php <install.sql> <madagatc.sqlite>
 *
 * Только для проверки сборки на своём компьютере; на хостинге — MySQL и импорт install.sql через phpMyAdmin.
 */

if (PHP_SAPI !== 'cli' || count($argv) < 3) {
    exit("Использование: php sqlite-from-dump.php <install.sql> <файл.sqlite>\n");
}
[, $sqlFile, $dbFile] = $argv;
if (is_file($dbFile)) {
    unlink($dbFile);
}

$sql = (string) file_get_contents($sqlFile);
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Структура: всё до первого INSERT, синтаксис MySQL → SQLite
$cut = strpos($sql, "\nINSERT");
$schema = substr($sql, 0, $cut === false ? strlen($sql) : $cut);
$schema = preg_replace('/^\s*(SET |--).*$/m', '', $schema);
$schema = str_replace('INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $schema);
$schema = preg_replace('/\)\s*ENGINE=[^;]+;/', ');', $schema);
$pdo->exec(str_replace(' UNSIGNED', '', $schema));

// Данные: строки в MySQL экранированы обратным слешем, в SQLite — удвоенной кавычкой
$pdo->beginTransaction();
$n = 0;
foreach (explode("\n", substr($sql, (int) $cut)) as $line) {
    if (!str_starts_with($line, 'INSERT')) {
        continue;
    }
    $line = preg_replace_callback("/'((?:\\\\.|[^'\\\\])*)'/s", static function (array $m): string {
        $v = strtr($m[1], ['\\\\' => '\\', "\\'" => "'", '\\0' => "\0", '\\r' => "\r", '\\n' => "\n"]);
        return "'" . str_replace("'", "''", $v) . "'";
    }, $line);
    $pdo->exec($line);
    $n++;
}
$pdo->commit();
echo "SQLite: $dbFile ($n записей)\n";
