<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            // Electronics
            [
                'name' => 'Wireless Headphones',
                'sku' => 'WH-001',
                'barcode' => '1234567890123',
                'distributor_id' => 1,
                'cost_price' => 50.00,
                'sale_price' => 79.99,
                'stock_quantity' => 25,
                'low_stock_threshold' => 5,
                'description' => 'High-quality wireless headphones with noise cancellation',
            ],
            [
                'name' => 'Smartphone Charger',
                'sku' => 'SC-002',
                'barcode' => '1234567890124',
                'distributor_id' => 1,
                'cost_price' => 15.00,
                'sale_price' => 24.99,
                'stock_quantity' => 50,
                'low_stock_threshold' => 10,
                'description' => 'Fast charging USB-C cable and adapter',
            ],
            // Food & Beverages
            [
                'name' => 'Organic Coffee Beans',
                'sku' => 'CB-003',
                'barcode' => '1234567890125',
                'distributor_id' => 2,
                'cost_price' => 12.00,
                'sale_price' => 19.99,
                'stock_quantity' => 30,
                'low_stock_threshold' => 8,
                'description' => 'Premium organic coffee beans from Colombia',
            ],
            [
                'name' => 'Artisan Chocolate',
                'sku' => 'CH-004',
                'barcode' => '1234567890126',
                'distributor_id' => 2,
                'cost_price' => 8.00,
                'sale_price' => 14.99,
                'stock_quantity' => 40,
                'low_stock_threshold' => 12,
                'description' => 'Dark chocolate with 70% cocoa',
            ],
            // Clothing & Accessories
            [
                'name' => 'Designer T-Shirt',
                'sku' => 'TS-005',
                'barcode' => '1234567890127',
                'distributor_id' => 3,
                'cost_price' => 20.00,
                'sale_price' => 39.99,
                'stock_quantity' => 35,
                'low_stock_threshold' => 7,
                'description' => 'Comfortable cotton designer t-shirt',
            ],
            [
                'name' => 'Leather Wallet',
                'sku' => 'LW-006',
                'barcode' => '1234567890128',
                'distributor_id' => 3,
                'cost_price' => 25.00,
                'sale_price' => 49.99,
                'stock_quantity' => 20,
                'low_stock_threshold' => 5,
                'description' => 'Genuine leather bifold wallet',
            ],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
