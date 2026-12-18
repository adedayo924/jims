<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\StockTransfer;

class InventoryController
{
    public function index(Request $request): string
    {
        $store = current_store();
        $storeId = (int) ($store['id'] ?? 0);

        $filter = (string) $request->query('filter', 'in');
        if (!in_array($filter, ['in', 'all', 'low', 'out'], true)) {
            $filter = 'in';
        }

        $where = 'ps.store_id = ?';
        $params = [$storeId];
        if ($filter === 'in') {
            $where .= ' AND ps.quantity > 0';
        } elseif ($filter === 'low') {
            $where .= ' AND ps.quantity > 0 AND ps.quantity <= COALESCE(ps.alert_quantity, p.alert_quantity)';
        } elseif ($filter === 'out') {
            $where .= ' AND ps.quantity <= 0';
        }

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $where .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $total = (int) Database::value(
            "SELECT COUNT(*) FROM product_store ps INNER JOIN products p ON p.id = ps.product_id WHERE $where",
            $params
        );
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $products = Database::fetchAll(
            "SELECT p.*, ps.quantity AS stock, ps.alert_quantity AS store_alert, c.name AS category_name, u.name AS unit_name
             FROM product_store ps
             INNER JOIN products p ON p.id = ps.product_id
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN units u ON u.id = p.unit_id
             WHERE $where
             ORDER BY p.name ASC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        $lowStock = Database::fetchAll(
            'SELECT p.*, COALESCE(ps.quantity, 0) AS stock, COALESCE(ps.alert_quantity, p.alert_quantity) AS store_alert
             FROM products p
             LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE p.is_active = 1 AND COALESCE(ps.quantity, 0) <= COALESCE(ps.alert_quantity, p.alert_quantity)
             ORDER BY COALESCE(ps.quantity, 0) ASC
             LIMIT 50',
            [$storeId]
        );

        $expiryAlertDays = (int) Setting::get('expiry_alert_days', 30);
        $expiringSoon = Database::fetchAll(
            'SELECT p.*, ps.quantity AS stock, ps.alert_quantity AS store_alert
             FROM products p
             INNER JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE ps.quantity > 0
               AND p.expiry_date IS NOT NULL
               AND p.expiry_date < DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY p.expiry_date ASC
             LIMIT 50',
            [$storeId, $expiryAlertDays]
        );

        $deadStock = Database::fetchAll(
            "SELECT p.*, COALESCE(ps.quantity, 0) AS stock
             FROM products p
             LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE p.is_active = 1 AND COALESCE(ps.quantity, 0) > 0
               AND NOT EXISTS (
                   SELECT 1 FROM sale_items si
                   INNER JOIN sales s ON s.id = si.sale_id
                   WHERE si.product_id = p.id AND s.store_id = ? AND s.status = 'completed'
                     AND s.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
               )
             ORDER BY COALESCE(ps.quantity, 0) DESC
             LIMIT 30",
            [$storeId, $storeId]
        );

        $movements = Database::fetchAll(
            'SELECT sm.*, p.name AS product_name, p.sku, u.name AS user_name
             FROM stock_movements sm
             INNER JOIN products p ON p.id = sm.product_id
             LEFT JOIN users u ON u.id = sm.user_id
             WHERE sm.store_id = ?
             ORDER BY sm.id DESC
             LIMIT 15',
            [$storeId]
        );

        $allProducts = Database::fetchAll(
            'SELECT id, name, sku FROM products WHERE is_active = 1 ORDER BY name ASC'
        );
        $stores = Database::fetchAll('SELECT id, name FROM stores WHERE is_active = 1 AND id <> ? ORDER BY name ASC', [$storeId]);

        return view('inventory', [
            'title' => 'Inventory',
            'products' => $products,
            'lowStock' => $lowStock,
            'expiringSoon' => $expiringSoon,
            'deadStock' => $deadStock,
            'movements' => $movements,
            'allProducts' => $allProducts,
            'stores' => $stores,
            'expiryAlertDays' => $expiryAlertDays,
            'filter' => $filter,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'search' => $search,
        ]);
    }

    public function adjust(Request $request)
    {
        $productId = (int) $request->input('product_id', 0);
        $quantity = (int) str_replace([',', ' '], '', (string) $request->input('quantity', 0));
        $note = trim((string) $request->input('note', ''));

        if ($productId <= 0 || $quantity === 0) {
            flash_error('Select a product and enter a non-zero adjustment quantity.');

            return back('/inventory');
        }

        try {
            Database::transaction(function () use ($productId, $quantity, $note): void {
                $storeId = user_store_id();
                $product = Database::fetch('SELECT id, name, alert_quantity FROM products WHERE id = ?', [$productId]);
                if ($product === null) {
                    throw new \RuntimeException('Product not found.');
                }

                if ($quantity < 0) {
                    $updated = Database::query(
                        'UPDATE product_store SET quantity = quantity + ?
                         WHERE product_id = ? AND store_id = ? AND quantity + ? >= 0',
                        [$quantity, $productId, $storeId, $quantity]
                    );
                    if ($updated->rowCount() !== 1) {
                        throw new \RuntimeException('Adjustment would make stock negative.');
                    }
                } else {
                    Database::query(
                        'INSERT INTO product_store (product_id, store_id, quantity, alert_quantity)
                         VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)',
                        [$productId, $storeId, $quantity, (int) $product['alert_quantity']]
                    );
                }

                StockMovement::record(
                    $storeId,
                    $productId,
                    $quantity,
                    'adjustment',
                    'adjustment',
                    null,
                    $note !== '' ? $note : 'Manual stock adjustment'
                );
                Audit::log('inventory.adjusted', 'product', $productId, ['quantity' => $quantity, 'note' => $note]);
            });

            flash_success('Stock adjustment saved.');
        } catch (\RuntimeException $e) {
            flash_error($e->getMessage());
        }

        return back('/inventory');
    }

