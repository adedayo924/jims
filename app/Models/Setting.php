<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class Setting extends Model
{
    protected static string $table = 'settings';
    protected static array $fillable = ['key', 'value'];

    /** Read a single setting value. */
    public static function get(string $key, mixed $default = null): mixed
    {
        $row = Database::fetch('SELECT value FROM settings WHERE `key` = ?', [$key]);

        return ($row['value'] ?? null) !== null ? $row['value'] : $default;
    }

    /** Write a single setting value (insert or update). */
    public static function set(string $key, mixed $value): void
    {
        $exists = self::where('key', $key);

        if (isset($exists[0])) {
            self::update((int) $exists[0]['id'], ['key' => $key, 'value' => (string) $value]);
        } else {
            self::create(['key' => $key, 'value' => (string) $value]);
        }
    }
}
