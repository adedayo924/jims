<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Models\PurchasePayment;
use App\Models\StockMovement;
use App\Models\Supplier;

class PurchaseController
{
    public function index(Request $request): string
    {
        $storeId = user_store_id();

        $where = 'pu.store_id = ?';
        $params = [$storeId];

        if ($from = (string) $request->query('date_from', '')) {
            $where .= ' AND DATE(pu.created_at) >= ?';
            $params[] = $from;
        }
        if ($to = (string) $request->query('date_to', '')) {
            $where .= ' AND DATE(pu.created_at) <= ?';
            $params[] = $to;
        }

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $total = (int) Database::value("SELECT COUNT(*) FROM purchases pu WHERE $where", $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $purchases = Database::fetchAll(
            "SELECT pu.*, s.name AS supplier_name, u.name AS user_name,
                    (pu.total - pu.paid_amount) AS due_amount
             FROM purchases pu
             LEFT JOIN suppliers s ON s.id = pu.supplier_id
             LEFT JOIN users u ON u.id = pu.user_id
             WHERE $where
             ORDER BY pu.id DESC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        $payables = Database::fetch(
            "SELECT COALESCE(SUM(total - paid_amount), 0) AS total_due,
                    COUNT(*) AS order_count
             FROM purchases
             WHERE store_id = ? AND total > paid_amount",
            [$storeId]
        );

        $products = Database::fetchAll(
            'SELECT p.id, p.name, p.sku, p.cost_price, COALESCE(ps.quantity, 0) AS stock
             FROM products p
             LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE p.is_active = 1
             ORDER BY p.name ASC',
            [$storeId]
        );

        return view('purchases.index', [
            'title' => 'Purchases',
            'purchases' => $purchases,
            'suppliers' => Supplier::all('name ASC'),
            'products' => $products,
            'payables' => $payables,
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
        $items = $request->input('items', []);

        if (!is_array($items) || count($items) === 0) {
            Session::flashOld($request->all());
            flash_error('Add at least one item to the purchase.');

            return back('/purchases');
        }

        $storeId = user_store_id();
        if ($storeId <= 0) {
            abort(500, 'No store configured.');
        }

        try {
            Database::transaction(function () use ($items, $request, $storeId): void {
                $total = 0.0;
                $prepared = [];

                foreach ($items as $item) {
                    if (!is_array($item)) {
                        throw new \RuntimeException('Invalid purchase item.');
                    }

                    $productId = (int) ($item['product_id'] ?? 0);
                    $qty = (int) ($item['quantity'] ?? 0);
                    $costRaw = (string) ($item['cost_price'] ?? 0);
                    $cost = (float) str_replace([',', ' '], '', trim($costRaw));

                    if ($productId <= 0 || $qty <= 0 || $cost < 0) {
                        throw new \RuntimeException('Each item needs a product, quantity greater than zero and a valid cost.');
                    }

                    $subtotal = round($qty * $cost, 2);
                    $total += $subtotal;
                    $prepared[] = ['product_id' => $productId, 'qty' => $qty, 'cost' => round($cost, 2), 'subtotal' => $subtotal];
                }

                $ids = array_column($prepared, 'product_id');
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $productRows = Database::fetchAll(
                    "SELECT id, alert_quantity FROM products WHERE id IN ($placeholders)",
                    $ids
                );
                $productsById = [];
                foreach ($productRows as $row) {
                    $productsById[(int) $row['id']] = $row;
                }
                foreach ($prepared as $line) {
                    if (!isset($productsById[$line['product_id']])) {
                        throw new \RuntimeException('A selected product no longer exists.');
                    }
                }

                $invoice = $this->uniquePo();
                $total = round($total, 2);
                $paidRaw = (string) $request->input('amount_paid', 0);
                $paidClean = (float) str_replace([',', ' '], '', trim($paidRaw));
                $paidNow = min($total, max(0.0, round($paidClean, 2)));

                $purchaseId = Database::insert('purchases', [
                    'store_id' => $storeId,
                    'supplier_id' => !empty($request->input('supplier_id')) ? (int) $request->input('supplier_id') : null,
                    'user_id' => Auth::id(),
                    'invoice_number' => $invoice,
                    'subtotal' => $total,
                    'tax_amount' => 0,
                    'total' => $total,
                    'paid_amount' => $paidNow,
                    'status' => 'received',
                ]);

                foreach ($prepared as $line) {
                    Database::insert('purchase_items', [
                        'purchase_id' => $purchaseId,
                        'product_id' => $line['product_id'],
                        'quantity' => $line['qty'],
                        'cost_price' => $line['cost'],
                        'subtotal' => $line['subtotal'],
                    ]);

                    $alertQty = (int) ($productsById[$line['product_id']]['alert_quantity'] ?? 0);
                    Database::query(
                        'INSERT INTO product_store (product_id, store_id, quantity, alert_quantity)
                         VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)',
                        [$line['product_id'], $storeId, $line['qty'], $alertQty > 0 ? $alertQty : 10]
                    );
                    Database::query('UPDATE products SET cost_price = ? WHERE id = ?', [$line['cost'], $line['product_id']]);
                    StockMovement::record(
                        $storeId,
                        $line['product_id'],
                        $line['qty'],
                        'purchase',
                        'purchase',
                        $purchaseId,
                        'Received on ' . $invoice
                    );
                }

                if ($paidNow > 0) {
                    PurchasePayment::record(
                        $purchaseId,
                        $paidNow,
                        (string) $request->input('payment_method', 'cash'),
                        $invoice,
                        'Payment recorded with purchase order'
                    );
                }

                Audit::log('purchase.created', 'purchase', $purchaseId, [
                    'invoice' => $invoice,
                    'total' => $total,
                    'paid' => $paidNow,
                ]);
            });

            flash_success('Purchase order created, stock updated and product costs refreshed.');
        } catch (\RuntimeException $e) {
            Session::flashOld($request->all());
            flash_error($e->getMessage());
        }

        return back('/purchases');
    }

    public function pay(Request $request, int $id)
    {
        $purchase = Database::fetch(
            'SELECT * FROM purchases WHERE id = ? AND store_id = ?',
            [$id, user_store_id()]
        );
        if ($purchase === null) {
            abort(404, 'Purchase not found.');
        }

        try {
            $amountRaw = (string) $request->input('amount', 0);
            $amount = (float) str_replace([',', ' '], '', trim($amountRaw));
            $paymentId = PurchasePayment::record(
                $id,
                $amount,
                (string) $request->input('method', 'cash'),
                trim((string) $request->input('reference', '')) ?: null,
                trim((string) $request->input('note', '')) ?: null
            );

            Audit::log('purchase.payment', 'purchase', $id, ['payment_id' => $paymentId, 'amount' => $amount]);
            flash_success('Supplier payment recorded.');
        } catch (\RuntimeException $e) {
            flash_error($e->getMessage());
        }

        return back('/purchases');
    }

    private function uniquePo(): string
    {
        do {
            $po = 'PO-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while (Database::fetch('SELECT id FROM purchases WHERE invoice_number = ?', [$po]) !== null);

        return $po;
    }
}
