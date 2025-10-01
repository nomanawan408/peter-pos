<?php

namespace Database\Seeders;

use App\Models\Distributor;
use Illuminate\Database\Seeder;

class DistributorSeeder extends Seeder
{
    public function run(): void
    {
        $distributors = [
            [
                'name' => 'Tech Supply Co',
                'code' => 'TECH001',
                'contact_info' => 'tech@supplyco.com',
                'email' => 'tech@supplyco.com',
                'phone' => '555-0101',
                'address' => '123 Tech Street, Tech City',
                'product_type' => 'Electronics',
            ],
            [
                'name' => 'Food Wholesale Ltd',
                'code' => 'FOOD001',
                'contact_info' => 'orders@foodwholesale.com',
                'email' => 'orders@foodwholesale.com',
                'phone' => '555-0102',
                'address' => '456 Food Avenue, Food Town',
                'product_type' => 'Food & Beverages',
            ],
            [
                'name' => 'Fashion Distributors',
                'code' => 'FASH001',
                'contact_info' => 'info@fashiondist.com',
                'email' => 'info@fashiondist.com',
                'phone' => '555-0103',
                'address' => '789 Fashion Blvd, Style City',
                'product_type' => 'Clothing & Accessories',
            ],
        ];

        foreach ($distributors as $distributor) {
            Distributor::create($distributor);
        }
    }
}
