<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\Product;
use App\Models\Setting;

class DashboardController
{
    public function index(): string
    {
        $storeId = user_store_id();

        $salesCount = (int) Database::value("SELECT COUNT(*) FROM sales WHERE store_id = ? AND status = 'completed'", [$storeId]);
        $productsCount = Product::count();
        $todaySales = (float) Database::value("SELECT COALESCE(SUM(total), 0) FROM sales WHERE store_id = ? AND status = 'completed' AND created_at >= CURDATE()", [$storeId]);
        $todayOrders = (int) Database::value("SELECT COUNT(*) FROM sales WHERE store_id = ? AND status = 'completed' AND created_at >= CURDATE()", [$storeId]);
        $lowStock = (int) Database::value(
            'SELECT COUNT(DISTINCT p.id) FROM products p
             LEFT JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE COALESCE(ps.quantity, 0) <= COALESCE(ps.alert_quantity, p.alert_quantity)',
            [$storeId]
        );
        $expiryAlertDays = (int) Setting::get('expiry_alert_days', 30);
        $expiringSoon = (int) Database::value(
            'SELECT COUNT(DISTINCT p.id) FROM products p
             INNER JOIN product_store ps ON ps.product_id = p.id AND ps.store_id = ?
             WHERE ps.quantity > 0
               AND p.expiry_date IS NOT NULL
               AND p.expiry_date < DATE_ADD(CURDATE(), INTERVAL ? DAY)',
            [$storeId, $expiryAlertDays]
        );
        $recentSales = Database::fetchAll(
            "SELECT s.*, u.name AS user_name, c.name AS customer_name
             FROM sales s
             LEFT JOIN users u ON u.id = s.user_id
             LEFT JOIN customers c ON c.id = s.customer_id
             WHERE s.store_id = ? AND s.status = 'completed'
             ORDER BY s.id DESC
             LIMIT 8",
            [$storeId]
        );

        return view('dashboard', [
            'title' => 'Dashboard',
            'user' => auth_user(),
            'salesCount' => $salesCount,
            'productsCount' => $productsCount,
            'todaySales' => $todaySales,
            'todayOrders' => $todayOrders,
            'lowStock' => $lowStock,
            'expiringSoon' => $expiringSoon,
            'recentSales' => $recentSales,
        ]);
    }
}
