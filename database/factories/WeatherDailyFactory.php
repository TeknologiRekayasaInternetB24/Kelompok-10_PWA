<?php

namespace Database\Factories;

use App\Enums\WeatherSource;
use App\Models\WeatherDaily;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeatherDaily>
 */
class WeatherDailyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tanggal' => now()->addDays(fake()->unique()->numberBetween(0, 300))->toDateString(),
            'latitude' => -7.68,
            'longitude' => 110.36,
            'prob_hujan' => fake()->numberBetween(0, 100),
            'curah_hujan' => fake()->randomFloat(2, 0, 20),
            'suhu_max' => fake()->randomFloat(1, 26, 34),
            'weather_code' => fake()->randomElement([0, 1, 2, 3, 61, 80, 95]),
            'sumber' => WeatherSource::Forecast,
        ];
    }

    public function hujan(): static
    {
        return $this->state(fn (array $attributes): array => [
            'prob_hujan' => 85,
            'curah_hujan' => 12.5,
            'weather_code' => 80,
        ]);
    }

    public function cerah(): static
    {
        return $this->state(fn (array $attributes): array => [
            'prob_hujan' => 10,
            'curah_hujan' => 0,
            'weather_code' => 0,
        ]);
    }
}
