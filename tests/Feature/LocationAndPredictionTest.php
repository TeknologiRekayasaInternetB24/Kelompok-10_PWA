<?php

namespace Tests\Feature;

use App\Models\Forecast;
use App\Models\Setting;
use App\Models\User;
use App\Models\WeatherDaily;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocationAndPredictionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_tamu_tidak_bisa_menyimpan_lokasi(): void
    {
        $this->post('/lokasi', [
            'latitude' => -7.68,
            'longitude' => 110.36,
        ])->assertRedirect('/login');
    }

    public function test_koordinat_lokasi_divalidasi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/dashboard')
            ->post('/lokasi', [
                'latitude' => 100,
                'longitude' => 200,
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors(['latitude', 'longitude']);

        expect($user->refresh()->latitude)->toBeNull();
    }

    public function test_admin_dapat_menyimpan_lokasi_gps(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'daily' => [
                    'time' => [
                        today()->toDateString(),
                        today()->addDay()->toDateString(),
                        today()->addDays(2)->toDateString(),
                    ],
                    'precipitation_probability_max' => [10, 80, 20],
                    'precipitation_sum' => [0, 12.5, 1.2],
                    'temperature_2m_max' => [30.1, 29.5, 31.0],
                    'weather_code' => [0, 80, 3],
                ],
            ]),
        ]);

        $user = User::factory()->create();

        Setting::factory()->create(['mode_risiko' => 'hemat']);

        $this->actingAs($user)
            ->post('/lokasi', [
                'latitude' => -7.681234,
                'longitude' => 110.362345,
                'location_name' => 'Lokasi GPS',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $user->refresh();

        expect($user->latitude)->toBe(-7.681234)
            ->and($user->longitude)->toBe(110.362345)
            ->and($user->location_name)->toBe('Lokasi GPS')
            ->and($user->location_updated_at)->not->toBeNull();

        $cuaca = WeatherDaily::query()
            ->whereDate('tanggal', today()->addDay()->toDateString())
            ->firstOrFail();

        expect($cuaca->latitude)->toBe(-7.68)
            ->and($cuaca->longitude)->toBe(110.36)
            ->and($cuaca->suhu_max)->toBe(29.5)
            ->and($cuaca->prob_hujan)->toBe(80);

        $forecast = Forecast::query()
            ->whereDate('tanggal_target', today()->addDay()->toDateString())
            ->firstOrFail();

        expect((float) $forecast->faktor['cuaca'])->toBe(0.85)
            ->and(implode(' ', $forecast->alasan))->toContain('Hujan 80%');
    }

    public function test_mode_risiko_dapat_diubah_dari_halaman_prediksi(): void
    {
        Carbon::setTestNow('2026-12-13 12:00:00');

        $user = User::factory()->create();
        Setting::factory()->create(['mode_risiko' => 'seimbang']);

        $this->actingAs($user)
            ->post('/prediksi/mode', ['mode_risiko' => 'aman'])
            ->assertRedirect(route('prediksi.index'))
            ->assertSessionHas('sukses');

        expect(Setting::query()->firstOrFail()->mode_risiko->value)->toBe('aman');

        $forecast = Forecast::query()->whereDate('tanggal_target', '2026-12-14')->firstOrFail();

        expect($forecast->mode->value)->toBe('aman');
    }

    public function test_admin_dapat_mengubah_jumlah_final_dimasak(): void
    {
        $user = User::factory()->create();
        $forecast = Forecast::factory()->create([
            'tanggal_target' => '2026-12-14',
            'prediksi' => 44,
        ]);

        $this->actingAs($user)
            ->put('/prediksi/'.$forecast->getKey().'/angka-final', [
                'jumlah_final_dimasak' => 50,
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        expect($forecast->refresh()->jumlah_final_dimasak)->toBe(50)
            ->and($forecast->prediksi_final)->toBe(50);
    }

    public function test_halaman_dashboard_dan_prediksi_dapat_dibuka(): void
    {
        Carbon::setTestNow('2026-12-13 12:00:00');

        $user = User::factory()->create();
        Setting::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Rekomendasi masak besok');

        $this->actingAs($user)
            ->get('/prediksi')
            ->assertOk()
            ->assertSee('Prediksi Masak');
    }
}
