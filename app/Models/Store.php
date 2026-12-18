<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class Store extends Model
{
    protected static string $table = 'stores';
    protected static array $fillable = [
        'name', 'code', 'address', 'phone', 'email',
        'currency', 'currency_symbol', 'is_active', 'is_default',
    ];

    /** The active/default store, cached per request. */
    public static function default(): ?array
    {
        static $cache = null;

        if ($cache === null) {
            $row = Database::fetch('SELECT * FROM stores WHERE is_default = 1 ORDER BY id LIMIT 1');
            $cache = $row !== null ? $row : Database::fetch('SELECT * FROM stores ORDER BY id LIMIT 1');
        }

        return $cache;
    }
}
