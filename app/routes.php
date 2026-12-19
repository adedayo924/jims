<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Routes
|--------------------------------------------------------------------------
| Registers every route and returns the Router instance (used by index.php).
*/

use App\Core\Auth;
use App\Core\Router;
use App\Controllers\AuditLogController;
use App\Controllers\AuthController;
use App\Controllers\CashShiftController;
use App\Controllers\CopilotController;
use App\Controllers\DashboardController;
use App\Controllers\ProfileController;
use App\Controllers\SaleReturnController;
use App\Controllers\ProductController;
use App\Controllers\PosController;
use App\Controllers\SaleController;
use App\Controllers\InventoryController;
use App\Controllers\PurchaseController;
use App\Controllers\SupplierController;
use App\Controllers\CustomerController;
use App\Controllers\ExpenseController;
use App\Controllers\ReportController;
use App\Controllers\ReportPresetsController;
use App\Controllers\SettingController;
use App\Controllers\UserController;
use App\Controllers\WarehouseController;
use App\Controllers\DistributorController;

$router = new Router();

$router->get('/', function () {
    return Auth::check() ? redirect('/dashboard') : redirect('/login');
});

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
$router->get('/login', [AuthController::class, 'showLoginForm'], ['guest']);
$router->get('/demo', [AuthController::class, 'demo']);
$router->post('/login', [AuthController::class, 'login'], ['guest', 'csrf']);
$router->get('/login/2fa', [AuthController::class, 'showTwoFactorForm'], ['guest']);
$router->post('/login/2fa', [AuthController::class, 'verifyTwoFactor'], ['guest', 'csrf']);
$router->post('/login/2fa/cancel', [AuthController::class, 'cancelTwoFactor'], ['guest', 'csrf']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);

/*
|--------------------------------------------------------------------------
| Profile
|--------------------------------------------------------------------------
*/
$router->get('/profile', [ProfileController::class, 'index'], ['auth']);
$router->put('/profile', [ProfileController::class, 'update'], ['auth', 'csrf']);
$router->put('/profile/password', [ProfileController::class, 'updatePassword'], ['auth', 'csrf']);
$router->post('/profile/2fa/start', [ProfileController::class, 'startTwoFactor'], ['auth', 'csrf']);
$router->post('/profile/2fa/enable', [ProfileController::class, 'enableTwoFactor'], ['auth', 'csrf']);
$router->post('/profile/2fa/disable', [ProfileController::class, 'disableTwoFactor'], ['auth', 'csrf']);
$router->get('/profile/2fa/recovery-codes', [ProfileController::class, 'showRecoveryCodes'], ['auth']);
$router->post('/profile/2fa/recovery-codes/regenerate', [ProfileController::class, 'regenerateRecoveryCodes'], ['auth', 'csrf']);

/*
|--------------------------------------------------------------------------
| Dashboard (admin / manager)
|--------------------------------------------------------------------------
*/
$router->get('/dashboard', [DashboardController::class, 'index'], ['auth', 'manager']);

/*
|--------------------------------------------------------------------------
| POS
|--------------------------------------------------------------------------
*/
$router->get('/pos', [PosController::class, 'index'], ['auth']);
$router->get('/pos/products', [PosController::class, 'products'], ['auth']);
$router->get('/pos/barcode', [PosController::class, 'barcode'], ['auth']);
$router->post('/pos/sale', [PosController::class, 'store'], ['auth', 'csrf']);

/*
|--------------------------------------------------------------------------
| Products
|--------------------------------------------------------------------------
*/
$router->get('/products', [ProductController::class, 'index'], ['auth', 'manager']);
$router->get('/products/create', [ProductController::class, 'create'], ['auth', 'manager']);
$router->post('/products', [ProductController::class, 'store'], ['auth', 'manager', 'csrf']);
$router->get('/products/{id}/edit', [ProductController::class, 'edit'], ['auth', 'manager']);
$router->put('/products/{id}', [ProductController::class, 'update'], ['auth', 'manager', 'csrf']);
$router->delete('/products/{id}', [ProductController::class, 'destroy'], ['auth', 'manager', 'csrf']);

$router->get('/products/template', [ProductController::class, 'template'], ['auth', 'manager']);
$router->get('/products/export', [ProductController::class, 'export'], ['auth', 'manager']);
$router->post('/products/import', [ProductController::class, 'import'], ['auth', 'manager', 'csrf']);

