<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WeatherDaily;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_prakiraan_disimpan_ke_weather_daily_dengan_koordinat_dibulatkan(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'daily' => [
                    'time' => ['2026-12-13', '2026-12-14', '2026-12-15'],
                    'precipitation_probability_max' => [10, 80, 20],
                    'precipitation_sum' => [0, 12.5, 1.2],
                    'temperature_2m_max' => [30.1, 29.5, 31.0],
                    'weather_code' => [0, 80, 3],
                ],
            ]),
        ]);

        $user = User::factory()->create([
            'latitude' => -7.681234,
            'longitude' => 110.362345,
            'location_updated_at' => now(),
        ]);

        $service = app(WeatherService::class);
        $hasil = $service->perbarui($user);
        $ulang = $service->perbarui($user);

        expect($hasil)->not->toBeNull()
            ->and($hasil)->toHaveCount(3)
            ->and($ulang)->toHaveCount(3);

        $this->assertDatabaseCount('weather_daily', 3);

        $besok = WeatherDaily::query()->whereDate('tanggal', '2026-12-14')->firstOrFail();

        expect($besok->latitude)->toBe(-7.68)
            ->and($besok->longitude)->toBe(110.36)
            ->and($besok->prob_hujan)->toBe(80)
            ->and($besok->curah_hujan)->toBe(12.5)
            ->and($besok->suhu_max)->toBe(29.5)
            ->and($besok->weather_code)->toBe(80);

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'api.open-meteo.com/v1/forecast')
                && $request['latitude'] === -7.68
                && $request['longitude'] === 110.36
                && $request['daily'] === 'precipitation_probability_max,precipitation_sum,temperature_2m_max,weather_code'
                && $request['timezone'] === 'Asia/Jakarta'
                && $request['forecast_days'] === 3;
        });
    }

    public function test_kegagalan_api_mengembalikan_null_tanpa_membuat_data(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response(['error' => 'server down'], 500),
        ]);

        $user = User::factory()->create([
            'latitude' => -7.68,
            'longitude' => 110.36,
            'location_updated_at' => now(),
        ]);

        $hasil = app(WeatherService::class)->perbarui($user);

        expect($hasil)->toBeNull();
        $this->assertDatabaseCount('weather_daily', 0);
    }
}
