<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Product;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function index()
    {
        $range = request('range', '30d');
        [$startDate, $endDate] = $this->resolveRange($range);

        // Sales within range
        $sales = Sale::with('customer')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderByDesc('created_at')
            ->get();

        $totalRevenue = (float) $sales->sum('total_amount');
        $totalSales = (int) $sales->count();
        $averageOrderValue = $totalSales > 0 ? round($totalRevenue / $totalSales, 2) : 0.0;
        $totalCustomers = (int) $sales->pluck('customer_id')->filter()->unique()->count();

        // Growth vs previous equivalent period
        $previousStart = Carbon::parse($startDate)->subDays(Carbon::parse($endDate)->diffInDays(Carbon::parse($startDate)) + 1);
        $previousEnd = Carbon::parse($startDate)->subDay();
        $previousRevenue = (float) Sale::whereBetween('created_at', [$previousStart, $previousEnd])->sum('total_amount');
        $monthlyGrowth = $previousRevenue > 0
            ? round((($totalRevenue - $previousRevenue) / $previousRevenue) * 100, 2)
            : 0.0;

        // Sales by day series
        $salesByDay = $sales->groupBy(function ($sale) {
            return Carbon::parse($sale->created_at)->format('Y-m-d');
        })->map(function ($daySales, $date) {
            return [
                'date' => $date,
                'total' => (float) $daySales->sum('total_amount'),
                'count' => (int) $daySales->count(),
            ];
        })->values();

        // Top products within range
        $topProductsRaw = DB::table('sale_items')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereBetween('sales.created_at', [$startDate, $endDate])
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                'products.stock_quantity',
                DB::raw('SUM(sale_items.quantity) as total_quantity'),
                DB::raw('SUM(sale_items.total_price) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.stock_quantity')
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();

        $topProducts = $topProductsRaw->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'units_sold' => (int) $p->total_quantity,
                'revenue' => (float) $p->total_revenue,
                'stock_quantity' => (int) $p->stock_quantity,
            ];
        });

        // Recent sales activity (latest 10 in range)
        $recentSales = $sales->take(10)->map(function ($s) {
            return [
                'id' => $s->id,
                'total_amount' => (float) $s->total_amount,
                'created_at' => $s->created_at,
                'customer' => $s->relationLoaded('customer') ? $s->customer : null,
            ];
        });

        // Compose additional datasets if needed by charts
        $salesData = [
            'by_day' => $salesByDay,
        ];
        $productData = [
            'top' => $topProducts,
        ];
        $customerData = [
            'total_customers' => $totalCustomers,
        ];

        return Inertia::render('Reports/Index', [
            'range' => $range,
            'stats' => [
                'totalRevenue' => $totalRevenue,
                'totalSales' => $totalSales,
                'totalProducts' => Product::count(),
                'totalCustomers' => $totalCustomers,
                'averageOrderValue' => $averageOrderValue,
                'monthlyGrowth' => $monthlyGrowth,
            ],
            'salesData' => $salesData,
            'productData' => $productData,
            'customerData' => $customerData,
            'topProducts' => $topProducts,
            'recentSales' => $recentSales,
        ]);
    }

    private function resolveRange(string $range): array
    {
        $end = Carbon::now()->endOfDay();
        switch ($range) {
            case 'today':
                $start = Carbon::now()->startOfDay();
                break;
            case '7d':
                $start = Carbon::now()->subDays(6)->startOfDay();
                break;
            case '30d':
                $start = Carbon::now()->subDays(29)->startOfDay();
                break;
            case '90d':
                $start = Carbon::now()->subDays(89)->startOfDay();
                break;
            case '1y':
                $start = Carbon::now()->subYear()->addDay()->startOfDay();
                break;
            default:
                $start = Carbon::now()->subDays(29)->startOfDay();
                break;
        }
        return [$start, $end];
    }

    public function sales(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));

        $sales = Sale::with(['customer', 'items.product'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->get();

        $totalSales = $sales->sum('total_amount');
        $totalItems = $sales->sum('total_items');
        $totalTransactions = $sales->count();

        $salesByDay = $sales->groupBy(function ($sale) {
            return $sale->created_at->format('Y-m-d');
        })->map(function ($daySales) {
            return [
                'date' => $daySales->first()->created_at->format('Y-m-d'),
                'total' => $daySales->sum('total_amount'),
                'count' => $daySales->count(),
            ];
        })->values();

        return response()->json([
            'sales' => $sales,
            'summary' => [
                'total_sales' => $totalSales,
                'total_items' => $totalItems,
                'total_transactions' => $totalTransactions,
            ],
            'sales_by_day' => $salesByDay,
        ]);
    }

    public function products(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));

        $topProducts = DB::table('sale_items')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereBetween('sales.created_at', [$startDate, $endDate])
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                DB::raw('SUM(sale_items.quantity) as total_quantity'),
                DB::raw('SUM(sale_items.total_price) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderBy('total_quantity', 'desc')
            ->limit(10)
            ->get();

        $lowStockProducts = Product::where('stock_quantity', '<=', DB::raw('low_stock_threshold'))
            ->orderBy('stock_quantity', 'asc')
            ->get();

        return response()->json([
            'top_products' => $topProducts,
            'low_stock_products' => $lowStockProducts,
        ]);
    }

    public function customers(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));

        $topCustomers = DB::table('sales')
            ->join('customers', 'sales.customer_id', '=', 'customers.id')
            ->whereBetween('sales.created_at', [$startDate, $endDate])
            ->select(
                'customers.id',
                'customers.name',
                'customers.email',
                'customers.phone',
                DB::raw('COUNT(sales.id) as total_orders'),
                DB::raw('SUM(sales.total_amount) as total_spent')
            )
            ->groupBy('customers.id', 'customers.name', 'customers.email', 'customers.phone')
            ->orderBy('total_spent', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'top_customers' => $topCustomers,
        ]);
    }
}
