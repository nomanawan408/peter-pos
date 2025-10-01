<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use App\Http\Controllers\ProductTemplateController;
    

Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard - accessible to all authenticated users
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    // Cashier routes - sales processing
    Route::middleware(['role:cashier|manager|admin'])->group(function () {
        Route::resource('sales', \App\Http\Controllers\SaleController::class);
        Route::get('/sales/daily-sales', [\App\Http\Controllers\SaleController::class, 'dailySales'])->name('sales.daily-sales');
        Route::get('/sales/recent-sales', [\App\Http\Controllers\SaleController::class, 'recentSales'])->name('sales.recent-sales');
        Route::get('/customers/search', [\App\Http\Controllers\CustomerController::class, 'search'])->name('customers.search');
        Route::get('/products/search', [\App\Http\Controllers\ProductController::class, 'search'])->name('products.search');
        Route::post('/products/barcode-lookup', [\App\Http\Controllers\ProductController::class, 'findByBarcode'])->name('products.barcode-lookup');
    });

    // Manager routes - inventory and reports
    Route::middleware(['role:manager|admin'])->group(function () {
    Route::resource('products', \App\Http\Controllers\ProductController::class);
    Route::post('/products/import', [\App\Http\Controllers\ProductController::class, 'importProducts'])->name('products.import');
    Route::post('/products/import/preview', [\App\Http\Controllers\ProductTemplateController::class, 'preview'])->name('products.import.preview');
    Route::get('/products/import/template', [ProductTemplateController::class, 'download'])->name('products.import.template');
        Route::patch('/products/{product}/toggle-status', [\App\Http\Controllers\ProductController::class, 'toggleStatus'])->name('products.toggle-status');
        Route::get('/products/low-stock', [\App\Http\Controllers\ProductController::class, 'lowStock'])->name('products.low-stock');
        Route::get('/inventory', [\App\Http\Controllers\InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/inventory/adjustments', [\App\Http\Controllers\InventoryController::class, 'adjust'])->name('inventory.adjust');
    Route::get('/inventory/low-stock', [\App\Http\Controllers\InventoryController::class, 'lowStock'])->name('inventory.low-stock');
    Route::get('/inventory/reorder-report', [\App\Http\Controllers\InventoryReportController::class, 'reorderCsv'])->name('inventory.reorder-report');
        // Inventory receivings & restock
        Route::resource('inventory/receivings', \App\Http\Controllers\InventoryReceivingController::class)->parameters([
            'receivings' => 'receiving'
        ]);
        Route::post('/inventory/quick-restock', [\App\Http\Controllers\InventoryReceivingController::class, 'quickRestock'])->name('inventory.quick-restock');
        Route::post('/inventory/bulk-restock', [\App\Http\Controllers\InventoryReceivingController::class, 'bulkRestock'])->name('inventory.bulk-restock');

        // Expenses
        Route::resource('expenses', \App\Http\Controllers\ExpenseController::class);
        Route::resource('distributors', \App\Http\Controllers\DistributorController::class);
    });

    // Customer management
    Route::resource('customers', \App\Http\Controllers\CustomerController::class)
        ->middleware(['permission:view customers|create customers|edit customers|delete customers']);

    // Reports - permission based, align with sidebar visibility
    Route::middleware(['permission:view reports'])->group(function () {
        Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/sales', [\App\Http\Controllers\ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/products', [\App\Http\Controllers\ReportController::class, 'products'])->name('reports.products');
        Route::get('/reports/customers', [\App\Http\Controllers\ReportController::class, 'customers'])->name('reports.customers');
    });

    // Loyalty program - requires specific permission
    Route::get('/customers/loyalty', [\App\Http\Controllers\CustomerController::class, 'loyalty'])
        ->name('customers.loyalty')
        ->middleware('permission:manage loyalty');

    // Admin routes - system management
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/users', [\App\Http\Controllers\UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [\App\Http\Controllers\UserController::class, 'create'])->name('users.create');
        Route::post('/users', [\App\Http\Controllers\UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [\App\Http\Controllers\UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [\App\Http\Controllers\UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [\App\Http\Controllers\UserController::class, 'destroy'])->name('users.destroy');
    });
});

// Public template download route (no auth) - useful for direct downloads and testing
Route::get('/products/import/template/public', [\App\Http\Controllers\ProductTemplateController::class, 'download'])->name('products.import.template.public');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
