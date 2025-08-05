<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition()
    {
        $subtotal = $this->faker->randomFloat(2, 100, 5000);
        $taxAmount = $subtotal * 0.18;
        $totalAmount = $subtotal + $taxAmount;

        return [
            'order_id' => Order::factory(),
            'status' => $this->faker->randomElement(['draft', 'sent', 'paid', 'partially_paid', 'overdue', 'cancelled']),
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'due_date' => $this->faker->dateTimeBetween('now', '+30 days'),
            'paid_date' => null,
            'payment_terms' => '30 days net',
            'notes' => $this->faker->optional()->paragraph(),
        ];
    }

    public function paid()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'paid',
                'paid_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            ];
        });
    }

    public function overdue()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'overdue',
                'due_date' => $this->faker->dateTimeBetween('-30 days', '-1 day'),
            ];
        });
    }

    public function draft()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'draft',
            ];
        });
    }
}