<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Sale extends Model
{
    protected static string $table = 'sales';
    protected static array $fillable = [
        'store_id', 'user_id', 'customer_id', 'invoice_number',
        'subtotal', 'discount_type', 'discount_value', 'discount_amount', 'tax_amount', 'total', 'paid', 'change', 'status', 'payment_method', 'shift_id',
    ];
}

