<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Unit;

class ProductController
{
    public function index(Request $request): string
    {
        $store = current_store();
        $storeId = (int) ($store['id'] ?? 0);

        $where = '1=1';
        $params = [];
        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $where .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }

        $categoryId = (int) $request->query('category_id', 0);
        if ($categoryId > 0) {
            $where .= ' AND p.category_id = ?';
            $params[] = $categoryId;
        }

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $total = (int) Database::value("SELECT COUNT(*) FROM products p WHERE $where", $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $products = Database::fetchAll(
            "SELECT p.*, c.name AS category_name, b.name AS brand_name, u.name AS unit_name,
                    COALESCE(ps.quantity, 0) AS stock
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN brands b ON b.id = p.brand_id
             LEFT JOIN units u ON u.id = p.unit_id
             LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE $where
             ORDER BY p.id DESC
             LIMIT $perPage OFFSET $offset",
            array_merge([$storeId], $params)
        );

        $categories = Category::all('name ASC');

        return view('products.index', [
            'title' => 'Products',
            'products' => $products,
            'categories' => $categories,
            'expiryAlertDays' => (int) Setting::get('expiry_alert_days', 30),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'search' => $search,
            'categoryId' => $categoryId,
        ]);
    }

    public function create(): string
    {
        return view('products.create', [
            'title' => 'Add Product',
            'categories' => Category::all('name ASC'),
            'brands' => Brand::all('name ASC'),
            'units' => Unit::all('name ASC'),
        ]);
    }

