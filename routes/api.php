<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\Admin\AdminAuthController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\CustomerPaymentController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\GoodsReceiptController;
use App\Http\Controllers\Api\InventoryStockController;
use App\Http\Controllers\Api\ManufacturerController;
use App\Http\Controllers\Api\MedicineBatchController;
use App\Http\Controllers\Api\MedicineController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseOrderController;
use App\Http\Controllers\Api\PurchaseReturnController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SalesInvoiceController;
use App\Http\Controllers\Api\SalesOrderController;
use App\Http\Controllers\Api\SalesReturnController;
use App\Http\Controllers\Api\SignUpController;
use App\Http\Controllers\Api\StockAdjustmentController;
use App\Http\Controllers\Api\StockLocationController;
use App\Http\Controllers\Api\StockTransferController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\SupplierInvoiceController;
use App\Http\Controllers\Api\SupplierPaymentController;
use App\Http\Controllers\Api\TaxRateController;
use App\Http\Controllers\Api\TenantController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Multi-Auth & User Management Architecture
|--------------------------------------------------------------------------
*/

// ==========================================
// 1. Regular User Authentication (Guard: api)
// ==========================================
// Public Sign up for free (Pharmacy tenant onboarding with license document verification)
Route::post('/sign-up-free', [SignUpController::class, 'signUpFree']);

