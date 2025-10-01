<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\InventoryAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        // Eager-load distributor for UI display
        $query = Product::with('distributor');

        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->has('category')) {
            $query->where('category', $request->get('category'));
        }

        if ($request->has('low_stock')) {
            $query->whereRaw('stock_quantity <= low_stock_threshold');
        }

        $products = $query->orderBy('name')->paginate(20);

        return Inertia::render('Inventory/Index', [
            'products' => $products,
            'filters' => $request->only(['search', 'category', 'low_stock']),
        ]);
    }

    public function lowStock()
    {
        $products = Product::with('distributor')
            ->whereRaw('stock_quantity <= low_stock_threshold')
            ->orderBy('stock_quantity', 'asc')
            ->get();

        return Inertia::render('Inventory/LowStock', [
            'products' => $products,
        ]);
    }

    public function lowStockApi()
    {
        $products = Product::with('distributor')
            ->whereRaw('stock_quantity <= low_stock_threshold')
            ->orderBy('stock_quantity', 'asc')
            ->get();

        return response()->json(['products' => $products]);
    }

    public function adjust(Request $request)
    {
        Log::info('--- Inventory Adjustment Start ---');
        Log::info('Request data', $request->all());

        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'adjustment_type' => 'required|in:addition,subtraction,set',
            'quantity' => 'required|integer|min:0',
            'reason' => 'required|in:sale,restock,adjustment,damage,return',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            Log::warning('Validation failed', ['errors' => $validator->errors()->toArray()]);
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $type = $validated['adjustment_type'];
        $qty = (int) $validated['quantity'];

        if ($type !== 'set' && $qty < 1) {
            Log::warning('Validation failed: Quantity must be at least 1 for addition/subtraction.');
            return back()->withErrors(['quantity' => 'Quantity must be at least 1.'])->withInput();
        }

        try {
            $product = Product::findOrFail($validated['product_id']);
            $oldQuantity = $product->stock_quantity;
            $newQuantity = $oldQuantity;

            switch ($type) {
                case 'addition':
                    $newQuantity = $oldQuantity + $qty;
                    break;
                case 'subtraction':
                    $newQuantity = max(0, $oldQuantity - $qty);
                    break;
                case 'set':
                    $newQuantity = $qty;
                    break;
            }

            Log::info('Quantity calculation', [
                'product_id' => $product->id,
                'old' => $oldQuantity,
                'new' => $newQuantity,
                'change' => $qty,
                'type' => $type,
            ]);

            $user = $request->user();
            if (!$user) {
                Log::error('Unauthenticated user attempt.');
                return back()->with('error', 'Authentication failed.');
            }

            DB::transaction(function () use ($product, $newQuantity, $validated, $oldQuantity, $user) {
                $product->update(['stock_quantity' => $newQuantity]);
                Log::info('Product stock updated in DB.');

                InventoryAdjustment::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'old_quantity' => $oldQuantity,
                    'new_quantity' => $newQuantity,
                    'difference' => $newQuantity - $oldQuantity,
                    'reason' => $validated['reason'],
                    'notes' => $validated['notes'] ?? null,
                ]);
                Log::info('Inventory adjustment record created.');
            });

            Log::info('--- Inventory Adjustment Success ---');
            return back()->with('success', 'Stock updated successfully!');

        } catch (\Throwable $e) {
            Log::error('Inventory adjustment failed', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return back()->with('error', 'An unexpected error occurred.');
        }
    }

    // The restock functionality has been moved to the InventoryReceivingController
    // and replaced with more comprehensive features for creating receiving records
}
