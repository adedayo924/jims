<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class PurchaseItem extends Model
{
    protected static string $table = 'purchase_items';
    protected static array $fillable = ['purchase_id', 'product_id', 'quantity', 'cost_price', 'subtotal'];
}
