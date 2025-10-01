<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()["cache"]->forget("spatie.permission.cache");

        // Create permissions
        $permissions = [
            // Dashboard
            'view dashboard',
            
            // Products
            'view products',
            'create products',
            'edit products',
            'delete products',
            'manage inventory',
            'adjust inventory',
            'view low stock',
            
            // Sales
            'view sales',
            'create sales',
            'edit sales',
            'delete sales',
            'process payments',
            'open cash drawer',
            'apply discounts',
            'process returns',
            
            // Customers
            'view customers',
            'create customers',
            'edit customers',
            'delete customers',
            'manage loyalty',
            'view customer history',
            
            // Distributors
            'view distributors',
            'create distributors',
            'edit distributors',
            'delete distributors',
            'manage suppliers',
            
            // Expenses
            'view expenses',
            'create expenses',
            'edit expenses',
            'delete expenses',
            'manage expense categories',
            
            // Reports
            'view reports',
            'export reports',
            'view sales analytics',
            'view inventory reports',
            'view customer analytics',
            
            // Users & Roles
            'manage users',
            'manage roles',
            'manage permissions',
            'system settings',
            'backup data',
            'restore data',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create roles and assign permissions
        
        // Admin role - complete system management
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions(Permission::all());

        // Manager role - inventory and reports management
        $managerRole = Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        $managerRole->syncPermissions([
            'view dashboard',
            'view products',
            'create products',
            'edit products',
            'manage inventory',
            'adjust inventory',
            'view low stock',
            'view sales',
            'view customers',
            'create customers',
            'edit customers',
            'view customer history',
            'view distributors',
            'create distributors',
            'edit distributors',
            'manage suppliers',
            'view expenses',
            'create expenses',
            'edit expenses',
            'manage expense categories',
            'view reports',
            'export reports',
            'view sales analytics',
            'view inventory reports',
            'view customer analytics',
        ]);

        // Cashier role - sales processing and cash drawer
        $cashierRole = Role::firstOrCreate(['name' => 'cashier', 'guard_name' => 'web']);
        $cashierRole->syncPermissions([
            'view dashboard',
            'view products',
            'create sales',
            'process payments',
            'open cash drawer',
            'apply discounts',
            'process returns',
            'view customers',
            'create customers',
            'edit customers',
            'manage loyalty',
            'view customer history',
        ]);
    }
}
