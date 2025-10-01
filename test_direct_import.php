<?php

/**
 * Direct test of product import without Excel
 * Run: php test_direct_import.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Direct Product Import Test ===\n\n";

// Get a valid distributor ID
$distributor = App\Models\Distributor::first();
if (!$distributor) {
    echo "❌ No distributors found. Create one first.\n";
    exit(1);
}

echo "Using distributor: {$distributor->name} (ID: {$distributor->id})\n\n";

// Count products before
$beforeCount = App\Models\Product::count();
echo "Products before: $beforeCount\n";

// Try to create a product directly
try {
    $product = App\Models\Product::create([
        'name' => 'Test Product ' . time(),
        'brand' => 'Test Brand',
        'sku' => 'TEST-' . time(),
        'barcode' => null,
        'distributor_id' => $distributor->id,
        'cost_price' => 10.00,
        'sale_price' => 15.00,
        'stock_quantity' => 100,
        'low_stock_threshold' => 10,
        'description' => 'Test product created directly',
        'is_active' => true,
    ]);
    
    echo "✅ Product created successfully!\n";
    echo "   ID: {$product->id}\n";
    echo "   Name: {$product->name}\n";
    echo "   SKU: {$product->sku}\n";
} catch (Exception $e) {
    echo "❌ Failed to create product: " . $e->getMessage() . "\n";
    exit(1);
}

// Count products after
$afterCount = App\Models\Product::count();
echo "\nProducts after: $afterCount\n";
echo "Difference: " . ($afterCount - $beforeCount) . "\n";

if ($afterCount > $beforeCount) {
    echo "\n✅ Direct product creation WORKS!\n";
    echo "The issue is with the Excel import process, not the database.\n";
} else {
    echo "\n❌ Product was not saved to database!\n";
    echo "There's a database or model configuration issue.\n";
}

echo "\n=== Test Complete ===\n";
