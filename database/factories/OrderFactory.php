<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition()
    {
        return [
            'company_id' => Company::factory(),
            'buyer_company_id' => Company::factory(),
            'status' => $this->faker->randomElement(['draft', 'pending', 'approved', 'rejected', 'shipped', 'delivered', 'completed', 'cancelled']),
            'subtotal' => $this->faker->randomFloat(2, 100, 5000),
            'tax_amount' => function (array $attributes) {
                return $attributes['subtotal'] * 0.18; // 18% tax
            },
            'shipping_amount' => $this->faker->randomFloat(2, 0, 50),
            'total_amount' => function (array $attributes) {
                return $attributes['subtotal'] + $attributes['tax_amount'] + $attributes['shipping_amount'];
            },
            'notes' => $this->faker->optional()->paragraph(),
            'shipping_address' => [
                'name' => $this->faker->name(),
                'address' => $this->faker->streetAddress(),
                'city' => $this->faker->city(),
                'postal_code' => $this->faker->postcode(),
                'country' => 'Turkey'
            ],
            'billing_address' => [
                'name' => $this->faker->name(),
                'address' => $this->faker->streetAddress(),
                'city' => $this->faker->city(),
                'postal_code' => $this->faker->postcode(),
                'country' => 'Turkey'
            ],
            'approved_at' => null,
            'shipped_at' => null,
            'delivered_at' => null,
        ];
    }

    public function pending()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'pending',
            ];
        });
    }

    public function approved()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'approved',
                'approved_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
            ];
        });
    }

    public function shipped()
    {
        return $this->state(function (array $attributes) {
            $approvedAt = $this->faker->dateTimeBetween('-1 month', '-1 week');
            return [
                'status' => 'shipped',
                'approved_at' => $approvedAt,
                'shipped_at' => $this->faker->dateTimeBetween($approvedAt, 'now'),
            ];
        });
    }

    public function completed()
    {
        return $this->state(function (array $attributes) {
            $approvedAt = $this->faker->dateTimeBetween('-2 months', '-1 month');
            $shippedAt = $this->faker->dateTimeBetween($approvedAt, '-2 weeks');
            $deliveredAt = $this->faker->dateTimeBetween($shippedAt, '-1 week');

            return [
                'status' => 'completed',
                'approved_at' => $approvedAt,
                'shipped_at' => $shippedAt,
                'delivered_at' => $deliveredAt,
            ];
        });
    }
}