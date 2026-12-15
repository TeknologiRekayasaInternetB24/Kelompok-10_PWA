<?php

namespace Database\Factories;

use App\Enums\RiskMode;
use App\Models\Forecast;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Forecast>
 */
class ForecastFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $prediksi = fake()->numberBetween(25, 55);

        return [
            'tanggal_target' => now()->addDays(fake()->unique()->numberBetween(1, 300))->toDateString(),
            'prediksi' => $prediksi,
            'rentang_min' => max(1, $prediksi - 3),
            'rentang_max' => $prediksi + 3,
            'faktor' => [
                'baseline' => $prediksi,
                'cuaca' => 1.0,
                'hari_khusus' => 1.0,
                'preorder' => 0,
                'koreksi_tersensor' => 0,
                'buffer' => 0,
            ],
            'alasan' => ['Contoh alasan prediksi.'],
            'mode' => RiskMode::Seimbang,
            'jumlah_final_dimasak' => null,
            'aktual_terjual' => null,
            'prediksi_awal' => false,
        ];
    }

    public function dievaluasi(int $aktual): static
    {
        return $this->state(fn (array $attributes): array => [
            'aktual_terjual' => $aktual,
        ]);
    }
}
