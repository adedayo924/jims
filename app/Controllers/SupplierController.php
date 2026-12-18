<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Supplier;

class SupplierController
{
    public function index(Request $request): string
    {
        $where = '1=1';
        $params = [];
        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $where .= ' AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
        }

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $total = (int) Database::value("SELECT COUNT(*) FROM suppliers WHERE $where", $params);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $suppliers = Database::fetchAll(
            "SELECT s.*,
                    (SELECT COALESCE(SUM(pu.total - pu.paid_amount), 0) FROM purchases pu
                     WHERE pu.supplier_id = s.id AND pu.total > pu.paid_amount) AS payable
             FROM suppliers s
             WHERE $where
             ORDER BY s.name ASC
             LIMIT $perPage OFFSET $offset",
            $params
        );

        return view('suppliers.index', [
            'title' => 'Suppliers',
            'suppliers' => $suppliers,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'search' => $search,
        ]);
    }

    public function store(Request $request)
    {
        $input = $request->all();

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'email' => 'email',
            'phone' => 'max:50',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/suppliers');
        }

        $id = Supplier::create([
            'name' => trim((string) $input['name']),
            'email' => trim((string) ($input['email'] ?? '')) ?: null,
            'phone' => trim((string) ($input['phone'] ?? '')) ?: null,
            'address' => trim((string) ($input['address'] ?? '')) ?: null,
        ]);

        Audit::log('supplier.created', 'supplier', $id);
        flash_success('Supplier created.');

        return back('/suppliers');
    }

    public function edit(Request $request, int $id): string
    {
        return view('suppliers.edit', [
            'title' => 'Edit Supplier',
            'supplier' => Supplier::findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id)
    {
        Supplier::findOrFail($id);
        $input = $request->all();
        $input['id'] = $id;

        $errors = Validator::validate($input, [
            'name' => 'required|max:255',
            'email' => 'email',
            'phone' => 'max:50',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/suppliers/' . $id . '/edit');
        }

        Supplier::update($id, [
            'name' => trim((string) $input['name']),
            'email' => trim((string) ($input['email'] ?? '')) ?: null,
            'phone' => trim((string) ($input['phone'] ?? '')) ?: null,
            'address' => trim((string) ($input['address'] ?? '')) ?: null,
        ]);

        Audit::log('supplier.updated', 'supplier', $id);
        flash_success('Supplier updated.');

        return redirect('/suppliers');
    }

    public function destroy(Request $request, int $id)
    {
        Supplier::findOrFail($id);

        try {
            Supplier::delete($id);
            Audit::log('supplier.deleted', 'supplier', $id);
            flash_success('Supplier deleted.');
        } catch (\Throwable $e) {
            flash_error('This supplier has purchase records and cannot be deleted.');
        }

        return back('/suppliers');
    }
}
