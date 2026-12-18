<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;

class WarehouseController
{
    public function index(Request $request): string
    {
        if (!Auth::isManagerOrAdmin()) {
            abort(403, 'Manager or admin access required.');
        }

        $warehouses = Database::fetchAll(
            'SELECT w.*, 
                    (SELECT COUNT(*) FROM product_store ps 
                     INNER JOIN stores s ON ps.store_id = s.id 
                     WHERE s.id = w.id AND ps.quantity > 0) AS product_count
             FROM warehouses w
             ORDER BY w.name ASC'
        );

        return view('warehouses/index', [
            'title' => 'Warehouses',
            'warehouses' => $warehouses,
        ]);
    }
}