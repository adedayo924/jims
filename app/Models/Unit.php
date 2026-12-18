<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Unit extends Model
{
    protected static string $table = 'units';
    protected static array $fillable = ['name', 'code', 'short_name'];
}
