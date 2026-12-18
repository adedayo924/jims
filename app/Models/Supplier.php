<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Supplier extends Model
{
    protected static string $table = 'suppliers';
    protected static array $fillable = ['name', 'email', 'phone', 'address'];
}
