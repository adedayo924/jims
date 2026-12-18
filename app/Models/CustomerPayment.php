<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class CustomerPayment extends Model
{
    protected static string $table = 'customer_payments';
    protected static array $fillable = [
        'customer_id', 'sale_id', 'user_id', 'amount', 'method',
        'reference', 'note', 'paid_at',
    ];

    public static function outstandingForCustomer(int $customerId): float
    {
        return round((float) Database::value(
            "SELECT COALESCE(SUM(total - paid), 0) FROM sales
             WHERE customer_id = ? AND status = 'completed' AND total > paid",
            [$customerId]
        ), 2);
    }

    public static function record(
        int $customerId,
        float $amount,
        ?int $saleId = null,
        string $method = 'cash',
        ?string $reference = null,
        ?string $note = null
    ): int {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new \RuntimeException('Payment amount must be greater than zero.');
        }

        return Database::transaction(function () use ($customerId, $amount, $saleId, $method, $reference, $note): int {
            $remaining = $amount;

            if ($saleId !== null) {
                $sale = Database::fetch(
                    'SELECT * FROM sales WHERE id = ? AND customer_id = ? FOR UPDATE',
                    [$saleId, $customerId]
                );
                if ($sale === null) {
                    throw new \RuntimeException('Credit sale not found.');
                }
                $due = round((float) $sale['total'] - (float) $sale['paid'], 2);
                if ($due <= 0) {
                    throw new \RuntimeException('This sale is already fully paid.');
                }
                if ($amount > $due) {
                    throw new \RuntimeException('Payment exceeds the outstanding balance of ' . number_format($due, 2) . '.');
                }

                Database::query('UPDATE sales SET paid = paid + ? WHERE id = ?', [$amount, $saleId]);
                $remaining = 0;
            } else {
                $sales = Database::fetchAll(
                    "SELECT id, total, paid FROM sales
                     WHERE customer_id = ? AND status = 'completed' AND total > paid
                     ORDER BY created_at ASC, id ASC FOR UPDATE",
                    [$customerId]
                );

                foreach ($sales as $sale) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $due = round((float) $sale['total'] - (float) $sale['paid'], 2);
                    $allocation = min($remaining, $due);
                    Database::query('UPDATE sales SET paid = paid + ? WHERE id = ?', [$allocation, (int) $sale['id']]);
                    $remaining = round($remaining - $allocation, 2);
                }

                if ($remaining > 0) {
                    throw new \RuntimeException('Payment exceeds this customer\'s outstanding credit.');
                }
            }

            return self::create([
                'customer_id' => $customerId,
                'sale_id' => $saleId,
                'user_id' => auth_id(),
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'note' => $note,
                'paid_at' => date('Y-m-d H:i:s'),
            ]);
        });
    }
}
