<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use PDOStatement;
use Throwable;

/** PDO wrapper: prepared statements only, nested transactions through savepoints. */
final class Database
{
    private static ?PDO $pdo = null;
    private static int $depth = 0;

    public static function connect(array $c): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int) ($c['port'] ?? 3306), $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass'] ?? '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
        $tz = (string) Config::get('db_timezone', '+06:00');
        $pdo->exec("SET time_zone = '" . preg_replace('/[^0-9+:\-]/', '', $tz) . "'");
        $pdo->exec("SET sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION,ERROR_FOR_DIVISION_BY_ZERO'");
        return self::$pdo = $pdo;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::connect((array) Config::env('db', []));
        }
        return self::$pdo;
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $r = self::query($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $r = self::query($sql, $params)->fetchColumn();
        return $r === false ? null : $r;
    }

    public static function execute(string $sql, array $params = []): int
    {
        return self::query($sql, $params)->rowCount();
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        self::assertIdent($table);
        array_map([self::class, 'assertIdent'], $cols);
        $sql = sprintf('INSERT INTO `%s` (`%s`) VALUES (%s)', $table, implode('`,`', $cols), implode(',', array_fill(0, count($cols), '?')));
        self::query($sql, array_values($data));
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        self::assertIdent($table);
        array_map([self::class, 'assertIdent'], array_keys($data));
        $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($data)));
        return self::execute("UPDATE `$table` SET $set WHERE $where", [...array_values($data), ...$whereParams]);
    }

    /** Run $fn atomically. Nested calls use savepoints so inner failures roll back only their own work. */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $outer = self::$depth === 0;
        $sp = 'sp_' . self::$depth;
        $outer ? $pdo->beginTransaction() : $pdo->exec("SAVEPOINT $sp");
        self::$depth++;
        try {
            $result = $fn();
            self::$depth--;
            $outer ? $pdo->commit() : $pdo->exec("RELEASE SAVEPOINT $sp");
            return $result;
        } catch (Throwable $e) {
            self::$depth--;
            try {
                $outer ? $pdo->rollBack() : $pdo->exec("ROLLBACK TO SAVEPOINT $sp");
            } catch (Throwable) {
            }
            throw $e;
        }
    }

    private static function assertIdent(string $name): void
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException('Invalid SQL identifier');
        }
    }
}
