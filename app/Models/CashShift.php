<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;
use RuntimeException;

class CashShift extends Model
{
    protected static string $table = 'cash_shifts';
    protected static array $fillable = [
        'store_id', 'user_id', 'opening_float', 'expected_cash',
        'closing_amount', 'variance', 'status', 'notes', 'opened_at', 'closed_at',
    ];

    public static function currentForUser(?int $userId = null): ?array
    {
        $userId ??= auth_id();
        if ($userId === null) {
            return null;
        }

        return Database::fetch(
            "SELECT * FROM cash_shifts WHERE user_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1",
            [$userId]
        );
    }

    public static function openForUser(int $storeId, int $userId, float $openingFloat = 0.0, ?string $notes = null): int
    {
        $current = self::currentForUser($userId);
        if ($current !== null) {
            return (int) $current['id'];
        }

        return self::create([
            'store_id' => $storeId,
            'user_id' => $userId,
            'opening_float' => round($openingFloat, 2),
            'expected_cash' => round($openingFloat, 2),
            'status' => 'open',
            'notes' => $notes,
            'opened_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function expectedCash(int $shiftId): float
    {
        $shift = self::find($shiftId);
        if ($shift === null) {
            throw new RuntimeException('Shift not found.');
        }

        $movements = (float) Database::value(
            'SELECT COALESCE(SUM(amount), 0) FROM cash_movements WHERE shift_id = ?',
            [$shiftId]
        );

        return round((float) $shift['opening_float'] + $movements, 2);
    }

    public static function addMovement(
        int $shiftId,
        string $type,
        float $amount,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $note = null
    ): int {
        $shift = self::find($shiftId);
        if ($shift === null || $shift['status'] !== 'open') {
            throw new RuntimeException('The cash shift is not open.');
        }

        return Database::insert('cash_movements', [
            'shift_id' => $shiftId,
            'store_id' => (int) $shift['store_id'],
            'user_id' => auth_id() ?? (int) $shift['user_id'],
            'type' => $type,
            'amount' => round($amount, 2),
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'note' => $note,
        ]);
    }

    public static function recordSale(int $saleId, float $amount): void
    {
        $shift = self::currentForUser();
        if ($shift === null || $amount <= 0) {
            return;
        }

        self::addMovement((int) $shift['id'], 'sale', $amount, 'sale', $saleId);
        Database::query('UPDATE sales SET shift_id = ? WHERE id = ?', [(int) $shift['id'], $saleId]);
    }

    public static function recordRefund(int $saleId, float $amount): void
    {
        $shift = self::currentForUser();
        if ($shift === null || $amount <= 0) {
            return;
        }

        self::addMovement((int) $shift['id'], 'refund', -abs($amount), 'sale_return', $saleId);
    }

    public static function close(int $shiftId, float $closingAmount, ?string $notes = null): array
    {
        return Database::transaction(function () use ($shiftId, $closingAmount, $notes): array {
            $shift = Database::fetch(
                'SELECT * FROM cash_shifts WHERE id = ? FOR UPDATE',
                [$shiftId]
            );

            if ($shift === null) {
                throw new RuntimeException('Shift not found.');
            }
            if ($shift['status'] !== 'open') {
                throw new RuntimeException('This shift is already closed.');
            }

            $expected = self::expectedCash($shiftId);
            $closing = round($closingAmount, 2);
            $variance = round($closing - $expected, 2);

            Database::update('cash_shifts', [
                'expected_cash' => $expected,
                'closing_amount' => $closing,
                'variance' => $variance,
                'status' => 'closed',
                'notes' => $notes,
                'closed_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [$shiftId]);

            return ['expected' => $expected, 'closing' => $closing, 'variance' => $variance];
        });
    }

    public static function report(int $shiftId): ?array
    {
        $shift = Database::fetch(
            'SELECT cs.*, u.name AS user_name, s.name AS store_name
             FROM cash_shifts cs
             LEFT JOIN users u ON u.id = cs.user_id
             LEFT JOIN stores s ON s.id = cs.store_id
             WHERE cs.id = ?',
            [$shiftId]
        );
        if ($shift === null) {
            return null;
        }

        $shift['movements'] = Database::fetchAll(
            'SELECT * FROM cash_movements WHERE shift_id = ? ORDER BY created_at ASC, id ASC',
            [$shiftId]
        );
        $shift['sales'] = Database::fetchAll(
            "SELECT payment_method, COUNT(*) AS sale_count, COALESCE(SUM(total), 0) AS total
             FROM sales WHERE shift_id = ? AND status = 'completed'
             GROUP BY payment_method",
            [$shiftId]
        );
        $shift['expected'] = self::expectedCash($shiftId);

        return $shift;
    }
}
