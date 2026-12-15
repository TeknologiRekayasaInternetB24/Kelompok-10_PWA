<?php

namespace App\Console\Commands;

use App\Services\WeatherService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('weather:fetch')]
#[Description('Ambil prakiraan cuaca 3 hari dari Open-Meteo untuk lokasi warung')]
class WeatherFetch extends Command
{
    public function handle(WeatherService $weatherService): int
    {
        $hasil = $weatherService->perbarui();

        if ($hasil === null || $hasil->isEmpty()) {
            $this->components->warn('Prakiraan cuaca tidak tersedia. Periksa lokasi dan koneksi internet.');

            return self::FAILURE;
        }

        $this->components->info(sprintf('Prakiraan cuaca tersimpan untuk %d hari.', $hasil->count()));

        return self::SUCCESS;
    }
}