    public function store(Request $request)
    {
        $input = $request->all();
        foreach (['cost_price', 'sell_price', 'tax_rate', 'commission_rate', 'alert_quantity', 'stock_quantity'] as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $input[$field] = str_replace([',', ' '], '', trim($input[$field]));
            }
        }

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'sku' => 'required|unique:products,sku',
            'cost_price' => 'required|numeric|gte:0',
            'sell_price' => 'required|numeric|gte:0',
            'tax_rate' => 'numeric|gte:0|lte:100',
            'commission_rate' => 'numeric|gte:0|lte:100',
            'alert_quantity' => 'integer|gte:0',
            'stock_quantity' => 'integer|gte:0',
            'category_id' => 'exists:categories,id',
            'brand_id' => 'exists:brands,id',
            'unit_id' => 'exists:units,id',
            'expiry_date' => 'date',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/products/create');
        }

        $alertQty = (int) ($input['alert_quantity'] ?? 10);
        $stockQty = (int) ($input['stock_quantity'] ?? 0);

        $productId = Database::transaction(function () use ($input, $alertQty, $stockQty): int {
            $id = (int) Product::create([
                'name' => trim((string) $input['name']),
                'slug' => $this->uniqueSlug('products', slugify((string) $input['name'])),
                'sku' => trim((string) $input['sku']),
                'barcode' => ($input['barcode'] ?? '') ?: null,
                'category_id' => ($input['category_id'] ?? '') ?: null,
                'brand_id' => ($input['brand_id'] ?? '') ?: null,
                'unit_id' => ($input['unit_id'] ?? '') ?: null,
                'cost_price' => $input['cost_price'],
                'sell_price' => $input['sell_price'],
                'tax_rate' => $input['tax_rate'] ?? 0,
                'commission_rate' => $input['commission_rate'] ?? 0,
                'alert_quantity' => $alertQty,
                'expiry_date' => $this->normalizeExpiryDate($input['expiry_date'] ?? null),
                'description' => ($input['description'] ?? '') ?: null,
                'is_active' => isset($input['is_active']) ? 1 : 0,
            ]);

            $this->setStock($id, $stockQty, $alertQty);

            if ($stockQty > 0 && ($store = current_store()) !== null) {
                StockMovement::record(
                    (int) $store['id'],
                    $id,
                    $stockQty,
                    'adjustment',
                    'product',
                    $id,
                    'Initial stock on product creation'
                );
            }

            Audit::log('product.created', 'product', $id, ['sku' => trim((string) $input['sku'])]);

            return $id;
        });

        flash_success('Product created successfully.');

        return redirect('/products');
    }

    public function edit(Request $request, int $id): string
    {
        $product = Product::findOrFail($id);
        $store = current_store();
        $storeId = (int) ($store['id'] ?? 0);
        $stock = (int) (Database::fetch('SELECT quantity FROM product_store WHERE product_id = ? AND store_id = ?', [$id, $storeId])['quantity'] ?? 0);

        return view('products.edit', [
            'title' => 'Edit Product',
            'product' => $product,
            'stock' => $stock,
            'categories' => Category::all('name ASC'),
            'brands' => Brand::all('name ASC'),
            'units' => Unit::all('name ASC'),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $product = Product::findOrFail($id);

        $input = $request->all();
        $input['id'] = $id;
        foreach (['cost_price', 'sell_price', 'tax_rate', 'commission_rate', 'alert_quantity', 'stock_adjustment'] as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $input[$field] = str_replace([',', ' '], '', trim($input[$field]));
            }
        }

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'sku' => 'required|unique:products,sku',
            'cost_price' => 'required|numeric|gte:0',
            'sell_price' => 'required|numeric|gte:0',
            'tax_rate' => 'numeric|gte:0|lte:100',
            'commission_rate' => 'numeric|gte:0|lte:100',
            'alert_quantity' => 'integer|gte:0',
            'stock_adjustment' => 'integer',
            'category_id' => 'exists:categories,id',
            'brand_id' => 'exists:brands,id',
            'unit_id' => 'exists:units,id',
            'expiry_date' => 'date',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/products/' . $id . '/edit');
        }

        $adjustment = (int) ($input['stock_adjustment'] ?? 0);
        $alertQty = (int) ($input['alert_quantity'] ?? 10);

        try {
            Database::transaction(function () use ($id, $input, $adjustment, $alertQty): void {
                Product::update($id, [
                    'name' => trim((string) $input['name']),
                    'slug' => $this->uniqueSlug('products', slugify((string) $input['name']), $id),
                    'sku' => trim((string) $input['sku']),
                    'barcode' => ($input['barcode'] ?? '') ?: null,
                    'category_id' => ($input['category_id'] ?? '') ?: null,
                    'brand_id' => ($input['brand_id'] ?? '') ?: null,
                    'unit_id' => ($input['unit_id'] ?? '') ?: null,
                    'cost_price' => $input['cost_price'],
                    'sell_price' => $input['sell_price'],
                    'tax_rate' => $input['tax_rate'] ?? 0,
                    'commission_rate' => $input['commission_rate'] ?? 0,
                    'alert_quantity' => $alertQty,
                    'expiry_date' => $this->normalizeExpiryDate($input['expiry_date'] ?? null),
                    'description' => ($input['description'] ?? '') ?: null,
                    'is_active' => isset($input['is_active']) ? 1 : 0,
                ]);

                if ($adjustment !== 0) {
                    $this->adjustStock($id, $adjustment);
                }

                $store = current_store();
                if ($store !== null) {
                    Database::query('UPDATE product_store SET alert_quantity = ? WHERE product_id = ? AND store_id = ?', [$alertQty, $id, $store['id']]);
                }
            });
        } catch (\RuntimeException $e) {
            Session::flashOld($input);
            flash_error($e->getMessage());

            return back('/products/' . $id . '/edit');
        }

        flash_success('Product updated successfully.');

        return redirect('/products');
    }

    public function destroy(Request $request, int $id)
    {
        Product::findOrFail($id);
        Product::delete($id);

        flash_success('Product deleted successfully.');

        return back('/products');
    }

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    */
    public function categories(): string
    {
        return view('products.categories', [
            'title' => 'Categories',
            'categories' => Category::all('name ASC'),
        ]);
    }

    public function storeCategory(Request $request)
    {
        $input = $request->all();

        $errors = Validator::validate($input, ['name' => 'required|max:255|unique:categories,name']);
        if ($errors) {
            flash_errors($errors);

            return back('/products/categories');
        }

        Category::create([
            'name' => trim((string) $input['name']),
            'slug' => $this->uniqueSlug('categories', slugify((string) $input['name'])),
        ]);

        flash_success('Category created.');

        return back('/products/categories');
    }

    public function updateCategory(Request $request, int $id)
    {
        Category::findOrFail($id);

        $input = $request->all();
        $input['id'] = $id;

        $errors = Validator::validate($input, ['name' => 'required|max:255|unique:categories,name']);
        if ($errors) {
            flash_errors($errors);

            return back('/products/categories');
        }

        Category::update($id, [
            'name' => trim((string) $input['name']),
            'slug' => $this->uniqueSlug('categories', slugify((string) $input['name']), $id),
        ]);

        flash_success('Category updated.');

        return back('/products/categories');
    }

    public function destroyCategory(Request $request, int $id)
    {
        Category::findOrFail($id);
        Category::delete($id);

        flash_success('Category deleted.');

        return back('/products/categories');
    }

    /*
    |--------------------------------------------------------------------------
    | Brands
    |--------------------------------------------------------------------------
    */
    public function brands(): string
    {
        return view('products.brands', [
            'title' => 'Brands',
            'brands' => Brand::all('name ASC'),
        ]);
    }

    public function storeBrand(Request $request)
    {
        $input = $request->all();

        $errors = Validator::validate($input, ['name' => 'required|max:255|unique:brands,name']);
        if ($errors) {
            flash_errors($errors);

            return back('/products/brands');
        }

        Brand::create([
            'name' => trim((string) $input['name']),
            'slug' => $this->uniqueSlug('brands', slugify((string) $input['name'])),
        ]);

        flash_success('Brand created.');

        return back('/products/brands');
    }

    public function updateBrand(Request $request, int $id)
    {
        Brand::findOrFail($id);

        $input = $request->all();
        $input['id'] = $id;

        $errors = Validator::validate($input, ['name' => 'required|max:255|unique:brands,name']);
        if ($errors) {
            flash_errors($errors);

            return back('/products/brands');
        }

        Brand::update($id, [
            'name' => trim((string) $input['name']),
            'slug' => $this->uniqueSlug('brands', slugify((string) $input['name']), $id),
        ]);

        flash_success('Brand updated.');

        return back('/products/brands');
    }

    public function destroyBrand(Request $request, int $id)
    {
        Brand::findOrFail($id);
        Brand::delete($id);

        flash_success('Brand deleted.');

        return back('/products/brands');
    }

    /*
    |--------------------------------------------------------------------------
    | Units
    |--------------------------------------------------------------------------
    */
    public function units(): string
    {
        return view('products.units', [
            'title' => 'Units',
            'units' => Unit::all('name ASC'),
        ]);
    }

    public function storeUnit(Request $request)
    {
        $input = $request->all();

        $errors = Validator::validate($input, [
            'name' => 'required|max:255|unique:units,name',
            'code' => 'required|max:255|unique:units,code',
            'short_name' => 'required|max:255',
        ]);
        if ($errors) {
            flash_errors($errors);

            return back('/products/units');
        }

        Unit::create([
            'name' => trim((string) $input['name']),
            'code' => trim((string) $input['code']),
            'short_name' => trim((string) $input['short_name']),
        ]);

        flash_success('Unit created.');

        return back('/products/units');
    }

    public function updateUnit(Request $request, int $id)
    {
        Unit::findOrFail($id);

        $input = $request->all();
        $input['id'] = $id;

        $errors = Validator::validate($input, [
            'name' => 'required|max:255|unique:units,name',
            'code' => 'required|max:255|unique:units,code',
            'short_name' => 'required|max:255',
        ]);
        if ($errors) {
            flash_errors($errors);

            return back('/products/units');
        }

        Unit::update($id, [
            'name' => trim((string) $input['name']),
            'code' => trim((string) $input['code']),
            'short_name' => trim((string) $input['short_name']),
        ]);

        flash_success('Unit updated.');

        return back('/products/units');
    }

    public function destroyUnit(Request $request, int $id)
    {
        Unit::findOrFail($id);
        Unit::delete($id);

        flash_success('Unit deleted.');

        return back('/products/units');
    }

    /*
    |--------------------------------------------------------------------------
    | CSV template / export / import
    |--------------------------------------------------------------------------
    */
    private function csvHeader(): array
    {
        return ['SKU', 'Barcode', 'Name', 'Category', 'Brand', 'Unit', 'Cost Price', 'Sell Price', 'Tax Rate', 'Commission Rate', 'Stock', 'Alert Quantity', 'Expiry Date', 'Description', 'Active'];
    }

    public function template()
    {
        $rows = [
            ['PROD-001', '123456789', 'Sample Product', 'Electronics', 'Samsung', 'Piece', '1000', '1500', '0', '5', '50', '10', '2026-12-31', 'Product description here', 'Yes'],
            ['PROD-002', '', 'Another Product', 'Food', 'Nestle', 'Pack', '500', '750', '5', '0', '100', '20', '', '', 'Yes'],
        ];

        return Response::csv('products_template.csv', $rows, $this->csvHeader());
    }

    public function export(Request $request)
    {
        $storeId = user_store_id();

        return Response::download('products_' . date('Y-m-d') . '.csv', function () use ($storeId): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($handle, $this->csvHeader(), ',', '"', "\\");

            // Streamed in batches; scoped to the current store so each product appears once.
            $batch = 500;
            $offset = 0;
            while (true) {
                $products = Database::fetchAll(
                    'SELECT p.*, c.name AS category_name, b.name AS brand_name, u.name AS unit_name,
                            COALESCE(ps.quantity, 0) AS stock
                     FROM products p
                     LEFT JOIN categories c ON c.id = p.category_id
                     LEFT JOIN brands b ON b.id = p.brand_id
                     LEFT JOIN units u ON u.id = p.unit_id
                     LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
                     ORDER BY p.name ASC, p.id ASC
                     LIMIT ' . $batch . ' OFFSET ' . $offset,
                    [$storeId]
                );
                if ($products === []) {
                    break;
                }
                foreach ($products as $p) {
                    fputcsv($handle, [
                        csv_cell($p['sku']),
                        csv_cell($p['barcode'] ?? ''),
                        csv_cell($p['name']),
                        csv_cell($p['category_name'] ?? ''),
                        csv_cell($p['brand_name'] ?? ''),
                        csv_cell($p['unit_name'] ?? ''),
                        csv_cell($p['cost_price']),
                        csv_cell($p['sell_price']),
                        csv_cell($p['tax_rate']),
                        csv_cell($p['commission_rate']),
                        csv_cell($p['stock']),
                        csv_cell($p['alert_quantity']),
                        csv_cell($p['expiry_date'] ?? ''),
                        csv_cell($p['description'] ?? ''),
                        $p['is_active'] ? 'Yes' : 'No',
                    ], ',', '"', "\\");
                }
                if (count($products) < $batch) {
                    break;
                }
                $offset += $batch;
            }

            fclose($handle);
        }, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function import(Request $request)
    {
        $rawFile = $_FILES['file'] ?? null;
        if (!is_array($rawFile) || ($rawFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $err = $rawFile['error'] ?? UPLOAD_ERR_NO_FILE;
            $msg = match ($err) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the server maximum upload file size.',
                UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please try again.',
                UPLOAD_ERR_NO_FILE => 'Please choose a CSV file to import.',
                default => 'An error occurred during file upload (code ' . $err . ').',
            };
            flash_error($msg);

            return back('/products');
        }

        $file = $request->file('file');
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));

        if (!in_array($ext, ['csv', 'txt'], true)) {
            flash_error('Only CSV files (.csv, .txt) are supported for import.');

            return back('/products');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_readable($tmpPath)) {
            flash_error('Could not read the uploaded file.');

            return back('/products');
        }

        $handle = fopen($tmpPath, 'r');
        if ($handle === false) {
            flash_error('Could not open the uploaded file.');

            return back('/products');
        }

        $header = fgetcsv($handle, 0, ',', '"', "\\");
        if ($header === false || count(array_filter($header, static fn ($c): bool => trim((string) $c) !== '')) === 0) {
            fclose($handle);
            flash_error('The uploaded CSV file is empty.');

            return back('/products');
        }

        $header = array_map(static function (mixed $cell): string {
            $cell = (string) $cell;
            if (str_starts_with($cell, "\xEF\xBB\xBF")) {
                $cell = substr($cell, 3);
            }

            return trim($cell);
        }, $header);

        $headerNormalized = array_map('strtolower', $header);
        $skuColIndex = array_search('sku', $headerNormalized, true);
        $nameColIndex = array_search('name', $headerNormalized, true);

        if ($skuColIndex === false || $nameColIndex === false) {
            fclose($handle);
            flash_error('Invalid CSV format. Missing required columns "SKU" and "Name". Please download the sample template.');

            return back('/products');
        }

        $store = current_store();
        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle, 0, ',', '"', "\\")) !== false) {
            if (count(array_filter($row, static fn ($c): bool => trim((string) $c) !== '')) === 0) {
                continue;
            }

            if (count($row) !== count($header)) {
                if (count($row) < count($header)) {
                    $row = array_pad($row, count($header), '');
                } else {
                    $row = array_slice($row, 0, count($header));
                }
            }

            $data = array_combine($header, $row);
            if ($data === false) {
                $skipped++;
                continue;
            }

            $mapped = [];
            foreach ($data as $k => $v) {
                $mapped[strtolower(trim($k))] = $v;
            }

            $sku = trim((string) ($mapped['sku'] ?? ''));
            $name = trim((string) ($mapped['name'] ?? ''));

            if ($sku === '' || $name === '') {
                $skipped++;
                continue;
            }

            if (Database::fetch('SELECT id FROM products WHERE sku = ?', [$sku]) !== null) {
                $skipped++;
                continue;
            }

            $categoryId = $this->resolveByName('categories', $mapped['category'] ?? null);
            $brandId = $this->resolveByName('brands', $mapped['brand'] ?? null);
            $unitId = $this->resolveUnit($mapped['unit'] ?? null);

            $costPrice = $this->cleanFloat($mapped['cost price'] ?? $mapped['cost'] ?? 0);
            $sellPrice = $this->cleanFloat($mapped['sell price'] ?? $mapped['price'] ?? 0);
            $taxRate = $this->cleanFloat($mapped['tax rate'] ?? $mapped['tax'] ?? 0);
            $commRate = $this->cleanFloat($mapped['commission rate'] ?? $mapped['commission'] ?? 0);
            $alertQty = $this->cleanInt($mapped['alert quantity'] ?? $mapped['alert'] ?? 10, 10);
            $stock = max(0, $this->cleanInt($mapped['stock'] ?? $mapped['quantity'] ?? 0, 0));
            $barcode = trim((string) ($mapped['barcode'] ?? '')) ?: null;
            $desc = trim((string) ($mapped['description'] ?? '')) ?: null;
            $activeVal = strtolower(trim((string) ($mapped['active'] ?? $mapped['status'] ?? 'yes')));
            $isActive = in_array($activeVal, ['yes', 'true', '1', 'active'], true) ? 1 : 0;
            $expiry = $this->normalizeExpiryDate($mapped['expiry date'] ?? $mapped['expiry'] ?? null);

            $productId = Product::create([
                'sku' => $sku,
                'barcode' => $barcode,
                'name' => $name,
                'slug' => $this->uniqueSlug('products', slugify($name)),
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'unit_id' => $unitId,
                'cost_price' => $costPrice,
                'sell_price' => $sellPrice,
                'tax_rate' => $taxRate,
                'commission_rate' => $commRate,
                'alert_quantity' => $alertQty,
                'expiry_date' => $expiry,
                'description' => $desc,
                'is_active' => $isActive,
            ]);

            if ($store !== null) {
                Database::insert('product_store', [
                    'product_id' => $productId,
                    'store_id' => $store['id'],
                    'quantity' => $stock,
                    'alert_quantity' => $alertQty,
                ]);
            }

            $imported++;
        }

        fclose($handle);

        if ($imported > 0 && $skipped > 0) {
            flash_warning("Successfully imported $imported product(s). Skipped $skipped row(s) (duplicate SKU or missing required fields).");
        } elseif ($imported > 0) {
            flash_success("Successfully imported $imported product(s).");
        } elseif ($skipped > 0) {
            flash_warning("No products were imported. $skipped row(s) were skipped (duplicate SKU or missing required fields).");
        } else {
            flash_info('No data rows found in the CSV file.');
        }

        return back('/products');
    }

    /*
    |--------------------------------------------------------------------------
    | Internal helpers
    |--------------------------------------------------------------------------
    */
    private function cleanFloat(mixed $val, float $default = 0.0): float
    {
        if ($val === null || $val === '') {
            return $default;
        }
        $cleaned = preg_replace('/[^\d\.\-]/', '', (string) $val);

        return is_numeric($cleaned) ? (float) $cleaned : $default;
    }

    private function cleanInt(mixed $val, int $default = 0): int
    {
        if ($val === null || $val === '') {
            return $default;
        }
        $cleaned = preg_replace('/[^\d\-]/', '', (string) $val);

        return is_numeric($cleaned) ? (int) $cleaned : $default;
    }
    private function setStock(int $productId, int $quantity, int $alertQty): void
    {
        $store = current_store();
        if ($store === null) {
            return;
        }

        $row = Database::fetch('SELECT id FROM product_store WHERE product_id = ? AND store_id = ?', [$productId, $store['id']]);
        if ($row !== null) {
            Database::query('UPDATE product_store SET quantity = ?, alert_quantity = ? WHERE id = ?', [$quantity, $alertQty, $row['id']]);
        } else {
            Database::insert('product_store', ['product_id' => $productId, 'store_id' => $store['id'], 'quantity' => $quantity, 'alert_quantity' => $alertQty]);
        }
    }

    private function adjustStock(int $productId, int $delta): void
    {
        $store = current_store();
        if ($store === null || $delta === 0) {
            return;
        }

        $storeId = (int) $store['id'];

        if ($delta < 0) {
            $updated = Database::query(
                'UPDATE product_store SET quantity = quantity + ? WHERE product_id = ? AND store_id = ? AND quantity + ? >= 0',
                [$delta, $productId, $storeId, $delta]
            );
            if ($updated->rowCount() !== 1) {
                throw new \RuntimeException('Stock adjustment would make stock negative.');
            }
        } else {
            $alertQty = (int) (Product::find($productId)['alert_quantity'] ?? 10);
            Database::query(
                'INSERT INTO product_store (product_id, store_id, quantity, alert_quantity)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)',
                [$productId, $storeId, $delta, $alertQty]
            );
        }

        StockMovement::record(
            $storeId,
            $productId,
            $delta,
            'adjustment',
            'product',
            $productId,
            'Product edit stock adjustment'
        );
        Audit::log('inventory.adjusted', 'product', $productId, [
            'quantity' => $delta,
            'source' => 'product_edit',
        ]);
    }

    private function uniqueSlug(string $table, string $base, ?int $excludeId = null): string
    {
        $slug = $base;
        $i = 2;

        while (true) {
            $row = $excludeId !== null
                ? Database::fetch("SELECT id FROM `$table` WHERE slug = ? AND id != ?", [$slug, $excludeId])
                : Database::fetch("SELECT id FROM `$table` WHERE slug = ?", [$slug]);

            if ($row === null) {
                return $slug;
            }

            $slug = $base . '-' . $i++;
        }
    }

    private function normalizeExpiryDate(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') {
            return null;
        }

        $ts = strtotime($value);

        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    private function resolveByName(string $table, mixed $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        $row = Database::fetch("SELECT id FROM `$table` WHERE name = ?", [$name]);
        if ($row !== null) {
            return (int) $row['id'];
        }

        return (int) Database::insert($table, ['name' => $name, 'slug' => $this->uniqueSlug($table, slugify($name))]);
    }

    private function resolveUnit(mixed $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        $row = Database::fetch('SELECT id FROM units WHERE name = ?', [$name]);
        if ($row !== null) {
            return (int) $row['id'];
        }

        $short = mb_substr($name, 0, 3);

        return (int) Database::insert('units', ['name' => $name, 'code' => strtoupper($short), 'short_name' => $short]);
    }
}
