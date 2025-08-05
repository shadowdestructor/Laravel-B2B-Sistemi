<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Company;
use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Hash;

class CompanySeeder extends Seeder
{
    public function run()
    {
        // Create Super Admin Company
        $adminCompany = Company::create([
            'name' => 'System Administration',
            'type' => 'supplier',
            'status' => 'active'
        ]);

        // Create Super Admin User
        $superAdmin = User::create([
            'company_id' => $adminCompany->id,
            'name' => 'Super Admin',
            'email' => 'admin@b2bsystem.com',
            'password' => Hash::make('password'),
            'status' => 'active'
        ]);
        $superAdmin->assignRole('super_admin');

        // Create Sample Supplier Company
        $supplier = Company::create([
            'name' => 'ABC Tedarik Ltd.',
            'type' => 'supplier',
            'tax_number' => '1234567890',
            'address' => 'İstanbul, Türkiye',
            'email' => 'info@abctedarik.com',
            'phone' => '+90 212 555 0001',
            'status' => 'active'
        ]);

        // Create Supplier Admin
        $supplierAdmin = User::create([
            'company_id' => $supplier->id,
            'name' => 'Ahmet Yılmaz',
            'email' => 'ahmet@abctedarik.com',
            'password' => Hash::make('password'),
            'status' => 'active'
        ]);
        $supplierAdmin->assignRole('company_admin');

        // Create Sample Dealer Company
        $dealer = Company::create([
            'name' => 'XYZ Bayi A.Ş.',
            'type' => 'dealer',
            'tax_number' => '0987654321',
            'address' => 'Ankara, Türkiye',
            'email' => 'info@xyzbayi.com',
            'phone' => '+90 312 555 0002',
            'status' => 'active'
        ]);

        // Create Dealer Admin
        $dealerAdmin = User::create([
            'company_id' => $dealer->id,
            'name' => 'Fatma Demir',
            'email' => 'fatma@xyzbayi.com',
            'password' => Hash::make('password'),
            'status' => 'active'
        ]);
        $dealerAdmin->assignRole('company_admin');

        // Create Categories for Supplier
        $electronics = Category::create([
            'company_id' => $supplier->id,
            'name' => 'Elektronik',
            'slug' => 'elektronik',
            'status' => 'active',
            'lft' => 1,
            'rgt' => 6,
            'depth' => 0
        ]);

        $computers = Category::create([
            'company_id' => $supplier->id,
            'name' => 'Bilgisayarlar',
            'slug' => 'bilgisayarlar',
            'parent_id' => $electronics->id,
            'status' => 'active',
            'lft' => 2,
            'rgt' => 3,
            'depth' => 1
        ]);

        $phones = Category::create([
            'company_id' => $supplier->id,
            'name' => 'Telefonlar',
            'slug' => 'telefonlar',
            'parent_id' => $electronics->id,
            'status' => 'active',
            'lft' => 4,
            'rgt' => 5,
            'depth' => 1
        ]);

        // Create Sample Products
        Product::create([
            'company_id' => $supplier->id,
            'category_id' => $computers->id,
            'name' => 'Laptop Dell Inspiron 15',
            'sku' => 'DELL-INS-15-001',
            'description' => 'Intel i5 işlemci, 8GB RAM, 256GB SSD',
            'price' => 15000.00,
            'cost_price' => 12000.00,
            'stock' => 50,
            'min_stock' => 10,
            'status' => 'active',
            'attributes' => [
                'brand' => 'Dell',
                'model' => 'Inspiron 15',
                'processor' => 'Intel i5',
                'ram' => '8GB',
                'storage' => '256GB SSD'
            ]
        ]);

        Product::create([
            'company_id' => $supplier->id,
            'category_id' => $phones->id,
            'name' => 'iPhone 13 Pro',
            'sku' => 'APPLE-IP13-PRO-001',
            'description' => '128GB, Gece Mavisi',
            'price' => 25000.00,
            'cost_price' => 20000.00,
            'stock' => 25,
            'min_stock' => 5,
            'status' => 'active',
            'attributes' => [
                'brand' => 'Apple',
                'model' => 'iPhone 13 Pro',
                'storage' => '128GB',
                'color' => 'Gece Mavisi'
            ]
        ]);
    }
}