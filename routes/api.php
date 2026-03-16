<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\POSController;
use App\Http\Controllers\Api\QRMenuController;
use App\Http\Controllers\POS\SaleController;
use App\Http\Controllers\POS\PaymentController;
use App\Http\Controllers\POS\TableController;
use App\Http\Controllers\Kitchen\OrderController;
use App\Http\Controllers\Inventory\ItemController;
use App\Http\Controllers\Inventory\MenuItemController;
use App\Http\Controllers\Inventory\StockController;
use App\Http\Controllers\Inventory\RawMaterialsDashboardController;
use App\Http\Controllers\Purchase\PurchaseOrderController;
use App\Http\Controllers\Purchase\ReceivingController;
use App\Http\Controllers\Purchase\SupplierController;
use App\Http\Controllers\Report\SalesReportController;
use App\Http\Controllers\Report\InventoryReportController;
use App\Http\Controllers\Report\AccountingController;
use App\Http\Controllers\Report\FinancialDashboardController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\HR\AttendanceController;
use App\Http\Controllers\HR\SalaryController;
use App\Http\Controllers\Finance\TransactionController;
use App\Http\Controllers\Api\SupplierOrderController;
use App\Http\Controllers\Api\MenuCardController;
use App\Http\Controllers\Purchase\PurchaseOrderExportController;

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Supplier order link - public, no auth
Route::get('/supplier-order/{token}', [SupplierOrderController::class, 'show'])->middleware('throttle:60,1');
Route::post('/supplier-order/{token}/submit', [SupplierOrderController::class, 'submit'])->middleware('throttle:60,1');
Route::get('/menu', [QRMenuController::class, 'getMenu']);
Route::post('/menu/order', [QRMenuController::class, 'placeOrder']);
Route::get('/menu-card', [MenuCardController::class, 'getMenuCard']);
Route::get('/menu-card/branches', [MenuCardController::class, 'getBranches']);

