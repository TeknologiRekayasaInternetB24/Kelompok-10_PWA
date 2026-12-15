<?php

namespace Database\Factories;

use App\Enums\RiskMode;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_usaha' => 'Bebek Songkem Haji Ahmad',
            'jam_buka' => '10:00',
            'jam_tutup' => '22:00',
            'mode_risiko' => RiskMode::Seimbang,
            'location_name' => 'Sleman, Yogyakarta',
            'latitude' => -7.68,
            'longitude' => 110.36,
        ];
    }
}
