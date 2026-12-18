<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Models\CashShift;

class CashShiftController
{
    public function index(Request $request): string
    {
        $storeId = user_store_id();
        $current = CashShift::currentForUser();

        $shifts = Database::fetchAll(
            'SELECT cs.*, u.name AS user_name,
                    (SELECT COUNT(*) FROM cash_movements cm WHERE cm.shift_id = cs.id AND cm.type = "sale") AS sale_count
             FROM cash_shifts cs
             LEFT JOIN users u ON u.id = cs.user_id
             WHERE cs.store_id = ?
             ORDER BY cs.id DESC
             LIMIT 50',
            [$storeId]
        );

        foreach ($shifts as &$shift) {
            $shift['expected'] = CashShift::expectedCash((int) $shift['id']);
        }
        unset($shift);

        return view('shifts.index', [
            'title' => 'Cash Shifts',
            'shifts' => $shifts,
            'current' => $current,
            'currentExpected' => $current !== null ? CashShift::expectedCash((int) $current['id']) : 0.0,
        ]);
    }

    public function open(Request $request)
    {
        $opening = max(0.0, (float) str_replace([',', ' '], '', (string) $request->input('opening_float', 0)));
        $notes = trim((string) $request->input('notes', ''));

        if (CashShift::currentForUser() !== null) {
            flash_error('You already have an open shift. Close it before opening another.');

            return back('/shifts');
        }

        $shiftId = CashShift::openForUser(user_store_id(), (int) Auth::id(), $opening, $notes ?: null);
        Audit::log('shift.opened', 'cash_shift', $shiftId, ['opening_float' => $opening]);
        flash_success('Cash shift opened.');

        return redirect('/shifts/' . $shiftId);
    }

    public function close(Request $request, int $id)
    {
        $shift = CashShift::find($id);
        if ($shift === null || (int) $shift['store_id'] !== user_store_id()) {
            abort(404, 'Shift not found.');
        }
        if ((int) $shift['user_id'] !== (int) Auth::id() && !Auth::isManagerOrAdmin()) {
            abort(403, 'You cannot close another cashier\'s shift.');
        }

        try {
            $closingAmount = (float) str_replace([',', ' '], '', (string) $request->input('closing_amount', 0));
            $result = CashShift::close($id, $closingAmount, trim((string) $request->input('notes', '')) ?: null);
            Audit::log('shift.closed', 'cash_shift', $id, $result);
            flash_success('Shift closed. Variance: ' . money($result['variance']) . '.');
        } catch (\RuntimeException $e) {
            flash_error($e->getMessage());
        }

        return redirect('/shifts/' . $id);
    }

    public function movement(Request $request, int $id)
    {
        $shift = CashShift::find($id);
        if ($shift === null || (int) $shift['store_id'] !== user_store_id()) {
            abort(404, 'Shift not found.');
        }
        if ((int) $shift['user_id'] !== (int) Auth::id() && !Auth::isManagerOrAdmin()) {
            abort(403, 'You cannot adjust another cashier\'s shift.');
        }

        $type = (string) $request->input('type', 'pay_in');
        $amount = abs((float) str_replace([',', ' '], '', (string) $request->input('amount', 0)));
        if (!in_array($type, ['pay_in', 'pay_out'], true) || $amount <= 0) {
            flash_error('Choose pay in or pay out and enter an amount greater than zero.');

            return back('/shifts/' . $id);
        }

        try {
            CashShift::addMovement($id, $type, $type === 'pay_in' ? $amount : -$amount, null, null, trim((string) $request->input('note', '')) ?: null);
            Audit::log('shift.' . $type, 'cash_shift', $id, ['amount' => $amount]);
            flash_success($type === 'pay_in' ? 'Cash added to drawer.' : 'Cash removed from drawer.');
        } catch (\RuntimeException $e) {
            flash_error($e->getMessage());
        }

        return redirect('/shifts/' . $id);
    }

    public function show(Request $request, int $id): string
    {
        $report = CashShift::report($id);
        if ($report === null || (int) $report['store_id'] !== user_store_id()) {
            abort(404, 'Shift not found.');
        }
        if ((int) $report['user_id'] !== (int) Auth::id() && !Auth::isManagerOrAdmin()) {
            abort(403, 'You cannot view another cashier\'s shift.');
        }

        return view('shifts.show', [
            'title' => 'Shift #' . $id,
            'shift' => $report,
        ]);
    }
}
