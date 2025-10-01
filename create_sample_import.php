<?php

/**
 * Create a sample Excel file with 3 vape products for import testing
 * Run: php create_sample_import.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

echo "=== Creating Sample Import File ===\n\n";

// Get a distributor (Fashion Distributors for vapes)
$distributor = App\Models\Distributor::where('name', 'Fashion Distributors')->first();
if (!$distributor) {
    $distributor = App\Models\Distributor::first();
}

if (!$distributor) {
    echo "❌ No distributors found! Create one first.\n";
    exit(1);
}

echo "Using distributor: {$distributor->name} (ID: {$distributor->id})\n\n";

// Create spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Products Import');

// Set headers with styling
$headers = [
    'A1' => 'name',
    'B1' => 'brand',
    'C1' => 'sku',
    'D1' => 'barcode',
    'E1' => 'distributor_id',
    'F1' => 'cost_price',
    'G1' => 'sale_price',
    'H1' => 'stock_quantity',
    'I1' => 'low_stock_threshold',
    'J1' => 'description',
    'K1' => 'is_active',
];

foreach ($headers as $cell => $value) {
    $sheet->setCellValue($cell, $value);
    $sheet->getStyle($cell)->getFont()->setBold(true);
    $sheet->getStyle($cell)->getFill()
        ->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FFE0E0E0');
}

// Sample vape products data
$timestamp = time();
$products = [
    [
        'name' => 'Vape Pen Starter Kit',
        'brand' => 'VapeX',
        'sku' => 'VAPE-STARTER-' . $timestamp,
        'barcode' => '1234567890' . substr($timestamp, -3),
        'distributor_id' => $distributor->id,
        'cost_price' => 25.00,
        'sale_price' => 45.00,
        'stock_quantity' => 50,
        'low_stock_threshold' => 10,
        'description' => 'Complete vape pen starter kit with battery and charger',
        'is_active' => 'TRUE'
    ],
    [
        'name' => 'Premium E-Liquid 60ml',
        'brand' => 'CloudMaster',
        'sku' => 'VAPE-LIQUID-' . ($timestamp + 1),
        'barcode' => '1234567891' . substr($timestamp, -3),
        'distributor_id' => $distributor->id,
        'cost_price' => 12.50,
        'sale_price' => 22.00,
        'stock_quantity' => 100,
        'low_stock_threshold' => 20,
        'description' => 'Premium quality e-liquid, various flavors available',
        'is_active' => 'TRUE'
    ],
    [
        'name' => 'Replacement Coils Pack',
        'brand' => 'VapeX',
        'sku' => 'VAPE-COILS-' . ($timestamp + 2),
        'barcode' => '1234567892' . substr($timestamp, -3),
        'distributor_id' => $distributor->id,
        'cost_price' => 8.00,
        'sale_price' => 15.00,
        'stock_quantity' => 75,
        'low_stock_threshold' => 15,
        'description' => 'Pack of 5 replacement coils for VapeX devices',
        'is_active' => 'TRUE'
    ],
];

// Add product data
$row = 2;
foreach ($products as $product) {
    $col = 'A';
    foreach ($product as $value) {
        $sheet->setCellValue($col . $row, $value);
        $col++;
    }
    $row++;
}

// Auto-size columns
foreach (range('A', 'K') as $column) {
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

// Add instructions sheet
$instructionsSheet = $spreadsheet->createSheet();
$instructionsSheet->setTitle('Instructions');
$instructionsSheet->setCellValue('A1', 'IMPORT INSTRUCTIONS');
$instructionsSheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$instructions = [
    [''],
    ['Required Columns:', ''],
    ['• name', 'Product name (required)'],
    ['• sku', 'Unique SKU code (required)'],
    ['• distributor_id', "Must be a valid distributor ID (use {$distributor->id} for {$distributor->name})"],
    ['• cost_price', 'Cost price in dollars (required, numeric)'],
    ['• sale_price', 'Sale price in dollars (required, numeric)'],
    ['• stock_quantity', 'Number in stock (required, integer)'],
    ['• low_stock_threshold', 'Reorder point (required, integer)'],
    [''],
    ['Optional Columns:', ''],
    ['• brand', 'Brand name'],
    ['• barcode', 'Barcode number (must be unique if provided)'],
    ['• description', 'Product description'],
    ['• is_active', 'TRUE or FALSE (defaults to TRUE)'],
    [''],
    ['Available Distributors:', ''],
];

$instructionRow = 1;
foreach ($instructions as $instruction) {
    $instructionsSheet->setCellValue('A' . $instructionRow, $instruction[0]);
    if (isset($instruction[1])) {
        $instructionsSheet->setCellValue('B' . $instructionRow, $instruction[1]);
    }
    $instructionRow++;
}

// Add all distributors to instructions
$allDistributors = App\Models\Distributor::all(['id', 'name']);
foreach ($allDistributors as $dist) {
    $instructionsSheet->setCellValue('A' . $instructionRow, "• ID: {$dist->id}");
    $instructionsSheet->setCellValue('B' . $instructionRow, $dist->name);
    $instructionRow++;
}

$instructionsSheet->getColumnDimension('A')->setWidth(30);
$instructionsSheet->getColumnDimension('B')->setWidth(50);

// Set active sheet back to products
$spreadsheet->setActiveSheetIndex(0);

// Save file
$filename = 'vape_products_import_sample.xlsx';
$filepath = __DIR__ . '/' . $filename;

try {
    $writer = new Xlsx($spreadsheet);
    $writer->save($filepath);
    
    echo "✅ Sample file created successfully!\n\n";
    echo "File location: {$filepath}\n";
    echo "File name: {$filename}\n\n";
    echo "The file contains:\n";
    echo "  • 3 vape products ready to import\n";
    echo "  • All required columns filled\n";
    echo "  • Valid distributor ID: {$distributor->id} ({$distributor->name})\n";
    echo "  • Unique SKU and barcode values\n";
    echo "  • Instructions sheet with import guide\n\n";
    echo "Next steps:\n";
    echo "1. Open the file in Excel to review\n";
    echo "2. Go to /products page in your browser\n";
    echo "3. Click 'Choose file' and select this file\n";
    echo "4. Click 'Import' button\n";
    echo "5. Verify 3 new products appear in the list\n";
    
} catch (Exception $e) {
    echo "❌ Failed to create file: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n=== Complete ===\n";
