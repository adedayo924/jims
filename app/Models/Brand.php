<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Brand extends Model
{
    protected static string $table = 'brands';
    protected static array $fillable = ['name', 'slug'];
}
