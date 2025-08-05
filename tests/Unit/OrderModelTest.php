<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Company;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_generates_unique_number()
    {
        $order1 = Order::factory()->create();
        $order2 = Order::factory()->create();

        $this->assertNotNull($order1->order_number);
        $this->assertNotNull($order2->order_number);
        $this->assertNotEquals($order1->order_number, $order2->order_number);
    }

    public function test_order_calculates_totals_correctly()
    {
        $company = Company::factory()->create();
        $order = Order::factory()->create(['company_id' => $company->id]);

        $product1 = Product::factory()->create(['price' => 100]);
        $product2 = Product::factory()->create(['price' => 50]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product1->id,
            'quantity' => 2,
            'unit_price' => 100
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product2->id,
            'quantity' => 1,
            'unit_price' => 50
        ]);

        $order->calculateTotals();

        $this->assertEquals(250, $order->subtotal);
        $this->assertEquals(45, $order->tax_amount); // 18% tax
        $this->assertEquals(295, $order->total_amount);
    }

    public function test_order_status_transitions()
    {
        $order = Order::factory()->create(['status' => 'pending']);

        $this->assertTrue($order->canBeApproved());
        $this->assertTrue($order->approve());
        $this->assertEquals('approved', $order->status);

        $this->assertTrue($order->canBeShipped());
        $this->assertTrue($order->ship());
        $this->assertEquals('shipped', $order->status);
    }

    public function test_order_cannot_be_approved_if_not_pending()
    {
        $order = Order::factory()->create(['status' => 'draft']);

        $this->assertFalse($order->canBeApproved());
        $this->assertFalse($order->approve());
        $this->assertEquals('draft', $order->status);
    }

    public function test_order_relationships()
    {
        $supplier = Company::factory()->create();
        $buyer = Company::factory()->create();

        $order = Order::factory()->create([
            'company_id' => $supplier->id,
            'buyer_company_id' => $buyer->id
        ]);

        $this->assertInstanceOf(Company::class, $order->company);
        $this->assertInstanceOf(Company::class, $order->buyerCompany);
        $this->assertEquals($supplier->id, $order->company->id);
        $this->assertEquals($buyer->id, $order->buyerCompany->id);
    }
}