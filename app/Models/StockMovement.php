<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class StockMovement extends Model
{
    protected static string $table = 'stock_movements';
    protected static array $fillable = [
        'store_id', 'product_id', 'user_id', 'type', 'quantity',
        'balance_after', 'reference_type', 'reference_id', 'note',
    ];

    public static function record(
        int $storeId,
        int $productId,
        int $quantity,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $note = null
    ): int {
        $balance = (int) Database::value(
            'SELECT COALESCE(quantity, 0) FROM product_store WHERE product_id = ? AND store_id = ?',
            [$productId, $storeId]
        );

        return self::create([
            'store_id' => $storeId,
            'product_id' => $productId,
            'user_id' => auth_id(),
            'type' => $type,
            'quantity' => $quantity,
            'balance_after' => $balance,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'note' => $note,
        ]);
    }
}
