<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\OrderStatusChanged;

class OrderService
{
    public function createOrder(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $order = Order::create([
                'company_id' => $data['company_id'],
                'buyer_company_id' => $data['buyer_company_id'],
                'status' => 'draft',
                'shipping_address' => $data['shipping_address'] ?? null,
                'billing_address' => $data['billing_address'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $product = Product::find($item['product_id']);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                ]);
            }

            $order->calculateTotals();

            return $order;
        });
    }

    public function approveOrder(Order $order): bool
    {
        if (!$order->canBeApproved()) {
            return false;
        }

        DB::transaction(function () use ($order) {
            $order->approve();

            // Generate invoice
            $this->generateInvoice($order);

            // Send notification
            $this->notifyOrderStatusChange($order);
        });

        return true;
    }

    public function rejectOrder(Order $order, string $reason): bool
    {
        if ($order->status !== 'pending') {
            return false;
        }

        $order->update([
            'status' => 'rejected',
            'notes' => $reason
        ]);

        $this->notifyOrderStatusChange($order);

        return true;
    }

    public function shipOrder(Order $order, array $trackingInfo): bool
    {
        if (!$order->canBeShipped()) {
            return false;
        }

        $order->update([
            'status' => 'shipped',
            'shipped_at' => now(),
            'notes' => $order->notes . "\n\nTracking Info: " . json_encode($trackingInfo)
        ]);

        $this->notifyOrderStatusChange($order);

        return true;
    }

    public function generateInvoice(Order $order): Invoice
    {
        return Invoice::create([
            'order_id' => $order->id,
            'status' => 'draft',
            'subtotal' => $order->subtotal,
            'tax_amount' => $order->tax_amount,
            'total_amount' => $order->total_amount,
            'due_date' => now()->addDays(30),
            'payment_terms' => '30 days net'
        ]);
    }

    private function notifyOrderStatusChange(Order $order)
    {
        // Notify buyer company users
        $buyerUsers = $order->buyerCompany->users;
        Notification::send($buyerUsers, new OrderStatusChanged($order));

        // Notify supplier company users
        $supplierUsers = $order->company->users;
        Notification::send($supplierUsers, new OrderStatusChanged($order));
    }
}