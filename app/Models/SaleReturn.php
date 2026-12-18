<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class SaleReturn extends Model
{
    protected static string $table = 'sale_returns';
    protected static array $fillable = [
        'store_id', 'sale_id', 'user_id', 'invoice_number',
        'subtotal', 'tax_amount', 'total', 'reason',
    ];
}
