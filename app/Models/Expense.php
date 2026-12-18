<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Expense extends Model
{
    protected static string $table = 'expenses';
    protected static array $fillable = ['store_id', 'user_id', 'description', 'amount', 'type', 'note'];
}
