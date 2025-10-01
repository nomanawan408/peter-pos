<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Models\Distributor;
use App\Imports\ProductsImport;
use Maatwebsite\Excel\Facades\Excel;

class TestImport extends Command
{
    protected $signature = 'test:import {file?}';
    protected $description = 'Test product import and show detailed results';

    public function handle()
    {
        $this->info('=== Product Import Test ===');
        $this->newLine();

        // Check distributors
        $distributors = Distributor::all(['id', 'name']);
        if ($distributors->isEmpty()) {
            $this->error('No distributors found! Create at least one distributor first.');
            return 1;
        }

        $this->info('Available Distributors:');
        foreach ($distributors as $dist) {
            $this->line("  - ID: {$dist->id} | Name: {$dist->name}");
        }
        $this->newLine();

        // Count products before
        $beforeCount = Product::count();
        $this->info("Products before import: {$beforeCount}");
        $this->newLine();

        // Get file path
        $file = $this->argument('file');
        if (!$file) {
            $this->warn('No file specified. Testing with sample data...');
            $this->newLine();
            
            // Test direct creation
            $this->info('Testing direct product creation...');
            try {
                $product = Product::create([
                    'name' => 'Test Product ' . time(),
                    'brand' => 'Test Brand',
                    'sku' => 'TEST-' . time(),
                    'barcode' => null,
                    'distributor_id' => $distributors->first()->id,
                    'cost_price' => 10.00,
                    'sale_price' => 15.00,
                    'stock_quantity' => 100,
                    'low_stock_threshold' => 10,
                    'description' => 'Test product',
                    'is_active' => true,
                ]);
                
                $this->info("✅ Direct creation works! Product ID: {$product->id}");
            } catch (\Exception $e) {
                $this->error("❌ Direct creation failed: " . $e->getMessage());
                return 1;
            }
        } else {
            // Test file import
            if (!file_exists($file)) {
                $this->error("File not found: {$file}");
                return 1;
            }

            $this->info("Importing from: {$file}");
            $this->newLine();

            try {
                $import = new ProductsImport();
                Excel::import($import, $file);
                
                $failures = $import->failures();
                if (count($failures) > 0) {
                    $this->error('Import had validation failures:');
                    foreach ($failures as $failure) {
                        $this->line("  Row {$failure->row()}: " . implode(', ', $failure->errors()));
                        $this->line("  Data: " . json_encode($failure->values()));
                    }
                } else {
                    $this->info('✅ Import completed without validation errors');
                }
            } catch (\Exception $e) {
                $this->error("❌ Import failed: " . $e->getMessage());
                $this->line($e->getTraceAsString());
                return 1;
            }
        }

        $this->newLine();

        // Count products after
        $afterCount = Product::count();
        $difference = $afterCount - $beforeCount;
        
        $this->info("Products after import: {$afterCount}");
        $this->info("Products added: {$difference}");
        
        if ($difference > 0) {
            $this->newLine();
            $this->info('✅ SUCCESS! Products were added to the database.');
            
            // Show the new products
            $this->info('Newly added products:');
            $newProducts = Product::orderBy('id', 'desc')->take($difference)->get();
            foreach ($newProducts as $product) {
                $this->line("  - {$product->name} (SKU: {$product->sku})");
            }
        } else {
            $this->newLine();
            $this->error('❌ FAILED! No products were added to the database.');
            $this->warn('Check the logs at storage/logs/laravel.log for details.');
        }

        return 0;
    }
}
