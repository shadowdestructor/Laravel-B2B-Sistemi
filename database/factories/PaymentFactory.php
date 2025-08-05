<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition()
    {
        return [
            'invoice_id' => Invoice::factory(),
            'amount' => $this->faker->randomFloat(2, 50, 2000),
            'payment_method' => $this->faker->randomElement(['cash', 'bank_transfer', 'credit_card', 'check', 'other']),
            'reference_number' => $this->faker->optional()->bothify('REF-####-???'),
            'payment_date' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'notes' => $this->faker->optional()->sentence(),
            'status' => $this->faker->randomElement(['pending', 'confirmed', 'failed']),
        ];
    }

    public function confirmed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'confirmed',
            ];
        });
    }

    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'pending',
            ];
        });
    }

    public function bankTransfer()
    {
        return $this->state(function (array $attributes) {
            return [
                'payment_method' => 'bank_transfer',
                'reference_number' => $this->faker->bothify('BT-########'),
            ];
        });
    }

    public function creditCard()
    {
        return $this->state(function (array $attributes) {
            return [
                'payment_method' => 'credit_card',
                'reference_number' => $this->faker->bothify('CC-########'),
            ];
        });
    }
}