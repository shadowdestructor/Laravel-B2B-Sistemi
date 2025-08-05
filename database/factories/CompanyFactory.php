<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition()
    {
        return [
            'name' => $this->faker->company(),
            'type' => $this->faker->randomElement(['supplier', 'dealer', 'customer']),
            'tax_number' => $this->faker->unique()->numerify('##########'),
            'address' => $this->faker->address(),
            'email' => $this->faker->companyEmail(),
            'phone' => $this->faker->phoneNumber(),
            'status' => $this->faker->randomElement(['active', 'inactive', 'suspended']),
            'settings' => [
                'currency' => 'TRY',
                'timezone' => 'Europe/Istanbul',
                'language' => 'tr'
            ]
        ];
    }

    public function active()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'active',
            ];
        });
    }

    public function supplier()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'supplier',
            ];
        });
    }

    public function dealer()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'dealer',
            ];
        });
    }

    public function customer()
    {
        return $this->state(function (array $attributes) {
            return [
                'type' => 'customer',
            ];
        });
    }
}