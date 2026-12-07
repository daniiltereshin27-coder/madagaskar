<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;

/** Тонкая обёртка над PDO: одно соединение на запрос, только prepared statements. */
final class DB
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(
                (string) Config::get('db.dsn'),
                Config::get('db.user'),
                Config::get('db.pass'),
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            if (self::driver() === 'sqlite') {
                self::$pdo->exec('PRAGMA foreign_keys = ON');
                // В SQLite LOWER() не знает кириллицу — для поиска подменяем на mb_strtolower (в MySQL работает штатно)
                self::$pdo->sqliteCreateFunction('lower', static fn ($v) => $v === null ? null : mb_strtolower((string) $v), 1);
            }
        }
        return self::$pdo;
    }

    public static function driver(): string
    {
        return explode(':', (string) Config::get('db.dsn'), 2)[0];
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $v = self::query($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $cols),
            implode(', ', array_map(static fn ($c) => ':' . $c, $cols))
        );
        self::query($sql, $data);
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $set = implode(', ', array_map(static fn ($c) => "$c = :$c", array_keys($data)));
        return self::query("UPDATE $table SET $set WHERE $where", $data + $whereParams)->rowCount();
    }

    /** Есть ли рабочее подключение (для страниц, которые умеют жить без БД). */
    public static function available(): bool
    {
        try {
            self::pdo();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