    public function transfer(Request $request)
    {
        $productId = (int) $request->input('product_id', 0);
        $toStoreId = (int) $request->input('store_to', 0);
        $quantity = (int) str_replace([',', ' '], '', (string) $request->input('quantity', 0));
        $note = trim((string) $request->input('note', ''));
        $fromStoreId = user_store_id();

        if ($productId <= 0 || $toStoreId <= 0 || $quantity <= 0 || $toStoreId === $fromStoreId) {
            flash_error('Choose a product, destination store and a quantity greater than zero.');

            return back('/inventory');
        }

        try {
            Database::transaction(function () use ($productId, $toStoreId, $quantity, $note, $fromStoreId): void {
                $product = Database::fetch('SELECT id, alert_quantity FROM products WHERE id = ?', [$productId]);
                $toStore = Database::fetch('SELECT id FROM stores WHERE id = ? AND is_active = 1', [$toStoreId]);
                if ($product === null || $toStore === null) {
                    throw new \RuntimeException('Product or destination store not found.');
                }

                $updated = Database::query(
                    'UPDATE product_store SET quantity = quantity - ?
                     WHERE product_id = ? AND store_id = ? AND quantity >= ?',
                    [$quantity, $productId, $fromStoreId, $quantity]
                );
                if ($updated->rowCount() !== 1) {
                    throw new \RuntimeException('Not enough stock in this store for the transfer.');
                }

                Database::query(
                    'INSERT INTO product_store (product_id, store_id, quantity, alert_quantity)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)',
                    [$productId, $toStoreId, $quantity, (int) $product['alert_quantity']]
                );

                $transferId = StockTransfer::create([
                    'product_id' => $productId,
                    'store_from' => $fromStoreId,
                    'store_to' => $toStoreId,
                    'user_id' => auth_id(),
                    'quantity' => $quantity,
                    'note' => $note !== '' ? $note : null,
                ]);

                StockMovement::record($fromStoreId, $productId, -$quantity, 'transfer_out', 'stock_transfer', $transferId, $note);
                StockMovement::record($toStoreId, $productId, $quantity, 'transfer_in', 'stock_transfer', $transferId, $note);
                Audit::log('inventory.transferred', 'stock_transfer', $transferId, [
                    'product_id' => $productId,
                    'from' => $fromStoreId,
                    'to' => $toStoreId,
                    'quantity' => $quantity,
                ]);
            });

            flash_success('Stock transferred.');
        } catch (\RuntimeException $e) {
            flash_error($e->getMessage());
        }

        return back('/inventory');
    }

    public function export(Request $request)
    {
        $storeId = user_store_id();
        $rows = Database::fetchAll(
            'SELECT p.name, p.sku, p.barcode, c.name AS category, u.name AS unit,
                    p.cost_price, p.sell_price, ps.quantity, COALESCE(ps.alert_quantity, p.alert_quantity) AS alert_quantity,
                    p.expiry_date
             FROM product_store ps
             INNER JOIN products p ON p.id = ps.product_id
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN units u ON u.id = p.unit_id
             WHERE ps.store_id = ?
             ORDER BY p.name ASC',
            [$storeId]
        );

        return Response::csv('inventory_' . date('Ymd_His') . '.csv', array_map(static fn (array $row): array => [
            csv_cell($row['name']),
            csv_cell($row['sku']),
            csv_cell($row['barcode'] ?? ''),
            csv_cell($row['category'] ?? ''),
            csv_cell($row['unit'] ?? ''),
            number_format((float) $row['cost_price'], 2),
            number_format((float) $row['sell_price'], 2),
            (int) $row['quantity'],
            (int) $row['alert_quantity'],
            csv_cell($row['expiry_date'] ?? ''),
        ], $rows), ['Name', 'SKU', 'Barcode', 'Category', 'Unit', 'Cost', 'Sell Price', 'Stock', 'Alert Level', 'Expiry Date']);
    }
}
