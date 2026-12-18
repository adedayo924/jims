<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;
use RuntimeException;

class PurchasePayment extends Model
{
    protected static string $table = 'purchase_payments';
    protected static array $fillable = [
        'purchase_id', 'supplier_id', 'user_id', 'amount', 'method',
        'reference', 'note', 'paid_at',
    ];

    public static function record(
        int $purchaseId,
        float $amount,
        string $method = 'cash',
        ?string $reference = null,
        ?string $note = null
    ): int {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be greater than zero.');
        }

        return Database::transaction(function () use ($purchaseId, $amount, $method, $reference, $note): int {
            $purchase = Database::fetch(
                'SELECT * FROM purchases WHERE id = ? FOR UPDATE',
                [$purchaseId]
            );
            if ($purchase === null) {
                throw new RuntimeException('Purchase not found.');
            }

            $outstanding = round((float) $purchase['total'] - (float) $purchase['paid_amount'], 2);
            if ($outstanding <= 0) {
                throw new RuntimeException('This purchase is already fully paid.');
            }
            if ($amount > $outstanding) {
                throw new RuntimeException('Payment exceeds the outstanding balance of ' . number_format($outstanding, 2) . '.');
            }

            $paymentId = self::create([
                'purchase_id' => $purchaseId,
                'supplier_id' => $purchase['supplier_id'],
                'user_id' => auth_id(),
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'note' => $note,
                'paid_at' => date('Y-m-d H:i:s'),
            ]);

            Database::query(
                'UPDATE purchases SET paid_amount = paid_amount + ? WHERE id = ?',
                [$amount, $purchaseId]
            );

            return $paymentId;
        });
    }
}
