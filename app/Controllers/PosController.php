<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Models\CashShift;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\StockMovement;
use App\Models\Store;

class PosController
{
    public function index(): string
    {
        $store = Store::find(user_store_id());
        if ($store === null) {
            abort(500, 'No store configured. Check your settings.');
        }

        $customers = Database::fetchAll(
            "SELECT c.*,
                    COALESCE((
                        SELECT SUM(s.total - s.paid)
                        FROM sales s
                        WHERE s.customer_id = c.id AND s.status = 'completed' AND s.total > s.paid
                    ), 0) AS outstanding
             FROM customers c
             ORDER BY c.name ASC"
        );

        $categories = Database::fetchAll(
            'SELECT id, name FROM categories ORDER BY name ASC'
        );

        $distributors = Database::fetchAll(
            'SELECT id, name, code FROM distributors WHERE is_active = 1 ORDER BY name ASC'
        );

        return view('pos', [
            'title' => 'POS',
            'posLayout' => true,
            'customers' => $customers,
            'categories' => $categories,
            'distributors' => $distributors,
            'store' => $store,
            'shift' => CashShift::currentForUser(),
        ]);
    }

    public function products(Request $request)
    {
        $store = Store::find(user_store_id());
        if ($store === null) {
            return json(['success' => false, 'message' => 'No store configured.'], 500);
        }

        $search = trim((string) $request->query('search', ''));
        if (strlen($search) > 100) {
            $search = substr($search, 0, 100);
        }

        $where = 'p.is_active = 1';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)';
            $term = '%' . $search . '%';
            $params = [$term, $term, $term];
        }

        $categoryId = (int) $request->query('category_id', 0);
        if ($categoryId > 0) {
            $where .= ' AND p.category_id = ?';
            $params[] = $categoryId;
        }

        $perPage = 60;
        $total = (int) Database::value('SELECT COUNT(*) FROM products p WHERE ' . $where, $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) $request->query('page', 1)), $lastPage);
        $offset = ($page - 1) * $perPage;

        $order = 'p.name ASC';
        $orderParams = [];
        if ($search !== '') {
            $order = 'CASE WHEN p.barcode = ? OR p.sku = ? THEN 0 ELSE 1 END, p.name ASC';
            $orderParams = [$search, $search];
        }

        $products = Database::fetchAll(
            'SELECT p.*, COALESCE(ps.quantity, 0) AS stock
             FROM products p
             LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE ' . $where . '
             ORDER BY ' . $order . '
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            array_merge([$store['id']], $params, $orderParams)
        );

        return json([
            'success' => true,
            'products' => $products,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
        ]);
    }

    public function barcode(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return json(['success' => false, 'message' => 'Barcode is required.'], 422);
        }

        $product = Database::fetch(
            'SELECT p.*, COALESCE(ps.quantity, 0) AS stock
             FROM products p
             LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE p.is_active = 1 AND (p.barcode = ? OR p.sku = ?)
             LIMIT 1',
            [user_store_id(), $code, $code]
        );

        return $product === null
            ? json(['success' => false, 'message' => 'No product matches that barcode.'], 404)
            : json(['success' => true, 'product' => $product]);
    }

    public function store(Request $request)
    {
        $items = $request->input('items', []);
        $paymentMethod = (string) ($request->input('payment_method') ?: 'cash');
        $paidRaw = (float) str_replace([',', ' '], '', (string) ($request->input('paid') ?? 0));
        $customerId = (int) ($request->input('customer_id') ?? 0);
        $distributorId = $request->input('distributor_id');
        $distributorId = (!empty($distributorId) && (int) $distributorId > 0) ? (int) $distributorId : null;
        $discountType = in_array((string) $request->input('discount_type', 'none'), ['none', 'percent', 'fixed'], true)
            ? (string) $request->input('discount_type', 'none')
            : 'none';
        $discountValue = max(0.0, (float) str_replace([',', ' '], '', (string) $request->input('discount_value', 0)));
        $paymentInput = $request->input('payments', []);

        if (!is_array($items) || count($items) === 0) {
            return $request->wantsJson()
                ? json(['success' => false, 'message' => 'Your cart is empty.'], 422)
                : back('/pos');
        }

        $store = Store::find(user_store_id());
        if ($store === null) {
            return $request->wantsJson()
                ? json(['success' => false, 'message' => 'No store configured.'], 500)
                : abort(500, 'No store configured.');
        }

        $customer = $customerId > 0 ? Customer::find($customerId) : null;
        if ($customerId > 0 && $customer === null) {
            return $request->wantsJson()
                ? json(['success' => false, 'message' => 'Selected customer was not found.'], 422)
                : back('/pos');
        }

        try {
            $result = Database::transaction(function () use (
                $items,
                $paymentMethod,
                $paidRaw,
                $customerId,
                $customer,
                $distributorId,
                $store,
                $discountType,
                $discountValue,
                $paymentInput
            ): array {
                $quantities = [];
                foreach ($items as $item) {
                    if (!is_array($item)) {
                        throw new \RuntimeException('Invalid cart item.');
                    }

                    $productId = (int) ($item['id'] ?? 0);
                    $qty = (int) ($item['qty'] ?? 0);

                    if ($productId <= 0 || $qty <= 0 || $qty > 1000000) {
                        throw new \RuntimeException('Invalid cart item.');
                    }

                    $quantities[$productId] = ($quantities[$productId] ?? 0) + $qty;
                    if ($quantities[$productId] > 1000000) {
                        throw new \RuntimeException('Invalid cart quantity.');
                    }
                }

                $uniqueIds = array_keys($quantities);
                $placeholders = implode(',', array_fill(0, count($uniqueIds), '?'));
                $rows = Database::fetchAll(
                    "SELECT p.*, COALESCE(ps.quantity, 0) AS stock
                     FROM products p
                     LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
                     WHERE p.id IN ($placeholders) AND p.is_active = 1",
                    array_merge([$store['id']], $uniqueIds)
                );
                $productsById = [];
                foreach ($rows as $row) {
                    $productsById[(int) $row['id']] = $row;
                }

                $subtotal = 0.0;
                $taxAtFullPrice = 0.0;
                $prepared = [];

                foreach ($quantities as $productId => $qty) {
                    $product = $productsById[$productId] ?? null;
                    if ($product === null) {
                        throw new \RuntimeException('A product in your cart no longer exists.');
                    }

                    if (!empty($product['expiry_date']) && $product['expiry_date'] < date('Y-m-d')) {
                        throw new \RuntimeException("{$product['name']} expired on {$product['expiry_date']} and cannot be sold.");
                    }

                    $stock = (int) $product['stock'];
                    if ($stock < $qty) {
                        throw new \RuntimeException("Insufficient stock for {$product['name']} (only $stock available).");
                    }

                    $lineSubtotal = round((float) $product['sell_price'] * $qty, 2);
                    $lineTax = round($lineSubtotal * (float) $product['tax_rate'] / 100, 2);
                    $subtotal += $lineSubtotal;
                    $taxAtFullPrice += $lineTax;

                    $prepared[] = [
                        'product' => $product,
                        'qty' => $qty,
                        'unit_price' => (float) $product['sell_price'],
                        'subtotal' => $lineSubtotal,
                    ];
                }

                $subtotal = round($subtotal, 2);
                $discountAmount = match ($discountType) {
                    'percent' => round($subtotal * min(100, $discountValue) / 100, 2),
                    'fixed' => min($subtotal, round($discountValue, 2)),
                    default => 0.0,
                };
                $discountFactor = $subtotal > 0 ? max(0.0, ($subtotal - $discountAmount) / $subtotal) : 0.0;
                $taxTotal = round($taxAtFullPrice * $discountFactor, 2);
                $total = round($subtotal - $discountAmount + $taxTotal, 2);

                $payments = $this->normalizePayments($paymentInput, $paymentMethod, $paidRaw, $total);
                $tendered = 0.0;
                foreach ($payments as $payment) {
                    $tendered += (float) $payment['amount'];
                }
                $tendered = round($tendered, 2);

                $creditAmount = round(max(0.0, $total - min($tendered, $total)), 2);
                if ($creditAmount > 0) {
                    if ($customer === null) {
                        throw new \RuntimeException('Select a customer before selling on credit.');
                    }

                    $outstanding = CustomerPayment::outstandingForCustomer((int) $customer['id']);
                    $limit = (float) ($customer['credit_limit'] ?? 0);
                    if ($outstanding + $creditAmount > $limit) {
                        throw new \RuntimeException(
                            'Credit limit exceeded. Available credit: ' . number_format(max(0, $limit - $outstanding), 2) . '.'
                        );
                    }
                } elseif ($tendered + 0.001 < $total) {
                    throw new \RuntimeException('Amount paid is less than the total.');
                }

                $change = round(max(0.0, $tendered - $total), 2);
                $appliedPayments = $payments;
                if ($creditAmount <= 0 && $tendered > $total) {
                    $appliedPayments = $this->capPaymentsToTotal($payments, $total);
                }

                foreach ($prepared as $line) {
                    $updated = Database::query(
                        'UPDATE product_store
                         SET quantity = quantity - ?
                         WHERE product_id = ? AND store_id = ? AND quantity >= ?',
                        [$line['qty'], (int) $line['product']['id'], (int) $store['id'], $line['qty']]
                    );

                    if ($updated->rowCount() !== 1) {
                        $available = (int) Database::value(
                            'SELECT quantity FROM product_store WHERE product_id = ? AND store_id = ?',
                            [(int) $line['product']['id'], (int) $store['id']]
                        );
                        throw new \RuntimeException("Insufficient stock for {$line['product']['name']} (only $available available).");
                    }
                }

                if ($creditAmount > 0) {
                    $storedMethod = 'credit';
                } elseif (count(array_unique(array_column($appliedPayments, 'method'))) > 1) {
                    $storedMethod = 'split';
                } else {
                    $storedMethod = (string) ($appliedPayments[0]['method'] ?? $paymentMethod);
                }

                $invoice = $this->uniqueInvoice();
                $paid = $creditAmount > 0
                    ? round($total - $creditAmount, 2)
                    : $tendered;

                $shift = CashShift::currentForUser();
                $saleId = Database::insert('sales', [
                    'store_id' => $store['id'],
                    'user_id' => Auth::id(),
                    'customer_id' => $customerId > 0 ? $customerId : null,
                    'distributor_id' => $distributorId,
                    'shift_id' => $shift !== null ? (int) $shift['id'] : null,
                    'invoice_number' => $invoice,
                    'subtotal' => $subtotal,
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'discount_amount' => $discountAmount,
                    'tax_amount' => $taxTotal,
                    'total' => $total,
                    'paid' => $paid,
                    'change' => $change,
                    'status' => 'completed',
                    'payment_method' => $storedMethod,
                ]);

                foreach ($appliedPayments as $payment) {
                    if ((float) $payment['amount'] <= 0) {
                        continue;
                    }
                    Database::insert('payments', [
                        'sale_id' => $saleId,
                        'user_id' => Auth::id(),
                        'method' => $payment['method'],
                        'amount' => (float) $payment['amount'],
                        'reference' => $payment['reference'] ?? $invoice,
                    ]);
                    if ($payment['method'] === 'cash') {
                        CashShift::recordSale($saleId, (float) $payment['amount']);
                    }
                }

                foreach ($prepared as $line) {
                    $saleItemId = Database::insert('sale_items', [
                        'sale_id' => $saleId,
                        'product_id' => $line['product']['id'],
                        'product_name' => $line['product']['name'],
                        'product_sku' => $line['product']['sku'],
                        'quantity' => $line['qty'],
                        'unit_price' => $line['unit_price'],
                        'cost_price' => (float) $line['product']['cost_price'],
                        'subtotal' => $line['subtotal'],
                    ]);

                    StockMovement::record(
                        (int) $store['id'],
                        (int) $line['product']['id'],
                        -$line['qty'],
                        'sale',
                        'sale',
                        $saleId,
                        'Sold on ' . $invoice
                    );

                    if ($distributorId !== null) {
                        $costPrice = (float) $line['product']['cost_price'];
                        $sellPrice = (float) $line['product']['sell_price'];
                        $commissionRate = (float) $line['product']['commission_rate'];
                        $profitPerUnit = round($sellPrice - $costPrice, 2);
                        $commissionAmount = round($profitPerUnit * $line['qty'] * $commissionRate / 100, 2);

                        if ($commissionAmount > 0) {
                            Database::insert('commissions', [
                                'sale_id' => $saleId,
                                'sale_item_id' => $saleItemId,
                                'distributor_id' => $distributorId,
                                'product_id' => $line['product']['id'],
                                'product_name' => $line['product']['name'],
                                'product_sku' => $line['product']['sku'],
                                'quantity' => $line['qty'],
                                'cost_price' => $costPrice,
                                'sell_price' => $sellPrice,
                                'profit_per_unit' => $profitPerUnit,
                                'commission_rate' => $commissionRate,
                                'commission_amount' => $commissionAmount,
                                'status' => 'earned',
                            ]);
                        }
                    }
                }

                Audit::log('sale.completed', 'sale', $saleId, [
                    'invoice' => $invoice,
                    'total' => $total,
                    'credit' => $creditAmount,
                ]);

                $receiptItems = array_map(static fn (array $line): array => [
                    'name' => $line['product']['name'],
                    'sku' => $line['product']['sku'],
                    'qty' => $line['qty'],
                    'price' => $line['unit_price'],
                    'subtotal' => $line['subtotal'],
                ], $prepared);

                $customerName = $customer !== null ? (string) $customer['name'] : 'Walk-in Customer';

                return [
                    'id' => $saleId,
                    'invoice' => $invoice,
                    'sale' => [
                        'id' => $saleId,
                        'invoice' => $invoice,
                        'created_at' => date('Y-m-d H:i:s'),
                        'cashier' => (string) (Auth::user()['name'] ?? 'Cashier'),
                        'customer' => $customerName,
                        'payment_method' => $storedMethod,
                        'payments' => $appliedPayments,
                        'subtotal' => $subtotal,
                        'discount' => $discountAmount,
                        'tax' => $taxTotal,
                        'total' => $total,
                        'paid' => $paid,
                        'change' => $change,
                        'due' => $creditAmount,
                        'items' => $receiptItems,
                    ],
                ];
            });

            return $request->wantsJson()
                ? json(['success' => true, 'sale' => $result['sale']])
                : redirect('/sales/' . $result['id']);
        } catch (\RuntimeException $e) {
            if ($request->wantsJson()) {
                return json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            flash_error($e->getMessage());

            return back('/pos');
        }
    }

    private function normalizePayments(mixed $input, string $fallbackMethod, float $paid, float $total): array
    {
        $valid = ['cash', 'card', 'mobile', 'bank_transfer'];
        $payments = [];

        if ((!is_array($input) || $input === []) && $fallbackMethod === 'credit') {
            if ($paid > 0) {
                return [['method' => 'cash', 'amount' => round(min($paid, $total), 2), 'reference' => null]];
            }

            return [];
        }

        if (is_array($input) && count($input) > 0) {
            foreach ($input as $payment) {
                if (!is_array($payment)) {
                    continue;
                }
                $method = (string) ($payment['method'] ?? '');
                $amount = round((float) str_replace([',', ' '], '', (string) ($payment['amount'] ?? 0)), 2);
                if (!in_array($method, $valid, true) || $amount <= 0) {
                    continue;
                }
                $payments[] = [
                    'method' => $method,
                    'amount' => $amount,
                    'reference' => trim((string) ($payment['reference'] ?? '')) ?: null,
                ];
            }
        }

        if ($payments === []) {
            $method = in_array($fallbackMethod, $valid, true) ? $fallbackMethod : 'cash';
            $amount = $method === 'cash' ? max($paid, $total) : $total;
            $payments[] = ['method' => $method, 'amount' => round($amount, 2), 'reference' => null];
        }

        return $payments;
    }

    private function capPaymentsToTotal(array $payments, float $total): array
    {
        $remaining = round($total, 2);
        $capped = [];
        foreach ($payments as $payment) {
            if ($remaining <= 0) {
                break;
            }
            $amount = min($remaining, (float) $payment['amount']);
            if ($amount > 0) {
                $capped[] = array_merge($payment, ['amount' => round($amount, 2)]);
                $remaining = round($remaining - $amount, 2);
            }
        }

        return $capped;
    }

    private function uniqueInvoice(): string
    {
        do {
            $invoice = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while (Database::fetch('SELECT id FROM sales WHERE invoice_number = ?', [$invoice]) !== null);

        return $invoice;
    }
}
