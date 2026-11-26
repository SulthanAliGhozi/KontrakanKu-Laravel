<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;
use Illuminate\Support\Facades\DB;

class Database
{
    private static ?PDO $instance = null;
    private static bool $sqliteFunctionsRegistered = false;
    private static bool $pgsqlFunctionsRegistered = false;

    private function __construct() {}
    private function __clone() {}
    public function __wakeup() { throw new RuntimeException("Cannot unserialize singleton"); }

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::$instance = DB::connection()->getPdo();
            self::setupDriverCompatibility(self::$instance);
        }

        return self::$instance;
    }

    public static function getPdo(): PDO
    {
        return self::getInstance();
    }

    private static function setupDriverCompatibility(PDO $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite' && !self::$sqliteFunctionsRegistered) {
            $pdo->sqliteCreateFunction('NOW', fn() => date('Y-m-d H:i:s'));
            $pdo->sqliteCreateFunction('CURRENT_DATE', fn() => date('Y-m-d'));
            $pdo->sqliteCreateFunction('CURDATE', fn() => date('Y-m-d'));
            $pdo->sqliteCreateFunction('DATE', fn($d) => substr((string)$d, 0, 10));
            $pdo->sqliteCreateFunction('CONCAT', fn(...$args) => implode('', $args));
            $pdo->sqliteCreateFunction('FORMAT', fn($n, $d = 0) => number_format((float)$n, (int)$d));
            $pdo->sqliteCreateFunction('FIELD', function($value, ...$fields) {
                $pos = array_search($value, $fields, true);
                return $pos !== false ? $pos + 1 : 0;
            });
            $pdo->sqliteCreateFunction('DATE_FORMAT', function($date, $format) {
                if (!$date) return null;
                $time = strtotime((string)$date);
                if ($time === false) return (string)$date;
                $phpFormat = str_replace(
                    ['%Y', '%y', '%m', '%c', '%d', '%e', '%H', '%h', '%i', '%s'],
                    ['Y', 'y', 'm', 'n', 'd', 'j', 'H', 'h', 'i', 's'],
                    (string)$format
                );
                return date($phpFormat, $time);
            });
            $pdo->sqliteCreateFunction('DATE_SUB', function($date, $interval) {
                return date('Y-m-d H:i:s', strtotime('-7 days', strtotime((string)$date)));
            });
            self::$sqliteFunctionsRegistered = true;
        }

        if ($driver === 'pgsql' && !self::$pgsqlFunctionsRegistered) {
            try {
                $pdo->exec("
                    CREATE OR REPLACE FUNCTION field(text, variadic text[]) RETURNS integer AS \$\$
                      SELECT coalesce(
                        (SELECT i FROM generate_subscripts(\$2, 1) i WHERE \$2[i] = \$1 LIMIT 1),
                        0
                      );
                    \$\$ LANGUAGE sql IMMUTABLE;

                    CREATE OR REPLACE FUNCTION date_format(timestamp, text) RETURNS text AS \$\$
                      SELECT to_char(\$1, replace(replace(\$2, '%Y', 'YYYY'), '%m', 'MM'));
                    \$\$ LANGUAGE sql IMMUTABLE;

                    CREATE OR REPLACE FUNCTION date_format(date, text) RETURNS text AS \$\$
                      SELECT to_char(\$1, replace(replace(\$2, '%Y', 'YYYY'), '%m', 'MM'));
                    \$\$ LANGUAGE sql IMMUTABLE;

                    CREATE OR REPLACE FUNCTION curdate() RETURNS date AS \$\$
                      SELECT CURRENT_DATE;
                    \$\$ LANGUAGE sql STABLE;

                    CREATE OR REPLACE FUNCTION format(numeric, integer) RETURNS text AS \$\$
                      SELECT to_char(\$1, 'FM999,999,999,999');
                    \$\$ LANGUAGE sql IMMUTABLE;

                    CREATE OR REPLACE FUNCTION format(bigint, integer) RETURNS text AS \$\$
                      SELECT to_char(\$1, 'FM999,999,999,999');
                    \$\$ LANGUAGE sql IMMUTABLE;

                    CREATE OR REPLACE FUNCTION format(integer, integer) RETURNS text AS \$\$
                      SELECT to_char(\$1, 'FM999,999,999,999');
                    \$\$ LANGUAGE sql IMMUTABLE;

                    UPDATE pg_cast SET castcontext = 'a' WHERE (castsource = 'integer'::regtype AND casttarget = 'boolean'::regtype) OR (castsource = 'boolean'::regtype AND casttarget = 'integer'::regtype);
                ");
            } catch (\Throwable $e) {}
            self::$pgsqlFunctionsRegistered = true;
        }
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $pdo = self::getInstance();
        self::setupDriverCompatibility($pdo);

        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql') {
            $sql = str_replace('`', '"', $sql);
        }

        try {
            if (empty($params)) {
                return $pdo->query($sql);
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new RuntimeException("Database query error: " . $e->getMessage() . " | SQL: " . $sql, (int) $e->getCode(), $e);
        }
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::query($sql, $params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result !== false ? $result : null;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::query($sql, $params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function fetchColumn(string $sql, array $params = [], int $column = 0): mixed
    {
        $stmt = self::query($sql, $params);
        $result = $stmt->fetchColumn($column);
        return $result !== false ? $result : null;
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::query($sql, $params);
        return $stmt->rowCount();
    }

    public static function lastInsertId(): string
    {
        return (string) self::getInstance()->lastInsertId();
    }

    public static function insert(string $table, array $data): string|int
    {
        if (empty($data)) {
            throw new RuntimeException("Cannot perform insert: data array is empty.");
        }

        $cleanTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        $columns = array_keys($data);
        $escapedColumns = array_map(fn($col) => '"' . preg_replace('/[^a-zA-Z0-9_]/', '', $col) . '"', $columns);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = sprintf(
            'INSERT INTO "%s" (%s) VALUES (%s)',
            $cleanTable,
            implode(', ', $escapedColumns),
            implode(', ', $placeholders)
        );

        self::query($sql, array_values($data));
        $lastId = self::getInstance()->lastInsertId();

        if ($lastId && $lastId !== '0') {
            return is_numeric($lastId) ? (int) $lastId : $lastId;
        }

        if (isset($data['id'])) {
            return $data['id'];
        }

        return $lastId;
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        if (empty($data)) {
            return 0;
        }

        $cleanTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        $fields = [];
        $values = [];

        foreach ($data as $column => $value) {
            $fields[] = '"' . preg_replace('/[^a-zA-Z0-9_]/', '', $column) . '" = ?';
            $values[] = $value;
        }

        $sql = sprintf('UPDATE "%s" SET %s WHERE %s', $cleanTable, implode(', ', $fields), $where);
        $params = array_merge($values, $whereParams);

        return self::execute($sql, $params);
    }

    public static function delete(string $table, string $where, array $whereParams = []): int
    {
        $cleanTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        $sql = sprintf('DELETE FROM "%s" WHERE %s', $cleanTable, $where);
        return self::execute($sql, $whereParams);
    }

    public static function beginTransaction(): bool
    {
        return self::getInstance()->beginTransaction();
    }

    public static function commit(): bool
    {
        return self::getInstance()->commit();
    }

    public static function rollBack(): bool
    {
        return self::getInstance()->rollBack();
    }

    public static function transaction(callable $callback): mixed
    {
        self::beginTransaction();
        try {
            $result = $callback(self::getInstance());
            self::commit();
            return $result;
        } catch (\Throwable $e) {
            self::rollBack();
            throw $e;
        }
    }
}
