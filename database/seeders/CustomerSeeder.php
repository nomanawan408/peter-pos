<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'name' => 'John Smith',
                'email' => 'john.smith@email.com',
                'phone' => '555-1001',
                'address' => '123 Main Street, Cityville',
                'loyalty_points' => 150,
                'account_balance' => 25.00,
            ],
            [
                'name' => 'Sarah Johnson',
                'email' => 'sarah.j@email.com',
                'phone' => '555-1002',
                'address' => '456 Oak Avenue, Townsville',
                'loyalty_points' => 75,
                'account_balance' => 0.00,
            ],
            [
                'name' => 'Mike Davis',
                'email' => 'mike.davis@email.com',
                'phone' => '555-1003',
                'address' => '789 Pine Road, Villageton',
                'loyalty_points' => 200,
                'account_balance' => 50.00,
            ],
            [
                'name' => 'Emma Wilson',
                'email' => 'emma.w@email.com',
                'phone' => '555-1004',
                'address' => '321 Elm Street, Hamlet City',
                'loyalty_points' => 0,
                'account_balance' => 0.00,
            ],
            [
                'name' => 'David Brown',
                'email' => 'david.brown@email.com',
                'phone' => '555-1005',
                'address' => '654 Maple Drive, Suburbia',
                'loyalty_points' => 300,
                'account_balance' => 75.00,
            ],
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}
