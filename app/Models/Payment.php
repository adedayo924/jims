<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Payment extends Model
{
    protected static string $table = 'payments';
    protected static array $fillable = ['sale_id', 'user_id', 'method', 'amount', 'reference'];
}
