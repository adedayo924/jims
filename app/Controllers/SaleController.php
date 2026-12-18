<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Models\StockMovement;
use App\Models\Store;

class SaleController
{
    public function index(Request $request): string
    {
        $where = 's.store_id = ?';
        $params = [user_store_id()];

        if ($from = (string) $request->query('date_from', '')) {
            $where .= ' AND s.created_at >= ?';
            $params[] = $from;
        }
        if ($to = (string) $request->query('date_to', '')) {
            $where .= ' AND s.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $to;
        }

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $total = (int) Database::value("SELECT COUNT(*) FROM sales s WHERE $where", $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $sales = Database::fetchAll(
            "SELECT s.*, u.name AS user_name, c.name AS customer_name, d.name AS distributor_name,
                    (SELECT COALESCE(SUM(r.total), 0) FROM sale_returns r WHERE r.sale_id = s.id) AS returned_total
             FROM sales s
             LEFT JOIN users u ON u.id = s.user_id
             LEFT JOIN customers c ON c.id = s.customer_id
             LEFT JOIN distributors d ON d.id = s.distributor_id
             WHERE $where
             ORDER BY s.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return view('sales.index', [
            'title' => 'Sales',
            'sales' => $sales,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'dateFrom' => $from,
            'dateTo' => $to,
        ]);
    }

    public function show(Request $request, int $id): string
    {
        $sale = Database::fetch(
            'SELECT s.*, u.name AS user_name, c.name AS customer_name, c.credit_limit, d.name AS distributor_name
             FROM sales s
             LEFT JOIN users u ON u.id = s.user_id
             LEFT JOIN customers c ON c.id = s.customer_id
             LEFT JOIN distributors d ON d.id = s.distributor_id
             WHERE s.id = ? AND s.store_id = ?',
            [$id, user_store_id()]
        );

        if ($sale === null) {
            abort(404, 'Sale not found.');
        }

        $items = Database::fetchAll('SELECT * FROM sale_items WHERE sale_id = ? ORDER BY id ASC', [$id]);
        $returns = Database::fetchAll(
            'SELECT r.*, u.name AS user_name
             FROM sale_returns r
             LEFT JOIN users u ON u.id = r.user_id
             WHERE r.sale_id = ?
             ORDER BY r.id DESC',
            [$id]
        );

        foreach ($items as &$item) {
            $item['returnable'] = max(0, (int) $item['quantity'] - (int) ($item['returned_quantity'] ?? 0));
        }
        unset($item);

        return view('sales.show', [
            'title' => 'Sale ' . $sale['invoice_number'],
            'sale' => $sale,
            'items' => $items,
            'returns' => $returns,
            'store' => Store::find((int) $sale['store_id']) ?? current_store(),
        ]);
    }

    public function cancel(Request $request, int $id)
    {
        if (!in_array(Auth::role(), ['admin', 'manager'], true)) {
            return $request->wantsJson()
                ? json(['success' => false, 'message' => 'Only a manager or administrator can cancel a sale.'], 403)
                : abort(403, 'Only a manager or administrator can cancel a sale.');
        }

        $sale = Database::fetch(
            'SELECT s.* FROM sales s WHERE s.id = ? AND s.store_id = ?',
            [$id, user_store_id()]
        );

        if ($sale === null) {
            return $request->wantsJson()
                ? json(['success' => false, 'message' => 'Sale not found.'], 404)
                : abort(404, 'Sale not found.');
        }

        if ($sale['status'] === 'cancelled') {
            return $request->wantsJson()
                ? json(['success' => false, 'message' => 'Sale is already cancelled.'], 422)
                : redirect('/sales/' . $id);
        }

        try {
            $cancelled = Database::transaction(function () use ($sale, $id): bool {
                $status = (string) Database::value(
                    'SELECT status FROM sales WHERE id = ? AND store_id = ? FOR UPDATE',
                    [$id, $sale['store_id']]
                );

                if ($status === 'cancelled') {
                    return false;
                }

                $items = Database::fetchAll('SELECT * FROM sale_items WHERE sale_id = ?', [$id]);

                foreach ($items as $item) {
                    $restore = (int) $item['quantity'] - (int) ($item['returned_quantity'] ?? 0);
                    if ($restore <= 0 || empty($item['product_id'])) {
                        continue;
                    }

                    Database::query(
                        'UPDATE product_store SET quantity = quantity + ? WHERE product_id = ? AND store_id = ?',
                        [$restore, $item['product_id'], $sale['store_id']]
                    );
                    StockMovement::record(
                        (int) $sale['store_id'],
                        (int) $item['product_id'],
                        $restore,
                        'sale_cancel',
                        'sale',
                        $id,
                        'Cancelled ' . $sale['invoice_number']
                    );
                }

                Database::query(
                    'UPDATE commissions SET status = ? WHERE sale_id = ?',
                    ['reversed', $id]
                );

                Database::query(
                    'UPDATE sales SET status = ? WHERE id = ?',
                    ['cancelled', $id]
                );

                Audit::log('sale.cancelled', 'sale', $id);

                return true;
            });

            if (!$cancelled) {
                return $request->wantsJson()
                    ? json(['success' => false, 'message' => 'Sale is already cancelled.'], 422)
                    : redirect('/sales/' . $id);
            }

            flash_success('Sale cancelled. Remaining stock and commissions reversed.');

            return $request->wantsJson()
                ? json(['success' => true])
                : redirect('/sales/' . $id);
        } catch (\RuntimeException $e) {
            flash_error('Could not cancel sale: ' . $e->getMessage());

            return back('/sales/' . $id);
        }
    }
}
