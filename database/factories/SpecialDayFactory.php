<?php

namespace Database\Factories;

use App\Models\SpecialDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpecialDay>
 */
class SpecialDayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tanggal' => now()->addDays(fake()->numberBetween(1, 90))->toDateString(),
            'nama' => fake()->randomElement(['Libur Nasional', 'Gajian', 'Acara Desa', 'Promo Akhir Bulan']),
            'faktor_manual' => 1.15,
        ];
    }
}