$router->get('/products/categories', [ProductController::class, 'categories'], ['auth', 'manager']);
$router->post('/products/categories', [ProductController::class, 'storeCategory'], ['auth', 'manager', 'csrf']);
$router->put('/products/categories/{id}', [ProductController::class, 'updateCategory'], ['auth', 'manager', 'csrf']);
$router->delete('/products/categories/{id}', [ProductController::class, 'destroyCategory'], ['auth', 'manager', 'csrf']);

$router->get('/products/brands', [ProductController::class, 'brands'], ['auth', 'manager']);
$router->post('/products/brands', [ProductController::class, 'storeBrand'], ['auth', 'manager', 'csrf']);
$router->put('/products/brands/{id}', [ProductController::class, 'updateBrand'], ['auth', 'manager', 'csrf']);
$router->delete('/products/brands/{id}', [ProductController::class, 'destroyBrand'], ['auth', 'manager', 'csrf']);

$router->get('/products/units', [ProductController::class, 'units'], ['auth', 'manager']);
$router->post('/products/units', [ProductController::class, 'storeUnit'], ['auth', 'manager', 'csrf']);
$router->put('/products/units/{id}', [ProductController::class, 'updateUnit'], ['auth', 'manager', 'csrf']);
$router->delete('/products/units/{id}', [ProductController::class, 'destroyUnit'], ['auth', 'manager', 'csrf']);

/*
|--------------------------------------------------------------------------
| Sales
|--------------------------------------------------------------------------
*/
$router->get('/sales', [SaleController::class, 'index'], ['auth']);
$router->get('/sales/{id}', [SaleController::class, 'show'], ['auth']);
$router->post('/sales/{id}/cancel', [SaleController::class, 'cancel'], ['auth', 'manager', 'csrf']);
$router->post('/sales/{id}/returns', [SaleReturnController::class, 'store'], ['auth', 'csrf']);

/*
|--------------------------------------------------------------------------
| Returns
|--------------------------------------------------------------------------
*/
$router->get('/returns', [SaleReturnController::class, 'index'], ['auth']);
$router->get('/returns/{id}', [SaleReturnController::class, 'show'], ['auth']);

/*
|--------------------------------------------------------------------------
| Inventory
|--------------------------------------------------------------------------
*/
$router->get('/inventory', [InventoryController::class, 'index'], ['auth']);
$router->post('/inventory/adjust', [InventoryController::class, 'adjust'], ['auth', 'manager', 'csrf']);
$router->post('/inventory/transfer', [InventoryController::class, 'transfer'], ['auth', 'manager', 'csrf']);
$router->get('/inventory/export', [InventoryController::class, 'export'], ['auth', 'manager']);

/*
|--------------------------------------------------------------------------
| Cash shifts
|--------------------------------------------------------------------------
*/
$router->get('/shifts', [CashShiftController::class, 'index'], ['auth']);
$router->post('/shifts/open', [CashShiftController::class, 'open'], ['auth', 'csrf']);
$router->get('/shifts/{id}', [CashShiftController::class, 'show'], ['auth']);
$router->post('/shifts/{id}/close', [CashShiftController::class, 'close'], ['auth', 'csrf']);
$router->post('/shifts/{id}/movement', [CashShiftController::class, 'movement'], ['auth', 'csrf']);

/*
|--------------------------------------------------------------------------
| Purchases
|--------------------------------------------------------------------------
*/
$router->get('/purchases', [PurchaseController::class, 'index'], ['auth', 'manager']);
$router->post('/purchases', [PurchaseController::class, 'store'], ['auth', 'manager', 'csrf']);
$router->post('/purchases/{id}/pay', [PurchaseController::class, 'pay'], ['auth', 'manager', 'csrf']);

/*
|--------------------------------------------------------------------------
| Suppliers
|--------------------------------------------------------------------------
*/
$router->get('/suppliers', [SupplierController::class, 'index'], ['auth', 'manager']);
$router->post('/suppliers', [SupplierController::class, 'store'], ['auth', 'manager', 'csrf']);
$router->get('/suppliers/{id}/edit', [SupplierController::class, 'edit'], ['auth', 'manager']);
$router->put('/suppliers/{id}', [SupplierController::class, 'update'], ['auth', 'manager', 'csrf']);
$router->delete('/suppliers/{id}', [SupplierController::class, 'destroy'], ['auth', 'manager', 'csrf']);

