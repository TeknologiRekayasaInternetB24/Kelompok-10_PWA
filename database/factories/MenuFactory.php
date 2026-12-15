<?php

namespace Database\Factories;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Menu '.fake()->unique()->numberBetween(1, 9999),
            'harga' => fake()->randomElement([28000, 30000, 35000, 38000, 40000]),
            'tag' => fake()->optional()->randomElement(['Paling dicari', 'Pedas segar', 'Manis smoky']),
            'gambar' => null,
            'is_active' => true,
            'urutan' => fake()->numberBetween(1, 20),
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
