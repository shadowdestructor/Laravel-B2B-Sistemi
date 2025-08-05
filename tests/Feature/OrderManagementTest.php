<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_create_order()
    {
        $supplier = Company::factory()->create(['type' => 'supplier']);
        $buyer = Company::factory()->create(['type' => 'dealer']);

        $supplierUser = User::factory()->create(['company_id' => $supplier->id]);
        $buyerUser = User::factory()->create(['company_id' => $buyer->id]);

        $product = Product::factory()->create(['company_id' => $supplier->id, 'price' => 100]);

        $response = $this->actingAs($buyerUser, 'sanctum')
            ->postJson('/api/orders', [
                'buyer_company_id' => $buyer->id,
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2
                    ]
                ]
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'order' => [
                    'id',
                    'order_number',
                    'status',
                    'total_amount',
                    'items'
                ]
            ]);

        $this->assertDatabaseHas('orders', [
            'buyer_company_id' => $buyer->id,
            'status' => 'draft'
        ]);
    }

    public function test_supplier_can_approve_order()
    {
        $supplier = Company::factory()->create(['type' => 'supplier']);
        $buyer = Company::factory()->create(['type' => 'dealer']);

        $supplierUser = User::factory()->create(['company_id' => $supplier->id]);
        $order = Order::factory()->create([
            'company_id' => $supplier->id,
            'buyer_company_id' => $buyer->id,
            'status' => 'pending'
        ]);

        $response = $this->actingAs($supplierUser, 'sanctum')
            ->postJson("/api/orders/{$order->id}/approve");

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'approved'
        ]);
    }

    public function test_order_total_calculation()
    {
        $supplier = Company::factory()->create(['type' => 'supplier']);
        $buyer = Company::factory()->create(['type' => 'dealer']);

        $buyerUser = User::factory()->create(['company_id' => $buyer->id]);

        $product1 = Product::factory()->create(['company_id' => $supplier->id, 'price' => 100]);
        $product2 = Product::factory()->create(['company_id' => $supplier->id, 'price' => 50]);

        $response = $this->actingAs($buyerUser, 'sanctum')
            ->postJson('/api/orders', [
                'buyer_company_id' => $buyer->id,
                'items' => [
                    [
                        'product_id' => $product1->id,
                        'quantity' => 2
                    ],
                    [
                        'product_id' => $product2->id,
                        'quantity' => 1
                    ]
                ]
            ]);

        $response->assertStatus(201);

        $order = Order::latest()->first();
        $this->assertEquals(250, $order->subtotal); // (100*2) + (50*1)
        $this->assertEquals(45, $order->tax_amount); // 18% tax
        $this->assertEquals(295, $order->total_amount); // subtotal + tax
    }

    public function test_user_cannot_access_other_company_orders()
    {
        $company1 = Company::factory()->create();
        $company2 = Company::factory()->create();

        $user1 = User::factory()->create(['company_id' => $company1->id]);
        $user2 = User::factory()->create(['company_id' => $company2->id]);

        $order = Order::factory()->create(['company_id' => $company2->id]);

        $response = $this->actingAs($user1, 'sanctum')
            ->getJson("/api/orders/{$order->id}");

        $response->assertStatus(404); // Should not find due to tenant scoping
    }
}