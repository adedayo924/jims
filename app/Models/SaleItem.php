<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class SaleItem extends Model
{
    protected static string $table = 'sale_items';
    protected static array $fillable = [
        'sale_id', 'product_id', 'product_name', 'product_sku',
        'quantity', 'returned_quantity', 'unit_price', 'cost_price', 'subtotal',
    ];
}

