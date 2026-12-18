<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Expense;

class ExpenseController
{
    public function index(Request $request): string
    {
        $where = 'e.store_id = ?';
        $params = [user_store_id()];

        if ($from = (string) $request->query('date_from', '')) {
            $where .= ' AND e.created_at >= ?';
            $params[] = $from;
        }
        if ($to = (string) $request->query('date_to', '')) {
            $where .= ' AND e.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $to;
        }

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $totals = Database::fetch(
            "SELECT COUNT(*) AS total, COALESCE(SUM(e.amount), 0) AS total_amount FROM expenses e WHERE $where",
            $params
        );
        $total = (int) $totals['total'];
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $expenses = Database::fetchAll(
            "SELECT e.*, u.name AS user_name
             FROM expenses e
             LEFT JOIN users u ON u.id = e.user_id
             WHERE $where
             ORDER BY e.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return view('expenses.index', [
            'title' => 'Expenses',
            'expenses' => $expenses,
            'totalExpenses' => (float) $totals['total_amount'],
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'dateFrom' => $from,
            'dateTo' => $to,
        ]);
    }

    public function store(Request $request)
    {
        $storeId = user_store_id();
        if ($storeId <= 0) {
            abort(500, 'No store configured.');
        }

        $input = $request->all();
        if (isset($input['amount']) && is_string($input['amount'])) {
            $input['amount'] = str_replace([',', ' '], '', trim($input['amount']));
        }

        $errors = Validator::validate($input, [
            'type' => 'required|in:expense,purchase',
            'description' => 'required|max:255',
            'amount' => 'required|numeric|gte:0',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/expenses');
        }

        Expense::create([
            'store_id' => $storeId,
            'user_id' => Auth::id(),
            'type' => $input['type'],
            'description' => trim((string) $input['description']),
            'amount' => (float) $input['amount'],
            'note' => ($input['note'] ?? '') ?: null,
        ]);

        flash_success(($input['type'] === 'purchase' ? 'Purchase' : 'Expense') . ' added.');

        return back('/expenses');
    }
}
