<?php

namespace Database\Factories;

use App\Models\StockDaily;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockDaily>
 */
class StockDailyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $stokAwal = fake()->numberBetween(30, 50);
        $terjual = fake()->numberBetween(20, $stokAwal);

        return [
            'tanggal' => now()->subDays(fake()->unique()->numberBetween(0, 300))->toDateString(),
            'stok_awal' => $stokAwal,
            'terjual' => $terjual,
            'sisa' => $stokAwal - $terjual,
            'terbuang' => 0,
            'alasan_terbuang' => null,
            'jam_habis' => null,
            'is_demo' => false,
        ];
    }

    public function habis(): static
    {
        return $this->state(fn (array $attributes): array => [
            'terjual' => $attributes['stok_awal'],
            'sisa' => 0,
            'jam_habis' => '19:30',
        ]);
    }
}
