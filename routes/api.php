<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\InventoryController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {
    
    // Products API
    Route::get('/products/search', [ProductController::class, 'search']);
    Route::post('/products/barcode-lookup', [ProductController::class, 'findByBarcode']);
    Route::get('/products/low-stock', [ProductController::class, 'lowStock']);
    Route::apiResource('products', ProductController::class);
    
    // Sales API
    Route::get('/sales/search', [SaleController::class, 'search']);
    Route::get('/sales/daily-sales', [SaleController::class, 'dailySales']);
    Route::get('/sales/recent-sales', [SaleController::class, 'recentSales']);
    Route::apiResource('sales', SaleController::class);
    
    // Customers API
    Route::get('/customers/search', [CustomerController::class, 'search']);
    Route::apiResource('customers', CustomerController::class);
    
    // Reports API
    Route::get('/reports/sales', [ReportController::class, 'sales']);
    Route::get('/reports/products', [ReportController::class, 'products']);
    Route::get('/reports/customers', [ReportController::class, 'customers']);
    
    // Inventory API
    Route::get('/inventory/low-stock-api', [InventoryController::class, 'lowStockApi']);
    Route::post('/inventory/adjustments', [InventoryController::class, 'adjust']);
    Route::apiResource('inventory', InventoryController::class)->only(['index', 'show']);
    
    // User info
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});