Route::prefix('user')->group(function () {
    Route::post('/sign-up-free', [SignUpController::class, 'signUpFree']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::get('/profile', [AuthController::class, 'user']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Top-level aliases for User Auth
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:api')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // User Management CRUD
    Route::apiResource('users', UserController::class);
    Route::post('/users/{user}/roles', [UserController::class, 'assignRole']);

    // Activity Logs History
    Route::get('/activity-logs', [ActivityLogController::class, 'index']);
    Route::get('/activity-logs/{activityLog}', [ActivityLogController::class, 'show']);
});

// ==========================================
// 2. Multi-Tenant Scoped API (Pharma Product Management & Inventory)
// ==========================================
Route::middleware(['auth:api', 'tenant'])->group(function () {
    // Current Tenant Information
    Route::get('/tenant/info', function () {
        return response()->json([
            'success' => true,
            'data' => [
                'tenant' => app(\App\Services\TenantManager::class)->getTenant(),
            ],
        ]);
    });

    // Legacy / Generic Products CRUD
    Route::apiResource('products', ProductController::class);

    // Pharma Product Management:
    // 1. Medicines & Inventory alerts
    Route::get('/medicines/alerts/low-stock', [MedicineController::class, 'lowStock']);
    Route::apiResource('medicines', MedicineController::class);

    // 2. Categories (Hierarchical parent-child support)
    Route::apiResource('categories', CategoryController::class);

    // 3. Brands
    Route::apiResource('brands', BrandController::class);

    // 4. Manufacturers
    Route::apiResource('manufacturers', ManufacturerController::class);

    // 5. Tax Rates (GST)
    Route::apiResource('tax-rates', TaxRateController::class);

    // ==========================================
    // C. Batch and Inventory Management
    // ==========================================
    // 6. Stock Locations (Warehouses, Racks, Cold Storage 2-8°C)
    Route::apiResource('stock-locations', StockLocationController::class);

    // 7. Medicine Batches & FEFO Dispensing
    Route::get('/batches/fefo/{medicineId}', [MedicineBatchController::class, 'fefoRecommendation']);
    Route::apiResource('batches', MedicineBatchController::class);

    // 8. Inventory Stock Overview & Expiry Tracking (Medicine | Batch | Expiry | Qty | Location)
    Route::get('/inventory/summary', [InventoryStockController::class, 'summary']);
    Route::get('/inventory', [InventoryStockController::class, 'index']);
    Route::get('/inventory/near-expiry', [InventoryStockController::class, 'nearExpiry']);
    Route::get('/inventory/expired', [InventoryStockController::class, 'expired']);
    Route::get('/inventory/transactions', [InventoryStockController::class, 'transactions']);

    // 9. Stock Adjustments (Physical count reconciliation, damage, expired write-off)
    Route::apiResource('stock-adjustments', StockAdjustmentController::class)->only(['index', 'store', 'show']);

    // 10. Stock Transfers (Warehouse -> Dispensary / Shelf)
    Route::apiResource('stock-transfers', StockTransferController::class)->only(['index', 'store', 'show']);

    // ==========================================
    // D. Supplier and Purchase Management
    // ==========================================
    // 11. Suppliers (Distributor info, Drug license 20B/21B, GSTIN)
    Route::apiResource('suppliers', SupplierController::class);

    // 12. Purchase Orders (PO Master & Ordered Products)
    Route::post('/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel']);
    Route::apiResource('purchase-orders', PurchaseOrderController::class);

    // 13. Goods Receipts Note (GRN - Batch & Expiry Entry, Stock In & Invoice generation)
    Route::apiResource('goods-receipts', GoodsReceiptController::class)->only(['index', 'store', 'show']);

    // 14. Supplier Invoices (Bills & payment status)
    Route::apiResource('supplier-invoices', SupplierInvoiceController::class)->only(['index', 'show']);

    // 15. Supplier Payments (Payments, Cheque, UTR tracking)
    Route::apiResource('supplier-payments', SupplierPaymentController::class)->only(['index', 'store', 'show']);

    // 16. Purchase Returns (Returns, Expired/Damaged batch write-off)
    Route::apiResource('purchase-returns', PurchaseReturnController::class)->only(['index', 'store', 'show']);

    // ==========================================
    // E. Customer and Sales Management (FEFO)
    // ==========================================
    // 17. Customers / Patients
    Route::apiResource('customers', CustomerController::class);

    // 18. Doctors (Prescribing Physicians)
    Route::apiResource('doctors', DoctorController::class);

    // 19. Sales Orders & Prescriptions
    Route::post('/sales-orders/{salesOrder}/invoice', [SalesOrderController::class, 'generateInvoice']);
    Route::apiResource('sales-orders', SalesOrderController::class);

    // 20. Sales Invoices (FEFO Dispensing & Tax Invoices)
    Route::post('/sales-invoices/counter-sale', [SalesInvoiceController::class, 'counterSale']);
    Route::apiResource('sales-invoices', SalesInvoiceController::class);

    // 21. Customer Payments (Collection & Receipts)
    Route::apiResource('customer-payments', CustomerPaymentController::class);

    // 22. Sales Returns (Customer refunds & Batch restocking)
    Route::apiResource('sales-returns', SalesReturnController::class);

    // 23. Unified Payments & Allocations (Section I)
    Route::apiResource('payments', PaymentController::class);

    // 24. Operating Expenses & Categories (Section I)
    Route::get('/expense-categories', [ExpenseController::class, 'categories']);
    Route::post('/expense-categories', [ExpenseController::class, 'storeCategory']);
    Route::apiResource('expenses', ExpenseController::class);
});

// ==========================================
// 3. Admin Authentication & Management (Guard: admin-api)
// ==========================================
Route::prefix('admin')->group(function () {
    // Public Admin Auth
    Route::post('/login', [AdminAuthController::class, 'login']);
    Route::post('/register', [AdminAuthController::class, 'register']);

    // Protected Admin Routes (Requires admin-api Bearer Token)
    Route::middleware('auth:admin-api')->group(function () {
        Route::get('/me', [AdminAuthController::class, 'me']);
        Route::post('/logout', [AdminAuthController::class, 'logout']);

        // Tenant Management (Global)
        Route::apiResource('tenants', TenantController::class);

        // Role Management inside Admin Area
        Route::get('/roles', [RoleController::class, 'index']);
        Route::post('/roles', [RoleController::class, 'store']);
        Route::get('/roles/{role}', [RoleController::class, 'show']);
        Route::put('/roles/{role}', [RoleController::class, 'update']);
        Route::delete('/roles/{role}', [RoleController::class, 'destroy']);

        // Permission Management inside Admin Area
        Route::get('/permissions', [RoleController::class, 'permissions']);
        Route::post('/permissions', [RoleController::class, 'storePermission']);
        Route::put('/permissions/{permission}', [RoleController::class, 'updatePermission']);
        Route::delete('/permissions/{permission}', [RoleController::class, 'destroyPermission']);

        Route::post('/users/{user}/roles', [RoleController::class, 'assignRoleToUser']);
        Route::delete('/users/{user}/roles/{role}', [RoleController::class, 'removeRoleFromUser']);

        // Admin Activity Logs view
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);
    });
});
