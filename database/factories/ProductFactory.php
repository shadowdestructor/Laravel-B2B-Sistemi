<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Company;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition()
    {
        return [
            'company_id' => Company::factory(),
            'category_id' => Category::factory(),
            'name' => $this->faker->words(3, true),
            'sku' => $this->faker->unique()->bothify('SKU-####-???'),
            'description' => $this->faker->paragraph(),
            'price' => $this->faker->randomFloat(2, 10, 1000),
            'cost_price' => $this->faker->randomFloat(2, 5, 500),
            'stock' => $this->faker->numberBetween(0, 100),
            'min_stock' => $this->faker->numberBetween(1, 10),
            'status' => $this->faker->randomElement(['active', 'inactive', 'out_of_stock']),
            'attributes' => [
                'brand' => $this->faker->company(),
                'model' => $this->faker->word(),
                'color' => $this->faker->colorName(),
                'weight' => $this->faker->randomFloat(2, 0.1, 10) . ' kg'
            ],
            'images' => [
                'products/image1.jpg',
                'products/image2.jpg'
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

    public function inStock()
    {
        return $this->state(function (array $attributes) {
            return [
                'stock' => $this->faker->numberBetween(10, 100),
                'status' => 'active',
            ];
        });
    }

    public function outOfStock()
    {
        return $this->state(function (array $attributes) {
            return [
                'stock' => 0,
                'status' => 'out_of_stock',
            ];
        });
    }

    public function lowStock()
    {
        return $this->state(function (array $attributes) {
            $minStock = $this->faker->numberBetween(5, 10);
            return [
                'stock' => $this->faker->numberBetween(1, $minStock),
                'min_stock' => $minStock,
                'status' => 'active',
            ];
        });
    }
}