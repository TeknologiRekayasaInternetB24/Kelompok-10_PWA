<?php

namespace Tests\Feature;

use App\Models\WeatherDaily;
use App\Services\WeatherImpactService;
use Tests\TestCase;

class WeatherImpactServiceTest extends TestCase
{
    public function test_hujan_tinggi_kurang_mendukung(): void
    {
        $hasil = app(WeatherImpactService::class)->nilai(WeatherDaily::factory()->make([
            'prob_hujan' => 80,
            'curah_hujan' => 2,
            'weather_code' => 61,
        ]));

        expect($hasil['label'])->toBe('Kurang mendukung')
            ->and($hasil['faktor'])->toBe(0.85);
    }

    public function test_peluang_hujan_sedang_cukup(): void
    {
        $hasil = app(WeatherImpactService::class)->nilai(WeatherDaily::factory()->make([
            'prob_hujan' => 55,
            'curah_hujan' => 2,
            'weather_code' => 3,
        ]));

        expect($hasil['label'])->toBe('Cukup')
            ->and($hasil['faktor'])->toBe(0.93);
    }

    public function test_cuaca_cerah_mendukung(): void
    {
        $hasil = app(WeatherImpactService::class)->nilai(WeatherDaily::factory()->make([
            'prob_hujan' => 20,
            'curah_hujan' => 0,
            'weather_code' => 0,
        ]));

        expect($hasil['label'])->toBe('Mendukung')
            ->and($hasil['faktor'])->toBe(1.0);
    }

    public function test_kode_cuaca_badai_dianggap_kurang_mendukung(): void
    {
        $hasil = app(WeatherImpactService::class)->nilai(WeatherDaily::factory()->make([
            'prob_hujan' => 10,
            'curah_hujan' => 0,
            'weather_code' => 96,
        ]));

        expect($hasil['label'])->toBe('Kurang mendukung')
            ->and($hasil['faktor'])->toBe(0.85);
    }

    public function test_cuaca_tidak_tersedia_tidak_mengubah_prediksi(): void
    {
        $hasil = app(WeatherImpactService::class)->nilai(null);

        expect($hasil['label'])->toBe('Tidak tersedia')
            ->and($hasil['faktor'])->toBe(1.0);
    }
}
