<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use RuntimeException;

class Commission
{
    /**
     * Record a commission payment and allocate it FIFO across outstanding
     * earned commissions. Locking the rows keeps concurrent payments exact.
     *
     * @return array{payment_id: int, allocated: float, outstanding_before: float}
     */
    public static function payOutstanding(
        int $distributorId,
        float $amount,
        ?int $paidBy = null,
        ?string $reference = null,
        ?string $note = null
    ): array {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be greater than zero.');
        }

        return Database::transaction(function () use ($distributorId, $amount, $paidBy, $reference, $note): array {
            $rows = Database::fetchAll(
                "SELECT id, commission_amount, paid_amount
                 FROM commissions
                 WHERE distributor_id = ? AND status = 'earned' AND paid_amount < commission_amount
                 ORDER BY created_at ASC, id ASC
                 FOR UPDATE",
                [$distributorId]
            );

            $outstanding = 0.0;
            foreach ($rows as $row) {
                $outstanding += max(0.0, round((float) $row['commission_amount'] - (float) $row['paid_amount'], 2));
            }
            $outstanding = round($outstanding, 2);

            if ($outstanding <= 0) {
                throw new RuntimeException('There is no outstanding commission for this distributor.');
            }

            if ($amount > $outstanding) {
                throw new RuntimeException('Payment exceeds the outstanding commission of ' . number_format($outstanding, 2) . '.');
            }

            $remaining = $amount;
            foreach ($rows as $row) {
                if ($remaining <= 0) {
                    break;
                }

                $lineOutstanding = max(0.0, round((float) $row['commission_amount'] - (float) $row['paid_amount'], 2));
                if ($lineOutstanding <= 0) {
                    continue;
                }

                $allocation = min($remaining, $lineOutstanding);
                $newPaid = round((float) $row['paid_amount'] + $allocation, 2);
                $newStatus = $newPaid >= round((float) $row['commission_amount'], 2) ? 'paid' : 'earned';

                Database::query(
                    'UPDATE commissions SET paid_amount = ?, status = ? WHERE id = ?',
                    [$newPaid, $newStatus, (int) $row['id']]
                );

                $remaining = round($remaining - $allocation, 2);
            }

            $paymentId = Database::insert('commission_payments', [
                'distributor_id' => $distributorId,
                'amount' => $amount,
                'reference' => $reference,
                'note' => $note,
                'paid_by' => $paidBy,
            ]);

            return [
                'payment_id' => $paymentId,
                'allocated' => $amount,
                'outstanding_before' => $outstanding,
            ];
        });
    }

    public static function outstandingForDistributor(int $distributorId): float
    {
        return round((float) Database::value(
            "SELECT COALESCE(SUM(commission_amount - paid_amount), 0)
             FROM commissions
             WHERE distributor_id = ? AND status = 'earned' AND paid_amount < commission_amount",
            [$distributorId]
        ), 2);
    }
}
