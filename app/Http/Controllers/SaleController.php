<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Product;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SaleController extends Controller
{
    /**
     * Rounds amount to nearest 0.05 for cash transactions
     * Examples: 73.43 -> 73.45, 86.22 -> 86.20
     */
    public function index(Request $request)
    {
        $query = Sale::with(['user', 'customer', 'items.product'])
            ->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('id', 'like', '%' . $request->search . '%')
                    ->orWhereHas('customer', function ($subQ) use ($request) {
                        $subQ->where('name', 'like', '%' . $request->search . '%');
                    });
            });
        }

        $sales = $query->paginate(10)->withQueryString();

        return Inertia::render('Sales/Index', [
            'sales' => $sales,
            'filters' => $request->only(['search', 'date_from', 'date_to', 'status']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Sales/Create', [
            'products' => Product::where('is_active', true)
                ->where('stock_quantity', '>', 0)
                ->with(['distributor:id,name'])
                ->get(['id', 'name', 'sku', 'sale_price', 'stock_quantity', 'distributor_id']),
            'customers' => Customer::all(['id', 'name', 'email', 'phone', 'loyalty_points', 'account_balance']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'items' => 'required|array',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,card,loyalty',
            'loyalty_points_redeemed' => 'nullable|integer|min:0',
            'discount_type' => 'nullable|string|in:percentage,fixed',
            'discount_value' => 'nullable|numeric|min:0|max:100000',
            'notes' => 'nullable|string',
            'amount_tendered' => 'required_if:payment_method,cash|numeric|min:0',
        ]);

        $sale = DB::transaction(function () use ($validated, $request) {
            $subtotal = 0;
            
            // Calculate subtotal
            foreach ($validated['items'] as $item) {
                $subtotal += $item['quantity'] * $item['price'];
            }

            // Calculate discount
            $discountAmount = 0;
            if ($request->discount_type && $request->discount_value) {
                if ($request->discount_type === 'percentage') {
                    $discountAmount = ($subtotal * $request->discount_value) / 100;
                } else {
                    $discountAmount = min($request->discount_value, $subtotal);
                }
            }

            $taxAmount = ($subtotal - $discountAmount) * 0.13; // 13% tax on discounted amount
            $loyaltyDiscount = ($validated['loyalty_points_redeemed'] ?? 0) * 0.025;
            $totalAmount = $subtotal - $discountAmount + $taxAmount - $loyaltyDiscount;

                // Round to nearest 0.05 for cash payments
                if ($validated['payment_method'] === 'cash') {
                    $totalAmount = $this->roundToNearestNickel($totalAmount);
                }

                // Create sale
                $sale = Sale::create([
                'user_id' => auth()->id(),
                'customer_id' => $validated['customer_id'] ?? null,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_type' => $request->input('discount_type'),
                'discount_value' => $request->input('discount_value'),
                'loyalty_discount' => $loyaltyDiscount,
                'total_amount' => $totalAmount,
                'discounted_total' => $totalAmount - $discountAmount,
                'loyalty_points_redeemed' => $validated['loyalty_points_redeemed'] ?? 0,
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Create sale items and update inventory
            foreach ($validated['items'] as $item) {
                $totalPrice = $item['price'] * $item['quantity'];
                $sale->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                    'total_price' => $totalPrice,
                ]);
                
                // Update product stock
                $product = Product::find($item['product_id']);
                $product->decrement('stock_quantity', $item['quantity']);
            }   

            // Update customer loyalty points if customer exists
            if ($validated['customer_id']) {
                $customer = Customer::find($validated['customer_id']);
                
                // Add loyalty points (2.5% of sale value)
                $loyaltyPoints = intval($totalAmount * 0.025);
                $customer->increment('loyalty_points', $loyaltyPoints);
                
                // Subtract redeemed points
                if ($validated['loyalty_points_redeemed'] ?? 0 > 0) {
                    $customer->decrement('loyalty_points', $validated['loyalty_points_redeemed']);
                }
            }
            
            return $sale;
        });

        return redirect()->route('sales.show', $sale)->with('success', 'Sale completed successfully.');
    }

    public function show(Sale $sale)
    {
        return Inertia::render('Sales/Show', [
            'sale' => $sale->load(['user', 'customer', 'items.product']),
        ]);
    }

    /**
     * Rounds amount to nearest 0.05 for cash transactions
     * Examples: 73.43 -> 73.45, 86.22 -> 86.20
     */
    private function roundToNearestNickel(float $amount): float
    {
        return round($amount * 20) / 20;
    }

    public function dailySales()
    {
        $today = now()->startOfDay();
        
        $sales = Sale::whereDate('created_at', $today)
            ->with(['user', 'customer'])
            ->get();

        $total = $sales->sum('total_amount');
        $count = $sales->count();

        return response()->json([
            'total_sales' => $total,
            'transaction_count' => $count,
            'average_sale' => $count > 0 ? $total / $count : 0,
            'sales' => $sales,
        ]);
    }

    public function recentSales()
    {
        $sales = Sale::with(['customer'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get(['id', 'customer_id', 'total_amount', 'payment_method', 'created_at']);

        return response()->json($sales);
    }
}
