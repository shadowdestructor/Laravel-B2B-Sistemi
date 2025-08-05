<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    public function test_user_can_create_product()
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $category = Category::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/products', [
                'name' => 'Test Product',
                'sku' => 'TEST-001',
                'description' => 'Test product description',
                'category_id' => $category->id,
                'price' => 99.99,
                'stock' => 100,
                'min_stock' => 10,
                'status' => 'active'
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'product' => [
                    'id',
                    'name',
                    'sku',
                    'price',
                    'stock',
                    'category',
                    'company'
                ]
            ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'company_id' => $company->id
        ]);
    }

    public function test_product_stock_update()
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $product = Product::factory()->create([
            'company_id' => $company->id,
            'stock' => 100
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/products/{$product->id}/update-stock", [
                'stock' => 50,
                'operation' => 'subtract'
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 50
        ]);
    }

    public function test_product_image_upload()
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $file = UploadedFile::fake()->image('product.jpg');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/products', [
                'name' => 'Test Product',
                'sku' => 'TEST-001',
                'price' => 99.99,
                'stock' => 100,
                'images' => [$file]
            ]);

        $response->assertStatus(201);
        Storage::disk('public')->assertExists('products/' . $file->hashName());
    }

    public function test_bulk_product_import()
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $csvContent = "name,sku,price,stock\nProduct 1,SKU001,100,50\nProduct 2,SKU002,200,25";
        $file = UploadedFile::fake()->createWithContent('products.csv', $csvContent);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/products/bulk-import', [
                'file' => $file
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'file_name'
            ]);
    }

    public function test_product_search_and_filter()
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $category = Category::factory()->create(['company_id' => $company->id]);

        Product::factory()->create([
            'company_id' => $company->id,
            'name' => 'iPhone 13',
            'category_id' => $category->id,
            'price' => 1000,
            'status' => 'active'
        ]);

        Product::factory()->create([
            'company_id' => $company->id,
            'name' => 'Samsung Galaxy',
            'category_id' => $category->id,
            'price' => 800,
            'status' => 'active'
        ]);

        // Search by name
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/products?search=iPhone');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');

        // Filter by category
        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/products?category_id={$category->id}");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');

        // Filter by price range
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/products?min_price=900');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}