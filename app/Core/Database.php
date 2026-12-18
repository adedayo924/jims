<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;

class Database
{
    private static ?PDO $pdo = null;

    public static function connect(
        string $host = '127.0.0.1',
        string $port = '3306',
        string $database = '',
        string $username = 'root',
        string $password = ''
    ): void {
        if (self::$pdo !== null) {
            return;
        }

        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';charset=utf8mb4';

        try {
            self::$pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new \RuntimeException('Database connection failed: ' . $e->getMessage());
        }
    }

    /**
     * Make sure the target database exists without requiring CREATE DATABASE
     * privileges. On hosts that pre-create the database (e.g. InfinityFree) we
     * simply connect to it directly; on local dev hosts (WAMP) we create it.
     *
     * @throws \RuntimeException when the database cannot be reached or created.
     */
    public static function ensureDatabase(
        string $host,
        string $port,
        string $database,
        string $username,
        string $password
    ): void {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ];

        // 1. Pre-created database (shared hosting): just connect to it.
        try {
            new PDO(
                'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';charset=utf8mb4',
                $username,
                $password,
                $options
            );

            return;
        } catch (PDOException $e) {
            $connectError = $e->getMessage();
        }

        // 2. Local dev: create the database, then reconnect through connect().
        try {
            $server = new PDO(
                'mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4',
                $username,
                $password,
                $options
            );
            $safeDb = str_replace('`', '', $database);
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . $safeDb . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (PDOException $e) {
            throw new \RuntimeException(
                'Could not connect to database "' . $database . '": ' . $connectError
                . ' (and could not create it: ' . $e->getMessage() . '). '
                . 'On shared hosts such as InfinityFree, create the database in the control panel first '
                . 'and enter its exact name.'
            );
        }
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            throw new \RuntimeException('Database not connected. Call Database::connect() first.');
        }

        return self::$pdo;
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::query($sql, $params)->fetchColumn();

        return $value === false ? null : $value;
    }

    public static function execute(string $sql, array $params = []): bool
    {
        return self::query($sql, $params)->rowCount() >= 0;
    }

    /**
     * Run a schema file that contains multiple SQL statements. Statements are
     * split on ';' and executed one at a time (comment lines are ignored), so
     * installs work even on hosts where the PDO driver has multi-statement
     * support disabled by default.
     */
    public static function execSchema(string $sql): void
    {
        $statements = preg_split('/;[\r\n]*/', $sql);
        if ($statements === false) {
            throw new \RuntimeException('Could not parse the schema file.');
        }

        foreach ($statements as $statement) {
            $lines = array_values(array_filter(
                explode("\n", $statement),
                static fn (string $line): bool => !str_starts_with(trim($line), '--')
            ));
            $statement = trim(implode("\n", $lines));
            if ($statement === '') {
                continue;
            }
            self::pdo()->exec($statement);
        }
    }

    public static function lastId(): int
    {
        return (int) self::pdo()->lastInsertId();
    }

    /** Insert a row, returning the new id. Only whitelisted keys are used. */
    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);

        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $columns) . '`) VALUES (' . implode(',', $placeholders) . ')';

        $params = [];
        foreach ($data as $key => $value) {
            $params[':' . $key] = $value;
        }

        self::query($sql, $params);

        return self::lastId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): bool
    {
        $sets = [];
        $params = [];
        foreach ($data as $key => $value) {
            $sets[] = '`' . $key . '` = ?';
            $params[] = $value;
        }
        foreach ($whereParams as $value) {
            $params[] = $value;
        }

        $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE ' . $where;

        self::query($sql, $params);

        return true;
    }

    public static function delete(string $table, string $where, array $params = []): bool
    {
        self::query('DELETE FROM `' . $table . '` WHERE ' . $where, $params);

        return true;
    }

    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();

        if ($pdo->inTransaction()) {
            return $callback();
        }

        $pdo->beginTransaction();
        try {
            $result = $callback();
            $pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function isConnected(): bool
    {
        return self::$pdo !== null;
    }
}
