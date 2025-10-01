<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Product;
use App\Models\Customer;
use Carbon\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();

        $todayRevenue = (float) Sale::whereBetween('created_at', [$todayStart, $todayEnd])->sum('total_amount');
        $totalProducts = (int) Product::count();
        $lowStockItems = (int) Product::whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count();
        $totalCustomers = (int) Customer::count();

        // Optionally include brief lists for the page sections later
        // $recentSales = Sale::orderByDesc('created_at')->take(5)->get(['id','total_amount','created_at']);
        // $topProducts = Product::orderByDesc('stock_quantity')->take(5)->get(['id','name','sku','stock_quantity']);

        return Inertia::render('Dashboard', [
            'todayRevenue' => $todayRevenue,
            'totalProducts' => $totalProducts,
            'lowStockItems' => $lowStockItems,
            'totalCustomers' => $totalCustomers,
            // 'recentSales' => $recentSales,
            // 'topProducts' => $topProducts,
        ]);
    }
}
