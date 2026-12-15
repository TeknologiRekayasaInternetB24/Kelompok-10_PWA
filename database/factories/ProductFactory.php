<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->unique()->randomElement([
                'Bebek Goreng',
                'Bebek Bakar',
                'Bebek Sambal Ijo',
                'Bebek Madu',
            ]).' '.fake()->unique()->numberBetween(1, 999),
            'harga' => fake()->randomElement([28000, 30000, 35000, 40000]),
            'satuan' => 'porsi',
            'porsi_per_ekor' => 4,
            'is_forecasted' => true,
        ];
    }

    public function bukanPrediksi(): static
    {
        return $this->state(fn (array $attributes): array => [
            'porsi_per_ekor' => 1,
            'is_forecasted' => false,
        ]);
    }

    public function perEkor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'satuan' => 'ekor',
            'porsi_per_ekor' => 1,
        ]);
    }
}
