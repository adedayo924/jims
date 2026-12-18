<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class StockTransfer extends Model
{
    protected static string $table = 'stock_transfers';
    protected static array $fillable = ['product_id', 'store_from', 'store_to', 'user_id', 'quantity', 'note'];
}
