<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Models\CashShift;
use App\Models\SaleReturn;
use App\Models\StockMovement;

class SaleReturnController
{
    public function index(Request $request): string
    {
        $storeId = user_store_id();
        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $total = (int) Database::value('SELECT COUNT(*) FROM sale_returns WHERE store_id = ?', [$storeId]);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $returns = Database::fetchAll(
            'SELECT r.*, s.invoice_number AS sale_invoice, u.name AS user_name,
                    (SELECT COUNT(*) FROM sale_return_items ri WHERE ri.sale_return_id = r.id) AS item_count
             FROM sale_returns r
             LEFT JOIN sales s ON s.id = r.sale_id
             LEFT JOIN users u ON u.id = r.user_id
             WHERE r.store_id = ?
             ORDER BY r.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            [$storeId]
        );

        return view('returns.index', [
            'title' => 'Returns',
            'returns' => $returns,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
        ]);
    }

    public function show(Request $request, int $id): string
    {
        $return = Database::fetch(
            'SELECT r.*, s.invoice_number AS sale_invoice, u.name AS user_name
             FROM sale_returns r
             LEFT JOIN sales s ON s.id = r.sale_id
             LEFT JOIN users u ON u.id = r.user_id
             WHERE r.id = ? AND r.store_id = ?',
            [$id, user_store_id()]
        );

        if ($return === null) {
            abort(404, 'Return not found.');
        }

        return view('returns.show', [
            'title' => 'Return ' . $return['invoice_number'],
            'return' => $return,
            'items' => Database::fetchAll(
                'SELECT * FROM sale_return_items WHERE sale_return_id = ? ORDER BY id ASC',
                [$id]
            ),
        ]);
    }

    public function store(Request $request, int $saleId)
    {
        $quantities = $request->input('items', []);
        if (!is_array($quantities)) {
            $quantities = [];
        }

        try {
            $result = Database::transaction(function () use ($saleId, $quantities, $request): array {
                $storeId = user_store_id();
                $sale = Database::fetch(
                    'SELECT * FROM sales WHERE id = ? AND store_id = ? FOR UPDATE',
                    [$saleId, $storeId]
                );

                if ($sale === null) {
                    throw new \RuntimeException('Sale not found.');
                }
                if ($sale['status'] !== 'completed') {
                    throw new \RuntimeException('Only completed sales can be returned.');
                }

                $items = Database::fetchAll(
                    'SELECT * FROM sale_items WHERE sale_id = ? ORDER BY id ASC FOR UPDATE',
                    [$saleId]
                );

                $prepared = [];
                $subtotal = 0.0;
                foreach ($items as $item) {
                    $requested = (int) ($quantities[(string) $item['id']] ?? $quantities[(int) $item['id']] ?? 0);
                    $returnable = (int) $item['quantity'] - (int) ($item['returned_quantity'] ?? 0);
                    if ($requested <= 0) {
                        continue;
                    }
                    if ($requested > $returnable) {
                        throw new \RuntimeException("Cannot return more than $returnable of {$item['product_name']}.");
                    }

                    $line = round((float) $item['unit_price'] * $requested, 2);
                    $subtotal += $line;
                    $prepared[] = ['item' => $item, 'qty' => $requested, 'subtotal' => $line];
                }

                if ($prepared === []) {
                    throw new \RuntimeException('Select at least one item quantity to return.');
                }

                $rawSubtotal = round($subtotal, 2);
                $saleSubtotal = round((float) $sale['subtotal'], 2);
                $saleDiscount = round((float) ($sale['discount_amount'] ?? 0), 2);
                $discountShare = $saleSubtotal > 0
                    ? round($rawSubtotal * $saleDiscount / $saleSubtotal, 2)
                    : 0.0;
                $subtotal = round(max(0.0, $rawSubtotal - $discountShare), 2);

                $netSaleSubtotal = round(max(0.0, $saleSubtotal - $saleDiscount), 2);
                $tax = $netSaleSubtotal > 0
                    ? round($subtotal * (float) $sale['tax_amount'] / $netSaleSubtotal, 2)
                    : 0.0;
                $total = round($subtotal + $tax, 2);

                $alreadyReturnedTotal = (float) Database::value(
                    'SELECT COALESCE(SUM(total), 0) FROM sale_returns WHERE sale_id = ?',
                    [$saleId]
                );
                $maxRefundable = round(max(0.0, (float) $sale['total'] - $alreadyReturnedTotal), 2);
                if ($total > $maxRefundable) {
                    $total = $maxRefundable;
                    $subtotal = round(max(0.0, $total - $tax), 2);
                }

                $returnId = SaleReturn::create([
                    'store_id' => $storeId,
                    'sale_id' => $saleId,
                    'user_id' => Auth::id(),
                    'invoice_number' => $this->uniqueReturnNumber(),
                    'subtotal' => $subtotal,
                    'tax_amount' => $tax,
                    'total' => $total,
                    'reason' => trim((string) $request->input('reason', '')) ?: null,
                ]);

                foreach ($prepared as $line) {
                    $item = $line['item'];
                    $qty = $line['qty'];

                    Database::insert('sale_return_items', [
                        'sale_return_id' => $returnId,
                        'sale_item_id' => (int) $item['id'],
                        'product_id' => $item['product_id'],
                        'product_name' => $item['product_name'],
                        'product_sku' => $item['product_sku'],
                        'quantity' => $qty,
                        'unit_price' => $item['unit_price'],
                        'cost_price' => $item['cost_price'],
                        'subtotal' => $line['subtotal'],
                    ]);

                    Database::query(
                        'UPDATE sale_items SET returned_quantity = returned_quantity + ? WHERE id = ?',
                        [$qty, (int) $item['id']]
                    );

                    if (!empty($item['product_id'])) {
                        Database::query(
                            'UPDATE product_store SET quantity = quantity + ? WHERE product_id = ? AND store_id = ?',
                            [$qty, $item['product_id'], $storeId]
                        );
                        StockMovement::record(
                            $storeId,
                            (int) $item['product_id'],
                            $qty,
                            'return',
                            'sale_return',
                            $returnId,
                            'Returned on ' . $sale['invoice_number']
                        );

                        $remaining = (int) $item['quantity'] - ((int) ($item['returned_quantity'] ?? 0) + $qty);
                        Database::query(
                            "UPDATE commissions
                             SET commission_amount = ROUND(commission_amount * ? / ?, 2),
                                 paid_amount = LEAST(paid_amount, ROUND(commission_amount * ? / ?, 2)),
                                 status = CASE WHEN ? = 0 THEN 'reversed' ELSE status END
                             WHERE sale_item_id = ? AND status IN ('earned', 'paid')",
                            [$remaining, (int) $item['quantity'], $remaining, (int) $item['quantity'], $remaining, (int) $item['id']]
                        );
                    }
                }

                if ($sale['payment_method'] === 'cash' && $total > 0) {
                    CashShift::recordRefund($saleId, $total);
                }

                Audit::log('sale.returned', 'sale', $saleId, [
                    'return_id' => $returnId,
                    'total' => $total,
                ]);

                return ['id' => $returnId];
            });

            flash_success('Return recorded and stock restored.');

            return redirect('/returns/' . $result['id']);
        } catch (\RuntimeException $e) {
            flash_error($e->getMessage());

            return back('/sales/' . $saleId);
        }
    }

    private function uniqueReturnNumber(): string
    {
        do {
            $number = 'RET-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while (Database::fetch('SELECT id FROM sale_returns WHERE invoice_number = ?', [$number]) !== null);

        return $number;
    }
}
