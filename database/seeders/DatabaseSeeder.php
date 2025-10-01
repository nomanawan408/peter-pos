<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin user
        $admin = \App\Models\User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@pos.com',
            'phone' => '555-0001',
        ]);

        // Create manager user
        $manager = \App\Models\User::factory()->create([
            'name' => 'Manager User',
            'email' => 'manager@pos.com',
            'phone' => '555-0002',
        ]);

        // Create cashier user
        $cashier = \App\Models\User::factory()->create([
            'name' => 'Cashier User',
            'email' => 'cashier@pos.com',
            'phone' => '555-0003',
        ]);

        // Run seeders
        $this->call([
            RolePermissionSeeder::class,
            DistributorSeeder::class,
            ProductSeeder::class,
            CustomerSeeder::class,
        ]);

        // Assign roles to users
        $admin->assignRole('admin');
        $manager->assignRole('manager');
        $cashier->assignRole('cashier');
    }
}
