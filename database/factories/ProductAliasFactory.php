<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductAlias;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductAlias>
 */
class ProductAliasFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'alias' => 'alias '.fake()->unique()->numberBetween(1, 9999),
        ];
    }
}
