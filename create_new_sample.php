<?php

/**
 * Create a new sample Excel file that perfectly matches the import format
 * Run: php create_new_sample.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

echo "=== Creating NEW Sample Import File ===\n\n";

// Get the first distributor (should be Fashion Distributors for vapes)
$distributor = App\Models\Distributor::first();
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
    $sheet->getStyle($cell)->getFont()->setBold(true)->setSize(12);
    $sheet->getStyle($cell)->getFill()
        ->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FF4CAF50');
}

// Sample vape products data with correct format
$timestamp = time();
$products = [
    [
        'name' => 'Vape Pen Starter Kit',
        'brand' => 'VapeX',
        'sku' => 'VAPE-START-' . $timestamp,
        'barcode' => '12345678901' . substr($timestamp, -2),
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
        'sku' => 'VAPE-LIQ-' . ($timestamp + 1),
        'barcode' => '12345678902' . substr($timestamp, -2),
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
        'barcode' => '12345678903' . substr($timestamp, -2),
        'distributor_id' => $distributor->id,
        'cost_price' => 8.00,
        'sale_price' => 15.00,
        'stock_quantity' => 75,
        'low_stock_threshold' => 15,
        'description' => 'Pack of 5 replacement coils for VapeX devices',
        'is_active' => 'TRUE'
    ],
];

// Add product data - ENSURE CORRECT FORMAT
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

// Set column widths for better readability
$sheet->getColumnDimension('A')->setWidth(25); // name
$sheet->getColumnDimension('B')->setWidth(15); // brand
$sheet->getColumnDimension('C')->setWidth(15); // sku
$sheet->getColumnDimension('D')->setWidth(15); // barcode
$sheet->getColumnDimension('E')->setWidth(12); // distributor_id
$sheet->getColumnDimension('F')->setWidth(10); // cost_price
$sheet->getColumnDimension('G')->setWidth(10); // sale_price
$sheet->getColumnDimension('H')->setWidth(12); // stock_quantity
$sheet->getColumnDimension('I')->setWidth(15); // low_stock_threshold
$sheet->getColumnDimension('J')->setWidth(30); // description
$sheet->getColumnDimension('K')->setWidth(10); // is_active

// Add instructions sheet
$instructionsSheet = $spreadsheet->createSheet();
$instructionsSheet->setTitle('Instructions');
$instructionsSheet->setCellValue('A1', 'IMPORT INSTRUCTIONS');
$instructionsSheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$instructions = [
    [''],
    ['Required Columns:', ''],
    ['• name', 'Product name (text, required)'],
    ['• brand', 'Brand name (text, optional)'],
    ['• sku', 'Unique SKU code (text, required)'],
    ['• barcode', 'Barcode number (text, optional)'],
    ['• distributor_id', "Distributor ID (number, required) - Use {$distributor->id}"],
    ['• cost_price', 'Cost price in dollars (number, required)'],
    ['• sale_price', 'Sale price in dollars (number, required)'],
    ['• stock_quantity', 'Stock quantity (integer, required)'],
    ['• low_stock_threshold', 'Reorder point (integer, required)'],
    ['• description', 'Product description (text, optional)'],
    ['• is_active', 'TRUE or FALSE (text, optional - defaults to TRUE)'],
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
$filename = 'vape_products_import_NEW.xlsx';
$filepath = __DIR__ . '/' . $filename;

try {
    $writer = new Xlsx($spreadsheet);
    $writer->save($filepath);

    echo "✅ NEW sample file created successfully!\n\n";
    echo "File location: {$filepath}\n";
    echo "File name: {$filename}\n\n";
    echo "This file is designed to work perfectly with the import module.\n";
    echo "Key improvements:\n";
    echo "  • Proper data types (numbers as numbers, not strings)\n";
    echo "  • Correct distributor ID: {$distributor->id}\n";
    echo "  • Unique SKU and barcode values\n";
    echo "  • Proper boolean format for is_active\n";
    echo "  • Detailed instructions sheet\n\n";
    echo "Next steps:\n";
    echo "1. Open the file in Excel to verify format\n";
    echo "2. Go to /products page in your browser\n";
    echo "3. Click 'Choose file' and select {$filename}\n";
    echo "4. Click 'Import' button\n";
    echo "5. Check if products appear in the list\n";

} catch (Exception $e) {
    echo "❌ Failed to create file: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n=== Complete ===\n";
