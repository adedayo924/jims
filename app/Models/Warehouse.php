<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Warehouse extends Model
{
    protected static string $table = 'warehouses';
    protected static array $fillable = ['name', 'code', 'address', 'phone', 'is_active'];
}
