<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Purchase extends Model
{
    protected static string $table = 'purchases';
    protected static array $fillable = [
        'store_id', 'supplier_id', 'user_id', 'invoice_number',
        'subtotal', 'tax_amount', 'total', 'paid_amount', 'status',
    ];
}

