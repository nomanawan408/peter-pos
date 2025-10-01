<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Distributor;
use App\Models\Product;

class ShowImportInfo extends Command
{
    protected $signature = 'import:info';
    protected $description = 'Show information needed for product import';

    public function handle()
    {
        $this->info('=== Product Import Information ===');
        $this->newLine();

        // Show distributors
        $this->info('Available Distributors:');
        $distributors = Distributor::all(['id', 'name', 'code']);
        
        if ($distributors->isEmpty()) {
            $this->warn('⚠ No distributors found! Create at least one distributor before importing products.');
            $this->newLine();
            $this->info('Create a distributor at: /distributors/create');
        } else {
            $table = [];
            foreach ($distributors as $dist) {
                $table[] = [
                    'ID' => $dist->id,
                    'Name' => $dist->name,
                    'Code' => $dist->code,
                ];
            }
            $this->table(['ID', 'Name', 'Code'], $table);
        }

        $this->newLine();

        // Show current product count
        $productCount = Product::count();
        $this->info("Current Products in Database: {$productCount}");

        $this->newLine();
        $this->info('Import Template Columns:');
        $this->line('  • name (required)');
        $this->line('  • brand (optional)');
        $this->line('  • sku (required, unique)');
        $this->line('  • barcode (optional, unique if provided)');
        $this->line('  • distributor_id (required - use ID from table above)');
        $this->line('  • cost_price (required, number)');
        $this->line('  • sale_price (required, number)');
        $this->line('  • stock_quantity (required, integer)');
        $this->line('  • low_stock_threshold (required, integer)');
        $this->line('  • description (optional)');
        $this->line('  • is_active (optional, TRUE/FALSE)');

        $this->newLine();
        $this->info('Next Steps:');
        $this->line('1. Download template from Products page');
        $this->line('2. Use a distributor_id from the table above');
        $this->line('3. Ensure SKU values are unique');
        $this->line('4. Import the file');

        return 0;
    }
}