/*
|--------------------------------------------------------------------------
| Customers
|--------------------------------------------------------------------------
*/
$router->get('/customers', [CustomerController::class, 'index'], ['auth', 'manager']);
$router->post('/customers', [CustomerController::class, 'store'], ['auth', 'manager', 'csrf']);
$router->get('/customers/{id}/edit', [CustomerController::class, 'edit'], ['auth', 'manager']);
$router->put('/customers/{id}', [CustomerController::class, 'update'], ['auth', 'manager', 'csrf']);
$router->delete('/customers/{id}', [CustomerController::class, 'destroy'], ['auth', 'manager', 'csrf']);
$router->post('/customers/{id}/pay', [CustomerController::class, 'pay'], ['auth', 'manager', 'csrf']);

/*
|--------------------------------------------------------------------------
| Distributors
|--------------------------------------------------------------------------
*/
$router->get('/distributors', [DistributorController::class, 'index'], ['auth', 'manager']);
$router->post('/distributors', [DistributorController::class, 'store'], ['auth', 'manager', 'csrf']);
$router->put('/distributors/{id}', [DistributorController::class, 'update'], ['auth', 'manager', 'csrf']);
$router->delete('/distributors/{id}', [DistributorController::class, 'destroy'], ['auth', 'manager', 'csrf']);
$router->post('/distributors/{id}/pay', [DistributorController::class, 'recordPayment'], ['auth', 'manager', 'csrf']);

/*
|--------------------------------------------------------------------------
| Expenses
|--------------------------------------------------------------------------
*/
$router->get('/expenses', [ExpenseController::class, 'index'], ['auth', 'manager']);
$router->post('/expenses', [ExpenseController::class, 'store'], ['auth', 'manager', 'csrf']);

/*
|--------------------------------------------------------------------------
| Reports
|--------------------------------------------------------------------------
*/
$router->get('/reports', [ReportController::class, 'index'], ['auth']);
$router->get('/reports/export', [ReportController::class, 'export'], ['auth', 'manager']);
$router->get('/reports/commissions', [ReportController::class, 'commissions'], ['auth', 'manager']);
$router->get('/reports/commissions/export', [ReportController::class, 'commissionsExport'], ['auth', 'manager']);

/*
|--------------------------------------------------------------------------
| Report Presets
|--------------------------------------------------------------------------
*/
$router->get('/report-presets', [ReportPresetsController::class, 'index'], ['auth', 'manager']);
$router->post('/report-presets', [ReportPresetsController::class, 'store'], ['auth', 'manager', 'csrf']);
$router->delete('/report-presets/{id}', [ReportPresetsController::class, 'destroy'], ['auth', 'manager', 'csrf']);

/*
|--------------------------------------------------------------------------
| Settings
|--------------------------------------------------------------------------
*/
$router->get('/warehouses', [WarehouseController::class, 'index'], ['auth', 'manager']);
$router->post('/warehouses', [WarehouseController::class, 'store'], ['auth', 'manager', 'csrf']);
$router->put('/warehouses/{id}', [WarehouseController::class, 'update'], ['auth', 'manager', 'csrf']);
$router->delete('/warehouses/{id}', [WarehouseController::class, 'destroy'], ['auth', 'manager', 'csrf']);

$router->get('/settings', [SettingController::class, 'index'], ['auth', 'manager']);
$router->put('/settings', [SettingController::class, 'update'], ['auth', 'manager', 'csrf']);

/*
|--------------------------------------------------------------------------
| User management (admin only)
|--------------------------------------------------------------------------
*/
$router->get('/users', [UserController::class, 'index'], ['auth', 'admin']);
$router->post('/users', [UserController::class, 'store'], ['auth', 'admin', 'csrf']);
$router->put('/users/{id}', [UserController::class, 'update'], ['auth', 'admin', 'csrf']);
$router->delete('/users/{id}', [UserController::class, 'destroy'], ['auth', 'admin', 'csrf']);

$router->get('/audit-logs', [AuditLogController::class, 'index'], ['auth', 'manager']);
$router->post('/copilot/ask', [CopilotController::class, 'ask'], ['auth', 'csrf']);
$router->get('/settings/2fa-setup', [SettingController::class, 'twoFaSetup'], ['auth', 'manager']);
$router->post('/settings/2fa-verify', [SettingController::class, 'twoFaVerify'], ['auth', 'manager', 'csrf']);
$router->get('/settings/2fa-recovery-codes', [SettingController::class, 'twoFaRecoveryCodes'], ['auth', 'manager']);

return $router;
