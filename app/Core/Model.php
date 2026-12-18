<?php

declare(strict_types=1);

namespace App\Core;

abstract class Model
{
    protected static string $table;
    protected static string $primaryKey = 'id';
    protected static array $fillable = [];

    public static function table(): string
    {
        return static::$table;
    }

    public static function all(string $orderBy = 'id DESC'): array
    {
        return Database::fetchAll('SELECT * FROM `' . static::$table . '` ORDER BY ' . $orderBy);
    }

    public static function find(int|string $id): ?array
    {
        return Database::fetch('SELECT * FROM `' . static::$table . '` WHERE `' . static::$primaryKey . '` = ?', [$id]);
    }

    public static function findOrFail(int|string $id): array
    {
        $row = static::find($id);
        if ($row === null) {
            abort(404, 'Record not found.');
        }

        return $row;
    }

    public static function where(string $column, mixed $value, string $operator = '='): array
    {
        return Database::fetchAll('SELECT * FROM `' . static::$table . '` WHERE `' . $column . '` ' . $operator . ' ?', [$value]);
    }

    public static function count(string $where = '', array $params = []): int
    {
        $sql = 'SELECT COUNT(*) FROM `' . static::$table . '`';
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }

        return (int) Database::value($sql, $params);
    }

    public static function create(array $data): int
    {
        return Database::insert(static::$table, static::filterFillable($data));
    }

    public static function update(int|string $id, array $data): bool
    {
        return Database::update(static::$table, static::filterFillable($data), '`' . static::$primaryKey . '` = ?', [(string) $id]);
    }

    public static function delete(int|string $id): bool
    {
        return Database::delete(static::$table, '`' . static::$primaryKey . '` = ?', [(string) $id]);
    }

    /**
     * Paginated result set.
     *
     * @return array{items: array, total: int, page: int, per_page: int, last_page: int}
     */
    public static function paginate(int $perPage = 20, string $where = '', array $params = [], string $orderBy = 'id DESC'): array
    {
        $page = max(1, (int) (Request::capture()->query('page', 1)));

        $whereSql = $where !== '' ? ' WHERE ' . $where : '';
        $total = (int) Database::value('SELECT COUNT(*) FROM `' . static::$table . '`' . $whereSql, $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $items = Database::fetchAll(
            'SELECT * FROM `' . static::$table . '`' . $whereSql . ' ORDER BY ' . $orderBy . ' LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
        ];
    }

    protected static function filterFillable(array $data): array
    {
        if (static::$fillable === []) {
            return $data;
        }

        return array_intersect_key($data, array_flip(static::$fillable));
    }
}
