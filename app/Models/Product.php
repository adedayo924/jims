<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Product extends Model
{
    protected static string $table = 'products';
    protected static array $fillable = [
        'category_id', 'unit_id', 'brand_id', 'name', 'slug', 'sku', 'barcode',
        'cost_price', 'sell_price', 'tax_rate', 'commission_rate', 'alert_quantity', 'expiry_date', 'description', 'is_active',
    ];
}
