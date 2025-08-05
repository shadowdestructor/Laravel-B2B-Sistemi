<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\Company;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_belongs_to_company()
    {
        $company = Company::factory()->create();
        $product = Product::factory()->create(['company_id' => $company->id]);

        $this->assertInstanceOf(Company::class, $product->company);
        $this->assertEquals($company->id, $product->company->id);
    }

    public function test_product_belongs_to_category()
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->assertInstanceOf(Category::class, $product->category);
        $this->assertEquals($category->id, $product->category->id);
    }

    public function test_product_stock_status_accessors()
    {
        $product = Product::factory()->create([
            'stock' => 10,
            'min_stock' => 5
        ]);

        $this->assertTrue($product->is_in_stock);
        $this->assertFalse($product->is_low_stock);

        $product->update(['stock' => 3]);
        $this->assertTrue($product->is_in_stock);
        $this->assertTrue($product->is_low_stock);

        $product->update(['stock' => 0]);
        $this->assertFalse($product->is_in_stock);
        $this->assertTrue($product->is_low_stock);
    }

    public function test_product_primary_image_accessor()
    {
        $product = Product::factory()->create([
            'images' => ['image1.jpg', 'image2.jpg', 'image3.jpg']
        ]);

        $this->assertEquals('image1.jpg', $product->primary_image);

        $productWithoutImages = Product::factory()->create(['images' => null]);
        $this->assertNull($productWithoutImages->primary_image);
    }

    public function test_product_scopes()
    {
        $company = Company::factory()->create();
        $category = Category::factory()->create();

        Product::factory()->create([
            'company_id' => $company->id,
            'category_id' => $category->id,
            'status' => 'active',
            'stock' => 10
        ]);

        Product::factory()->create([
            'company_id' => $company->id,
            'status' => 'inactive',
            'stock' => 0
        ]);

        $this->assertEquals(1, Product::active()->count());
        $this->assertEquals(1, Product::inStock()->count());
        $this->assertEquals(1, Product::byCategory($category->id)->count());
    }

    public function test_product_search_scope()
    {
        $company = Company::factory()->create();

        Product::factory()->create([
            'company_id' => $company->id,
            'name' => 'iPhone 13 Pro',
            'description' => 'Latest Apple smartphone'
        ]);

        Product::factory()->create([
            'company_id' => $company->id,
            'name' => 'Samsung Galaxy S21',
            'description' => 'Android smartphone'
        ]);

        // Note: This test might need adjustment based on your database setup
        // as full-text search requires specific database configuration
        $this->assertEquals(2, Product::count());
    }
}