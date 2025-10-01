<?php

/**
 * Quick test script to verify import setup
 * Run: php test_import.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Product Import Setup Test ===\n\n";

// Test 1: Check if ProductsImport class exists
echo "1. Checking ProductsImport class... ";
if (class_exists('App\Imports\ProductsImport')) {
    echo "✓ EXISTS\n";
} else {
    echo "✗ NOT FOUND\n";
    exit(1);
}

// Test 2: Check if class uses required traits
echo "2. Checking SkipsErrors trait... ";
$reflection = new ReflectionClass('App\Imports\ProductsImport');
$traits = $reflection->getTraitNames();
if (in_array('Maatwebsite\Excel\Concerns\SkipsErrors', $traits)) {
    echo "✓ PRESENT\n";
} else {
    echo "✗ MISSING\n";
}

// Test 3: Check database connection
echo "3. Testing database connection... ";
try {
    DB::connection()->getPdo();
    echo "✓ CONNECTED\n";
} catch (Exception $e) {
    echo "✗ FAILED: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 4: Check if products table exists
echo "4. Checking products table... ";
try {
    $exists = Schema::hasTable('products');
    if ($exists) {
        echo "✓ EXISTS\n";
    } else {
        echo "✗ NOT FOUND\n";
    }
} catch (Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
}

// Test 5: Check if distributors table exists and has data
echo "5. Checking distributors... ";
try {
    $count = App\Models\Distributor::count();
    echo "✓ FOUND $count distributor(s)\n";
    
    if ($count > 0) {
        echo "   Available distributor IDs:\n";
        $distributors = App\Models\Distributor::take(5)->get(['id', 'name']);
        foreach ($distributors as $dist) {
            echo "   - ID: {$dist->id} | Name: {$dist->name}\n";
        }
    } else {
        echo "   ⚠ WARNING: No distributors found. You need to create at least one distributor before importing products.\n";
    }
} catch (Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
}

// Test 6: Check current product count
echo "6. Current products in database... ";
try {
    $count = App\Models\Product::count();
    echo "$count product(s)\n";
} catch (Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
}

// Test 7: Check if Excel package is installed
echo "7. Checking Laravel Excel package... ";
if (class_exists('Maatwebsite\Excel\Facades\Excel')) {
    echo "✓ INSTALLED\n";
} else {
    echo "✗ NOT FOUND\n";
}

echo "\n=== Test Complete ===\n";
echo "\nNext steps:\n";
echo "1. Download the import template from /products page\n";
echo "2. Update distributor_id with a valid ID from the list above\n";
echo "3. Ensure SKU values are unique\n";
echo "4. Import the file and check for success message\n";
