<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Warehouse;

class WarehouseController
{
    public function index(Request $request): string
    {
        if (!Auth::isManagerOrAdmin()) {
            abort(403, 'Manager or admin access required.');
        }

        $warehouses = Database::fetchAll(
            'SELECT w.* FROM warehouses w ORDER BY w.name ASC'
        );

        return view('warehouses/index', [
            'title' => 'Warehouses',
            'warehouses' => $warehouses,
        ]);
    }

    public function store(Request $request)
    {
        if (!Auth::isManagerOrAdmin()) {
            abort(403, 'Manager or admin access required.');
        }

        $input = $request->all();
        $input['name'] = trim((string) ($input['name'] ?? ''));
        $input['code'] = strtoupper(trim((string) ($input['code'] ?? '')));

        $errors = Validator::validate($input, [
            'name' => 'required|max:191',
            'code' => 'max:191|unique:warehouses,code',
            'phone' => 'max:50',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/warehouses');
        }

        $id = Warehouse::create([
            'name' => $input['name'],
            'code' => $input['code'] !== '' ? $input['code'] : null,
            'phone' => trim((string) ($input['phone'] ?? '')) ?: null,
            'address' => trim((string) ($input['address'] ?? '')) ?: null,
            'is_active' => 1,
        ]);

        Audit::log('warehouse.created', 'warehouse', $id, ['name' => $input['name']]);
        flash_success('Warehouse created.');

        return redirect('/warehouses');
    }

    public function update(Request $request, int $id)
    {
        if (!Auth::isManagerOrAdmin()) {
            abort(403, 'Manager or admin access required.');
        }

        Warehouse::findOrFail($id);

        $input = $request->all();
        $input['id'] = $id;
        $input['name'] = trim((string) ($input['name'] ?? ''));
        $input['code'] = strtoupper(trim((string) ($input['code'] ?? '')));

        $errors = Validator::validate($input, [
            'name' => 'required|max:191',
            'code' => 'max:191|unique:warehouses,code',
            'phone' => 'max:50',
        ]);

        if ($errors) {
            Session::flashOld($input);
            flash_errors($errors);

            return back('/warehouses');
        }

        Warehouse::update($id, [
            'name' => $input['name'],
            'code' => $input['code'] !== '' ? $input['code'] : null,
            'phone' => trim((string) ($input['phone'] ?? '')) ?: null,
            'address' => trim((string) ($input['address'] ?? '')) ?: null,
            'is_active' => !empty($input['is_active']) ? 1 : 0,
        ]);

        Audit::log('warehouse.updated', 'warehouse', $id);
        flash_success('Warehouse updated.');

        return redirect('/warehouses');
    }

    public function destroy(Request $request, int $id)
    {
        if (!Auth::isManagerOrAdmin()) {
            abort(403, 'Manager or admin access required.');
        }

        Warehouse::findOrFail($id);
        Warehouse::delete($id);

        Audit::log('warehouse.deleted', 'warehouse', $id);
        flash_success('Warehouse deleted.');

        return redirect('/warehouses');
    }
}
