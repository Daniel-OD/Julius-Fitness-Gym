<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'barcode' => fake()->unique()->ean13(),
            'price' => fake()->randomFloat(2, 3, 50),
            'made_in_house' => false,
            'stock' => 20,
        ];
    }

    public function madeInHouse(): static
    {
        return $this->state(['made_in_house' => true, 'barcode' => null, 'stock' => 0]);
    }
}
