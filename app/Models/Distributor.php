<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Distributor extends Model
{
    protected static string $table = 'distributors';
    protected static array $fillable = [
        'name', 'code', 'phone', 'email', 'address', 'is_active',
    ];
}
