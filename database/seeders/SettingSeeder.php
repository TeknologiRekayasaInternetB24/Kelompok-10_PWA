<?php

namespace Database\Seeders;

use App\Enums\RiskMode;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Satu baris pengaturan warung.
     */
    public function run(): void
    {
        $latitude = config('catat_bebek.usaha.latitude');
        $longitude = config('catat_bebek.usaha.longitude');
        $punyaLokasi = is_numeric($latitude) && is_numeric($longitude);

        Setting::query()->updateOrCreate(
            ['id' => 1],
            [
                'nama_usaha' => (string) config('catat_bebek.usaha.nama'),
                'jam_buka' => (string) config('catat_bebek.usaha.jam_buka'),
                'jam_tutup' => (string) config('catat_bebek.usaha.jam_tutup'),
                'mode_risiko' => RiskMode::Seimbang,
                'location_name' => $punyaLokasi
                    ? config('catat_bebek.usaha.location_name')
                    : null,
                'latitude' => $punyaLokasi ? (float) $latitude : null,
                'longitude' => $punyaLokasi ? (float) $longitude : null,
            ],
        );
    }
}
