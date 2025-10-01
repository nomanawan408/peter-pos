<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;

class LowStockSeeder extends Seeder
{
    public function run()
    {
        // Update first few products to have low stock
        $products = Product::take(3)->get();
        
        foreach ($products as $index => $product) {
            $product->update([
                'stock_quantity' => $index + 1, // 1, 2, 3
                'low_stock_threshold' => 10
            ]);
        }
        
        echo "Updated " . $products->count() . " products to have low stock\n";
    }
}