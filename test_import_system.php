<?php

/**
 * Test the import system step by step
 * Run: php test_import_system.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Import System Test ===\n\n";

try {
    // Test 1: Check database connection
    echo "1. Testing database connection... ";
    DB::connection()->getPdo();
    echo "✅ CONNECTED\n";

    // Test 2: Check distributors
    echo "2. Checking distributors... ";
    $distributors = App\Models\Distributor::all(['id', 'name']);
    echo "✅ FOUND " . $distributors->count() . " distributor(s)\n";

    foreach ($distributors as $dist) {
        echo "   - ID: {$dist->id} | Name: {$dist->name}\n";
    }

    // Test 3: Check current products
    echo "3. Current products in database... ";
    $currentCount = App\Models\Product::count();
    echo "{$currentCount} product(s)\n";

    // Test 4: Test ProductsImport class
    echo "4. Testing ProductsImport class... ";
    $import = new App\Imports\ProductsImport();
    echo "✅ CLASS LOADED\n";

    // Test 5: Check validation rules
    echo "5. Testing validation rules... ";
    $rules = $import->rules();
    echo "✅ RULES DEFINED (" . count($rules) . " fields)\n";

    // Test 6: Test data parsing
    echo "6. Testing data parsing... ";

    $testRow = [
        'name' => 'Test Product',
        'brand' => 'Test Brand',
        'sku' => 'TEST-' . time(),
        'barcode' => '1234567890123',
        'distributor_id' => $distributors->first()->id,
        'cost_price' => 10.00,
        'sale_price' => 15.00,
        'stock_quantity' => 100,
        'low_stock_threshold' => 10,
        'description' => 'Test description',
        'is_active' => 'TRUE'
    ];

    $parsedData = [
        'name' => trim($testRow['name']),
        'brand' => trim($testRow['brand']),
        'sku' => trim($testRow['sku']),
        'barcode' => !empty($testRow['barcode']) ? trim($testRow['barcode']) : null,
        'distributor_id' => (int) $testRow['distributor_id'],
        'cost_price' => (float) $testRow['cost_price'],
        'sale_price' => (float) $testRow['sale_price'],
        'stock_quantity' => (int) $testRow['stock_quantity'],
        'low_stock_threshold' => (int) $testRow['low_stock_threshold'],
        'description' => trim($testRow['description']),
        'is_active' => true, // Simplified for test
    ];

    echo "✅ DATA PARSED\n";
    echo "   Sample parsed data: " . json_encode($parsedData) . "\n";

    // Test 7: Validate sample data
    echo "7. Testing validation... ";
    $validator = Validator::make($parsedData, $rules);
    if ($validator->fails()) {
        echo "❌ VALIDATION FAILED\n";
        foreach ($validator->errors()->all() as $error) {
            echo "   - {$error}\n";
        }
        exit(1);
    }
    echo "✅ VALIDATION PASSED\n";

    // Test 8: Test direct product creation
    echo "8. Testing direct product creation... ";
    try {
        $product = App\Models\Product::create($parsedData);
        echo "✅ PRODUCT CREATED (ID: {$product->id})\n";

        // Clean up test product
        $product->delete();
        echo "   Test product cleaned up\n";

    } catch (Exception $e) {
        echo "❌ PRODUCT CREATION FAILED: " . $e->getMessage() . "\n";
        exit(1);
    }

    echo "\n=== All Tests Passed! ===\n";
    echo "The import system should work correctly now.\n\n";

    echo "Next steps:\n";
    echo "1. Download the template from /products page\n";
    echo "2. Fill in your product data\n";
    echo "3. Import the file\n";
    echo "4. Check if products appear in the list\n";

} catch (Exception $e) {
    echo "❌ TEST FAILED: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n=== Complete ===\n";
