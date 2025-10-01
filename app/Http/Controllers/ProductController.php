<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Distributor;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function importProducts(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        \Log::info('Starting product import', [
            'file' => $request->file('file')->getClientOriginalName(),
            'user_id' => auth()->id()
        ]);

        $import = new \App\Imports\ProductsImport;
        try {
            \Maatwebsite\Excel\Facades\Excel::import($import, $request->file('file'));
            
            $importedCount = $import->getImportedCount();
            $failedCount = $import->getFailedCount();
            
            \Log::info('Excel import completed', [
                'imported' => $importedCount,
                'failed' => $failedCount
            ]);
            
            // Check for validation failures
            $failures = method_exists($import, 'failures') ? $import->failures() : [];
            \Log::info('Import failures count: ' . count($failures));
            
            if (count($failures) > 0) {
                $failedRows = [];
                foreach ($failures as $failure) {
                    $failedRows[] = [
                        'rowNumber' => $failure->row(),
                        'errors' => $failure->errors(),
                        'data' => $failure->values(),
                    ];
                }
                
                // Return JSON response for AJAX requests
                if ($request->wantsJson() || $request->expectsJson()) {
                    return response()->json([
                        'error' => 'Some rows failed validation. Please check the errors below.',
                        'failedRows' => $failedRows
                    ], 422);
                }
                
                return redirect()->route('products.index')
                    ->with('error', 'Import completed with errors.')
                    ->with('import_errors', $failedRows);
            }
            
            // Success response
            $message = "Products imported successfully. {$importedCount} product(s) added.";
            if ($failedCount > 0) {
                $message .= " {$failedCount} row(s) failed validation.";
            }
            
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'imported' => $importedCount,
                    'failed' => $failedCount
                ]);
            }
            
            return redirect()->route('products.index')->with('success', $message);
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $failedRows = [];
            foreach ($failures as $failure) {
                $failedRows[] = [
                    'rowNumber' => $failure->row(),
                    'errors' => $failure->errors(),
                    'data' => $failure->values(),
                ];
            }
            
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'error' => 'Validation failed for some rows.',
                    'failedRows' => $failedRows
                ], 422);
            }
            
            return redirect()->route('products.index')
                ->with('error', 'Import failed due to validation errors.')
                ->with('import_errors', $failedRows);
        } catch (\Throwable $e) {
            \Log::error('Product import failed: ' . $e->getMessage(), [
                'exception' => $e,
                'file' => $request->file('file')->getClientOriginalName()
            ]);
            
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'error' => 'Import failed: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->route('products.index')->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
    public function index()
    {
        $products = Product::with('distributor')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return Inertia::render('Products/Index', [
            'products' => $products,
            'distributors' => Distributor::all(['id', 'name']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Products/Create', [
            'distributors' => Distributor::all(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'sku' => 'required|string|max:255|unique:products',
            'barcode' => 'nullable|string|max:255|unique:products',
            'distributor_id' => 'required|exists:distributors,id',
            'cost_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        Product::create($validated);

        return redirect()->route('products.index')->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        return Inertia::render('Products/Show', [
            'product' => $product->load('distributor'),
        ]);
    }

    public function edit(Product $product)
    {
        return Inertia::render('Products/Edit', [
            'product' => $product,
            'distributors' => Distributor::all(['id', 'name']),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'sku' => 'required|string|max:255|unique:products,sku,' . $product->id,
            'barcode' => 'nullable|string|max:255|unique:products,barcode,' . $product->id,
            'distributor_id' => 'required|exists:distributors,id',
            'cost_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('products.index')->with('success', 'Product deleted successfully.');
    }

    public function lowStock()
    {
        // Redirect to the main low stock page in inventory
        return redirect()->route('inventory.low-stock');
    }

    public function search(Request $request)
    {
        $query = $request->get('query');
        
        $products = Product::where('name', 'like', "%{$query}%")
            ->orWhere('sku', 'like', "%{$query}%")
            ->orWhere('barcode', 'like', "%{$query}%")
            ->limit(10)
            ->get(['id', 'name', 'sku', 'sale_price', 'stock_quantity']);

        return response()->json($products);
    }

    public function findByBarcode(Request $request)
    {
        $request->validate([
            'barcode' => 'required|string'
        ]);

        $product = Product::with('distributor')
            ->where('barcode', $request->barcode)
            ->where('is_active', true)
            ->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found with barcode: ' . $request->barcode
            ], 404);
        }

        if ($product->stock_quantity <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Product is out of stock',
                'product' => $product
            ], 422);
        }

        return response()->json([
            'success' => true,
            'product' => $product
        ]);
    }

    /**
     * Toggle a product's active status.
     */
    public function toggleStatus(Request $request, Product $product)
    {
        // Accept explicit value or flip if not provided
        if ($request->has('is_active')) {
            $validated = $request->validate([
                'is_active' => 'required|boolean',
            ]);
            $product->is_active = (bool) $validated['is_active'];
        } else {
            $product->is_active = ! $product->is_active;
        }

        $product->save();

        // If this is an Inertia visit, redirect back; otherwise return JSON
        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'is_active' => $product->is_active]);
        }

        return redirect()->back()->with('success', 'Product status updated.');
    }
}
