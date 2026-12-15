<?php

namespace Tests\Feature;

use App\Models\Forecast;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockDaily;
use App\Models\WeatherDaily;
use App\Services\ForecastService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForecastServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_formula_prediksi_menggabungkan_baseline_cuaca_preorder_koreksi_dan_buffer(): void
    {
        Carbon::setTestNow('2026-12-13 12:00:00');

        Setting::factory()->create(['mode_risiko' => 'seimbang']);

        $target = Carbon::parse('2026-12-14');

        // 28 hari data, termasuk empat hari Senin sebelumnya, masing-masing 40 ekor.
        for ($i = 1; $i <= 28; $i++) {
            StockDaily::factory()->create([
                'tanggal' => $target->copy()->subDays($i)->toDateString(),
                'stok_awal' => 40,
                'terjual' => 40,
                'sisa' => 0,
                'jam_habis' => $i === 7 ? '18:30' : null,
            ]);
        }

        WeatherDaily::factory()->create([
            'tanggal' => $target->toDateString(),
            'latitude' => -7.68,
            'longitude' => 110.36,
            'prob_hujan' => 80,
            'curah_hujan' => 2,
            'weather_code' => 61,
        ]);

        $bebek = Product::factory()->create([
            'porsi_per_ekor' => 1,
            'is_forecasted' => true,
        ]);

        $order = Order::factory()->preorder($target->toDateString())->create([
            'tanggal' => '2026-12-13',
        ]);
        $order->items()->create([
            'product_id' => $bebek->getKey(),
            'qty' => 3,
            'harga' => $bebek->harga,
        ]);

        $forecast = app(ForecastService::class)->buat($target);

        expect($forecast->prediksi)->toBe(44)
            ->and($forecast->rentang_min)->toBe(40)
            ->and($forecast->rentang_max)->toBe(48)
            ->and($forecast->faktor['baseline'])->toEqual(40)
            ->and($forecast->faktor['cuaca'])->toBe(0.85)
            ->and($forecast->faktor['preorder'])->toBe(3)
            ->and($forecast->faktor['koreksi_tersensor'])->toBe(5)
            ->and($forecast->faktor['buffer'])->toBe(2)
            ->and($forecast->mode->value)->toBe('seimbang')
            ->and($forecast->prediksi_awal)->toBeFalse();
    }

    public function test_tanpa_cuaca_prediksi_tetap_dihitung_dan_alasan_menjelaskan(): void
    {
        Carbon::setTestNow('2026-12-13 12:00:00');

        Setting::factory()->create(['mode_risiko' => 'hemat']);

        $target = Carbon::parse('2026-12-14');

        for ($i = 1; $i <= 14; $i++) {
            StockDaily::factory()->create([
                'tanggal' => $target->copy()->subDays($i)->toDateString(),
                'stok_awal' => 20,
                'terjual' => 20,
                'sisa' => 0,
                'jam_habis' => null,
            ]);
        }

        $forecast = app(ForecastService::class)->buat($target);

        expect((float) $forecast->faktor['cuaca'])->toBe(1.0)
            ->and($forecast->faktor['buffer'])->toBe(0)
            ->and(implode(' ', $forecast->alasan))->toContain('Cuaca belum tersedia');
    }

    public function test_prediksi_tanggal_sama_diperbarui_bukan_diduplikasi(): void
    {
        Carbon::setTestNow('2026-12-13 12:00:00');

        Setting::factory()->create(['mode_risiko' => 'hemat']);

        StockDaily::factory()->create([
            'tanggal' => '2026-12-06',
            'stok_awal' => 20,
            'terjual' => 20,
            'sisa' => 0,
        ]);

        $service = app(ForecastService::class);

        $pertama = $service->buat('2026-12-14');
        $kedua = $service->buat('2026-12-14');

        expect(Forecast::query()->count())->toBe(1)
            ->and($kedua->getKey())->toBe($pertama->getKey())
            ->and($kedua->tanggal_target->toDateString())->toBe('2026-12-14');
    }

    public function test_aktual_terjual_diperbarui_dari_stok_harian(): void
    {
        Carbon::setTestNow('2026-12-13 12:00:00');

        $forecast = Forecast::factory()->create([
            'tanggal_target' => '2026-12-12',
            'aktual_terjual' => null,
        ]);

        StockDaily::factory()->create([
            'tanggal' => '2026-12-12',
            'stok_awal' => 40,
            'terjual' => 36,
            'sisa' => 4,
        ]);

        $jumlah = app(ForecastService::class)->perbaruiAktual('2026-12-12');

        expect($jumlah)->toBe(1)
            ->and($forecast->refresh()->aktual_terjual)->toBe(36);
    }
}
