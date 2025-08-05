<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run()
    {
        // Create permissions
        $permissions = [
            // Company permissions
            'companies.view',
            'companies.create',
            'companies.update',
            'companies.delete',

            // User permissions
            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            // Product permissions
            'products.view',
            'products.create',
            'products.update',
            'products.delete',
            'products.import',

            // Order permissions
            'orders.view',
            'orders.create',
            'orders.update',
            'orders.approve',
            'orders.reject',
            'orders.ship',

            // Invoice permissions
            'invoices.view',
            'invoices.create',
            'invoices.update',
            'invoices.pay',

            // Report permissions
            'reports.view',
            'reports.export',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles
        $superAdmin = Role::create(['name' => 'super_admin']);
        $companyAdmin = Role::create(['name' => 'company_admin']);
        $salesRep = Role::create(['name' => 'sales_rep']);
        $purchasing = Role::create(['name' => 'purchasing']);
        $accounting = Role::create(['name' => 'accounting']);

        // Assign permissions to roles
        $superAdmin->givePermissionTo(Permission::all());

        $companyAdmin->givePermissionTo([
            'users.view',
            'users.create',
            'users.update',
            'products.view',
            'products.create',
            'products.update',
            'products.import',
            'orders.view',
            'orders.create',
            'orders.update',
            'orders.approve',
            'orders.reject',
            'orders.ship',
            'invoices.view',
            'invoices.create',
            'invoices.update',
            'reports.view',
            'reports.export'
        ]);

        $salesRep->givePermissionTo([
            'products.view',
            'orders.view',
            'orders.create',
            'orders.update',
            'reports.view'
        ]);

        $purchasing->givePermissionTo([
            'products.view',
            'orders.view',
            'orders.create',
            'invoices.view'
        ]);

        $accounting->givePermissionTo([
            'orders.view',
            'invoices.view',
            'invoices.create',
            'invoices.update',
            'invoices.pay',
            'reports.view',
            'reports.export'
        ]);
    }
}