// Protected routes
// REMOVED 'no-cache' middleware - allows proper HTTP caching for better performance
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // POS API Routes - requires pos.view permission
    Route::prefix('pos')->middleware('permission:pos.view')->group(function () {
        Route::get('/menu-items', [POSController::class, 'getMenuItems']);
        Route::get('/menu-items/search', [POSController::class, 'searchMenuItems']);
        // Keep old routes for backward compatibility during migration
        Route::get('/items', [POSController::class, 'getMenuItems']);
        Route::get('/items/search', [POSController::class, 'searchMenuItems']);
        Route::get('/sales', [SaleController::class, 'index']);
        Route::post('/sales', [POSController::class, 'createSale']);
        Route::get('/sales/{id}', [SaleController::class, 'show']);
        Route::put('/sales/{id}', [SaleController::class, 'update']);
        Route::post('/sales/{id}/complete', [SaleController::class, 'complete']);
        Route::post('/sales/{id}/cancel', [SaleController::class, 'cancel']);
        Route::get('/sales/{id}/receipt', [SaleController::class, 'printReceipt']);
        Route::post('/sales/suspend', [SaleController::class, 'suspend']);
        Route::get('/sales/suspended', [SaleController::class, 'getSuspended']);
        Route::post('/sales/suspended/{id}/resume', [SaleController::class, 'resume']);
        Route::post('/sales/{id}/refund', [SaleController::class, 'refund']);
        Route::get('/tables', [TableController::class, 'index']);
        Route::get('/tables/{tableNumber}/orders', [TableController::class, 'getTableOrders']);
        Route::post('/payments/razorpay', [PaymentController::class, 'processRazorpay']);
        Route::post('/payments/razorpay/verify', [PaymentController::class, 'verifyRazorpay']);
        Route::post('/payments/stripe', [PaymentController::class, 'processStripe']);
    });

    // Kitchen API Routes
    Route::prefix('kitchen')->group(function () {
        Route::get('/orders', [OrderController::class, 'index']);
        Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus']);
        Route::put('/order-items/{id}/status', [OrderController::class, 'updateItemStatus']);
    });

    // Inventory API Routes
    Route::prefix('inventory')->group(function () {
        // Raw Materials (Items) - for stock tracking only
        Route::get('/items', [ItemController::class, 'index']);
        Route::post('/items', [ItemController::class, 'store']);
        Route::get('/items/{id}', [ItemController::class, 'show']);
        Route::put('/items/{id}', [ItemController::class, 'update']);
        Route::delete('/items/{id}', [ItemController::class, 'destroy']);
        Route::get('/items/barcode/{barcode}', [ItemController::class, 'getByBarcode']);
        
        // Menu Items - for selling/dishes
        Route::get('/menu-items', [MenuItemController::class, 'index']);
        Route::post('/menu-items', [MenuItemController::class, 'store']);
        Route::get('/menu-items/available', [MenuItemController::class, 'getAvailable']);
        Route::get('/menu-items/search', [MenuItemController::class, 'search']);
        Route::get('/menu-items/{id}', [MenuItemController::class, 'show']);
        Route::put('/menu-items/{id}', [MenuItemController::class, 'update']);
        Route::delete('/menu-items/{id}', [MenuItemController::class, 'destroy']);
        Route::get('/menu-items/barcode/{barcode}', [MenuItemController::class, 'getByBarcode']);
        Route::get('/menu-items/{id}/cost', [MenuItemController::class, 'calculateCost']);
        Route::get('/menu-items/{id}/variants', [MenuItemController::class, 'getVariants']);
        Route::post('/menu-items/{id}/variants', [MenuItemController::class, 'storeVariant']);
        Route::put('/menu-items/{id}/variants/{variantId}', [MenuItemController::class, 'updateVariant']);
        Route::delete('/menu-items/{id}/variants/{variantId}', [MenuItemController::class, 'destroyVariant']);
        Route::post('/menu-items/{id}/toggle-branch-status', [MenuItemController::class, 'toggleBranchStatus']);
        
        // Stock operations (for raw materials/items)
        Route::post('/stock/in', [StockController::class, 'stockIn']);
        Route::post('/stock/out', [StockController::class, 'stockOut']);
        Route::post('/stock/adjust', [StockController::class, 'adjust']);
        Route::post('/stock/transfer', [StockController::class, 'transfer']);
        Route::get('/stock/{itemId}/{locationId}', [StockController::class, 'getStock']);
        Route::get('/stock/low-stock', [StockController::class, 'getLowStockItems']);
        
        // Stock transactions (entries) management
        Route::get('/stock/transactions', [StockController::class, 'getTransactions']);
        Route::put('/stock/transactions/{id}', [StockController::class, 'updateTransaction']);
        Route::post('/stock/transactions/{id}/revert', [StockController::class, 'revertTransaction']);
        
        // Raw Materials Dashboard
        Route::get('/raw-materials/dashboard', [RawMaterialsDashboardController::class, 'dashboard']);
        Route::get('/raw-materials/low-stock-alerts', [RawMaterialsDashboardController::class, 'getLowStockAlerts']);
        
        // Recipes API removed: recipes feature disabled
    });

    // Purchase API Routes
    Route::prefix('purchase')->group(function () {
        Route::get('/orders/dashboard', [PurchaseOrderController::class, 'dashboard']);
        Route::get('/orders', [PurchaseOrderController::class, 'index']);
        Route::post('/orders', [PurchaseOrderController::class, 'store']);
        Route::get('/orders/{id}', [PurchaseOrderController::class, 'show']);
        Route::put('/orders/{id}', [PurchaseOrderController::class, 'update']);
        Route::post('/orders/{id}/cancel', [PurchaseOrderController::class, 'cancel']);
        Route::post('/orders/{id}/send-to-supplier', [PurchaseOrderController::class, 'sendToSupplier']);
        Route::post('/orders/{id}/confirm', [PurchaseOrderController::class, 'confirm']);
        Route::post('/orders/{id}/revert', [PurchaseOrderController::class, 'revert']);
        Route::post('/orders/{id}/revert-item', [PurchaseOrderController::class, 'revertItem']);
        Route::get('/orders/{id}/export/excel', [PurchaseOrderExportController::class, 'excel']);
        Route::get('/orders/{id}/export/pdf', [PurchaseOrderExportController::class, 'pdf']);
        Route::get('/receivings', [ReceivingController::class, 'index']);
        Route::post('/receivings', [ReceivingController::class, 'store']);
        Route::get('/receivings/{id}', [ReceivingController::class, 'show']);
        Route::get('/suppliers', [SupplierController::class, 'index']);
        Route::post('/suppliers', [SupplierController::class, 'store']);
        Route::get('/suppliers/{id}', [SupplierController::class, 'show']);
        Route::put('/suppliers/{id}', [SupplierController::class, 'update']);
    });

    // Reports API Routes
    Route::prefix('reports')->group(function () {
        Route::get('/sales/daily', [SalesReportController::class, 'daily']);
        Route::get('/sales/item-wise', [SalesReportController::class, 'itemWise']);
        Route::get('/sales/category-wise', [SalesReportController::class, 'categoryWise']);
        Route::get('/inventory/valuation', [InventoryReportController::class, 'valuation']);
        Route::get('/inventory/low-stock', [InventoryReportController::class, 'lowStock']);
        Route::get('/inventory/movement', [InventoryReportController::class, 'stockMovement']);
        Route::get('/accounting/profit-loss', [AccountingController::class, 'profitLoss']);
        Route::get('/accounting/expenses', [AccountingController::class, 'expenseReport']);
        Route::get('/financial/dashboard', [FinancialDashboardController::class, 'dashboard']);
    });

    // Admin API Routes
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/employees', [DashboardController::class, 'getEmployees']);
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
        Route::post('/users/{id}/restore', [UserController::class, 'restore']);
        Route::get('/roles', [RoleController::class, 'index']);
        Route::post('/roles', [RoleController::class, 'store']);
        // Permission Management Routes (Super Admin/Admin only - checked in controller)
        // These must come before /roles/{id} to avoid route conflicts
        Route::post('/roles/{roleId}/permissions', [PermissionController::class, 'assignToRole']);
        Route::get('/roles/{roleId}/permissions', [PermissionController::class, 'getRolePermissions']);
        Route::put('/roles/{id}', [RoleController::class, 'update']);
        Route::get('/locations', [LocationController::class, 'index']);
        Route::post('/locations', [LocationController::class, 'store']);
        Route::put('/locations/{id}', [LocationController::class, 'update']);
        
        // Permission Management Routes (Super Admin/Admin only - checked in controller)
        Route::get('/permissions', [PermissionController::class, 'index']);
        Route::post('/permissions', [PermissionController::class, 'store']);
        Route::put('/permissions/{id}', [PermissionController::class, 'update']);
        // User permission routes - must come before /users/{id} to avoid route conflicts
        Route::post('/users/{userId}/permissions', [PermissionController::class, 'assignToUser']);
        Route::delete('/users/{userId}/permissions', [PermissionController::class, 'revokeFromUser']);
        Route::get('/users/{userId}/permissions', [PermissionController::class, 'getUserPermissions']);
    });

    // Customer API Routes
    Route::prefix('customers')->group(function () {
        Route::get('/', [\App\Http\Controllers\CustomerController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\CustomerController::class, 'store']);
        Route::get('/search', [\App\Http\Controllers\CustomerController::class, 'search']);
        Route::get('/{id}', [\App\Http\Controllers\CustomerController::class, 'show']);
    });

    // Category API Routes
    Route::prefix('categories')->group(function () {
        Route::get('/', [\App\Http\Controllers\ItemCategoryController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\ItemCategoryController::class, 'store']);
        Route::get('/{id}', [\App\Http\Controllers\ItemCategoryController::class, 'show']);
    });

    // Expense API Routes
    Route::prefix('expenses')->group(function () {
        Route::get('/', [\App\Http\Controllers\ExpenseController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\ExpenseController::class, 'store']);
        Route::put('/{id}', [\App\Http\Controllers\ExpenseController::class, 'update']);
        Route::delete('/{id}', [\App\Http\Controllers\ExpenseController::class, 'destroy']);
        Route::get('/categories', [\App\Http\Controllers\ExpenseCategoryController::class, 'index']);
        Route::post('/categories', [\App\Http\Controllers\ExpenseCategoryController::class, 'store']);
        Route::put('/categories/{id}', [\App\Http\Controllers\ExpenseCategoryController::class, 'update']);
        Route::delete('/categories/{id}', [\App\Http\Controllers\ExpenseCategoryController::class, 'destroy']);
    });

    // QR Menu Routes
    Route::get('/qr/{tableNumber}', [QRMenuController::class, 'generateQR']);

    // Cash Register Routes
    Route::prefix('cash-register')->group(function () {
        Route::post('/open', [\App\Http\Controllers\DailyCashRegisterController::class, 'open']);
        Route::get('/history', [\App\Http\Controllers\DailyCashRegisterController::class, 'history']);
        Route::get('/current', [\App\Http\Controllers\DailyCashRegisterController::class, 'getCurrent']);
        Route::post('/{id}/close', [\App\Http\Controllers\DailyCashRegisterController::class, 'close']);
    });

    // Attendance API Routes
    Route::prefix('attendance')->group(function () {
        Route::post('/check-in', [AttendanceController::class, 'checkIn']);
        Route::post('/{id}/check-out', [AttendanceController::class, 'checkOut']);
        Route::get('/', [AttendanceController::class, 'index']);
        Route::post('/', [AttendanceController::class, 'store']);
        Route::post('/bulk-save', [AttendanceController::class, 'bulkSave']);
        Route::get('/{id}', [AttendanceController::class, 'show']);
        Route::put('/{id}', [AttendanceController::class, 'update']);
        Route::get('/employee/{employeeId}', [AttendanceController::class, 'getEmployeeAttendance']);
        Route::get('/daily/list', [AttendanceController::class, 'getDailyAttendance']);
        Route::post('/mark-absent', [AttendanceController::class, 'markAbsent']);
    });

    // Salary API Routes
    Route::prefix('salaries')->group(function () {
        Route::get('/', [SalaryController::class, 'index']);
        Route::post('/calculate', [SalaryController::class, 'calculate']);
        Route::post('/pay', [SalaryController::class, 'pay']);
        Route::get('/report', [SalaryController::class, 'report']); // Must be before /{id} route
        Route::get('/employee/{employeeId}', [SalaryController::class, 'getEmployeeSalary']);
        Route::get('/{id}', [SalaryController::class, 'show']); // Parameterized route should be last
    });

    // Advance Payment API Routes
    Route::prefix('advance-payments')->group(function () {
        Route::get('/', [\App\Http\Controllers\HR\AdvancePaymentController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\HR\AdvancePaymentController::class, 'store']);
        Route::get('/{id}', [\App\Http\Controllers\HR\AdvancePaymentController::class, 'show']);
        Route::put('/{id}', [\App\Http\Controllers\HR\AdvancePaymentController::class, 'update']);
        Route::delete('/{id}', [\App\Http\Controllers\HR\AdvancePaymentController::class, 'destroy']);
        Route::get('/employee/{employeeId}', [\App\Http\Controllers\HR\AdvancePaymentController::class, 'getEmployeeAdvances']);
    });

    // Transaction API Routes
    Route::prefix('transactions')->group(function () {
        Route::get('/', [TransactionController::class, 'index']);
        Route::get('/{id}', [TransactionController::class, 'show']);
        Route::post('/', [TransactionController::class, 'store']);
        Route::get('/cash-register/{cashRegisterId}', [TransactionController::class, 'getCashRegisterTransactions']);
        Route::get('/report', [TransactionController::class, 'report']);
    });
});
