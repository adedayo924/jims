<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Customer extends Model
{
    protected static string $table = 'customers';
    protected static array $fillable = ['name', 'email', 'phone', 'address', 'credit_limit', 'notes'];
}

