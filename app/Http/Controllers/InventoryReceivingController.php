<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Receiving;
use App\Models\ReceivingItem;
use App\Models\InventoryAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class InventoryReceivingController extends Controller
{
    public function index()
    {
        // Get recent receivings with their related items and products
        $receivings = Receiving::with(['items.product', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Get products for quick restock functionality
        $products = Product::orderBy('name')
            ->select('id', 'name', 'sku', 'stock_quantity', 'low_stock_threshold')
            ->get();
            
        return Inertia::render('Inventory/Receivings/Index', [
            'receivings' => $receivings,
            'products' => $products
        ]);
    }

    public function create()
    {
        $products = Product::orderBy('name')
            ->select('id', 'name', 'sku', 'stock_quantity', 'low_stock_threshold')
            ->get();
            
        return Inertia::render('Inventory/Receivings/Create', [
            'products' => $products,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($validated, $request) {
            // Create the main receiving record
            $receiving = Receiving::create([
                'user_id' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]);
            
            // Create receiving items and update product stock quantities
            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $oldQuantity = $product->stock_quantity;
                $newQuantity = $oldQuantity + $item['quantity'];
                
                // Create receiving item
                ReceivingItem::create([
                    'receiving_id' => $receiving->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                ]);
                
                // Update product stock
                $product->update(['stock_quantity' => $newQuantity]);
                
                // Create inventory adjustment record for tracking
                InventoryAdjustment::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'old_quantity' => $oldQuantity,
                    'new_quantity' => $newQuantity,
                    'difference' => $item['quantity'],
                    'reason' => 'restock',
                    'notes' => $validated['notes'] ?? 'Bulk inventory receiving: Stock receiving',
                ]);
            }
        });

        return redirect()->route('receivings.index')->with('success', 'Inventory received successfully');
    }
    
    // Quick restock single product
    public function quickRestock(Request $request) 
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:255',
        ]);
        
        DB::transaction(function () use ($validated) {
            // Create the main receiving record
            $receiving = Receiving::create([
                'user_id' => auth()->id(),
                'notes' => $validated['notes'] ?? 'Quick restock',
            ]);
            
            $product = Product::findOrFail($validated['product_id']);
            $oldQuantity = $product->stock_quantity;
            $newQuantity = $oldQuantity + $validated['quantity'];
            
            // Create receiving item
            ReceivingItem::create([
                'receiving_id' => $receiving->id,
                'product_id' => $product->id,
                'quantity' => $validated['quantity'],
            ]);
            
            // Update product stock
            $product->update(['stock_quantity' => $newQuantity]);
            
            // Create inventory adjustment record
            InventoryAdjustment::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'old_quantity' => $oldQuantity,
                'new_quantity' => $newQuantity,
                'difference' => $validated['quantity'],
                'reason' => 'restock',
                'notes' => $validated['notes'] ?? 'Quick restock operation',
            ]);
        });
        
        return back()->with('success', 'Product restocked successfully');
    }
    
    // Bulk restock multiple products
    public function bulkRestock(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);
        
        DB::transaction(function () use ($validated) {
            // Create the main receiving record
            $receiving = Receiving::create([
                'user_id' => auth()->id(),
                'notes' => $validated['notes'] ?? 'Bulk restock',
            ]);
            
            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $oldQuantity = $product->stock_quantity;
                $newQuantity = $oldQuantity + $item['quantity'];
                
                // Create receiving item
                ReceivingItem::create([
                    'receiving_id' => $receiving->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                ]);
                
                // Update product stock
                $product->update(['stock_quantity' => $newQuantity]);
                
                // Create inventory adjustment record
                InventoryAdjustment::create([
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'old_quantity' => $oldQuantity,
                    'new_quantity' => $newQuantity,
                    'difference' => $item['quantity'],
                                    'reason' => 'restock',
                'notes' => $validated['notes'] ?? 'Bulk restock operation',
                ]);
            }
        });
        
        return back()->with('success', 'Products restocked successfully');
    }
}

