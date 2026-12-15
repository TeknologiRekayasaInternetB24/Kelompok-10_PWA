<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockDaily;
use App\Models\User;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_laporan_harian_menghitung_omzet_dan_produk_terlaris(): void
    {
        Carbon::setTestNow('2026-12-13 12:00:00');
        Setting::factory()->create();

        $bebek = Product::factory()->create(['nama' => 'Bebek Sambal Ijo', 'harga' => 35000]);
        $es = Product::factory()->create(['nama' => 'Es Teh', 'harga' => 5000]);

        $order = Order::factory()->create([
            'tanggal' => '2026-12-13',
            'total' => 120000,
        ]);
        $order->items()->create(['product_id' => $bebek->getKey(), 'qty' => 3, 'harga' => 35000]);
        $order->items()->create(['product_id' => $es->getKey(), 'qty' => 2, 'harga' => 5000]);
        DB::table('orders')->where('id', $order->getKey())->update(['created_at' => '2026-12-13 19:15:00']);

        $orderKedua = Order::factory()->create([
            'tanggal' => '2026-12-13',
            'total' => 35000,
        ]);
        $orderKedua->items()->create(['product_id' => $bebek->getKey(), 'qty' => 1, 'harga' => 35000]);
        DB::table('orders')->where('id', $orderKedua->getKey())->update(['created_at' => '2026-12-13 19:45:00']);

        StockDaily::factory()->create([
            'tanggal' => '2026-12-13',
            'stok_awal' => 40,
            'terjual' => 32,
            'sisa' => 7,
            'terbuang' => 1,
            'jam_habis' => '20:30',
        ]);

        $hasil = app(ReportService::class)->harian('2026-12-13');

        expect($hasil['omzet'])->toBe(155000)
            ->and($hasil['jumlah_order'])->toBe(2)
            ->and($hasil['rata_order'])->toBe(77500)
            ->and($hasil['produk_terlaris'])->toBe('Bebek Sambal Ijo')
            ->and($hasil['produk_terlaris_qty'])->toBe(4)
            ->and($hasil['stok_awal'])->toBe(40)
            ->and($hasil['terjual'])->toBe(32)
            ->and($hasil['sisa'])->toBe(7)
            ->and($hasil['terbuang'])->toBe(1)
            ->and($hasil['persen_terjual'])->toBe(80.0)
            ->and($hasil['jam_habis'])->toBe('20:30')
            ->and($hasil['jam_puncak'])->toBe('18:00–20:00')
            ->and($hasil['jumlah_puncak'])->toBe(2);
    }

    public function test_laporan_mingguan_membandingkan_dengan_minggu_lalu(): void
    {
        Carbon::setTestNow('2026-12-13 12:00:00');

        Order::factory()->create(['tanggal' => '2026-12-07', 'total' => 150000]);
        Order::factory()->create(['tanggal' => '2026-12-08', 'total' => 50000]);
        Order::factory()->create(['tanggal' => '2026-11-30', 'total' => 100000]);

        $hasil = app(ReportService::class)->mingguan('2026-12-07');

        expect($hasil['total'])->toBe(200000)
            ->and($hasil['total_minggu_lalu'])->toBe(100000)
            ->and($hasil['perubahan'])->toBe(100.0)
            ->and($hasil['hari_terbaik']['label'])->toBe('Senin')
            ->and($hasil['hari_terbaik']['omzet'])->toBe(150000)
            ->and($hasil['hari_terlemah']['omzet'])->toBe(0)
            ->and($hasil['chart']['current'])->toHaveCount(7)
            ->and($hasil['chart']['previous'])->toHaveCount(7);
    }

    public function test_preorder_dihitung_pada_tanggal_pengambilan(): void
    {
        Carbon::setTestNow('2026-12-13 12:00:00');

        Order::factory()->preorder('2026-12-14')->create([
            'tanggal' => '2026-12-13',
            'total' => 80000,
        ]);

        $service = app(ReportService::class);

        $tanggalAmbil = $service->harian('2026-12-14');
        $tanggalInput = $service->harian('2026-12-13');

        expect($tanggalAmbil['omzet'])->toBe(80000)
            ->and($tanggalAmbil['jumlah_order'])->toBe(1)
            ->and($tanggalInput['omzet'])->toBe(0)
            ->and($tanggalInput['jumlah_order'])->toBe(0);
    }

    public function test_tanggal_tanpa_data_tidak_menimbulkan_error(): void
    {
        Carbon::setTestNow('2026-12-13 12:00:00');
        Setting::factory()->create();

        $service = app(ReportService::class);

        $harian = $service->harian('2026-12-01');
        $mingguan = $service->mingguan('2026-11-02');

        expect($harian['omzet'])->toBe(0)
            ->and($harian['jumlah_order'])->toBe(0)
            ->and($harian['produk_terlaris'])->toBeNull()
            ->and($harian['stok_awal'])->toBe(0)
            ->and($harian['persen_terjual'])->toBe(0.0)
            ->and($mingguan['total'])->toBe(0)
            ->and($mingguan['perubahan'])->toBeNull()
            ->and($mingguan['hari_terbaik'])->toBeNull()
            ->and($mingguan['rata_sisa'])->toBe(0.0);
    }

    public function test_halaman_laporan_dapat_dibuka_termasuk_tanggal_tidak_valid(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/laporan?tab=mingguan&mulai=2026-12-07')
            ->assertOk()
            ->assertSee('Laporan Mingguan');

        $this->actingAs($user)
            ->get('/laporan?tab=harian&tanggal=bukan-tanggal')
            ->assertOk();
    }

    public function test_laporan_dapat_diekspor_sebagai_csv(): void
    {
        $user = User::factory()->create();

        $harian = $this->actingAs($user)
            ->get('/laporan/ekspor?tab=harian&tanggal=2026-12-13')
            ->assertOk();

        expect($harian->streamedContent())->toContain('Laporan Harian');

        $mingguan = $this->actingAs($user)
            ->get('/laporan/ekspor?tab=mingguan&mulai=2026-12-07')
            ->assertOk();

        expect($mingguan->streamedContent())->toContain('Tanggal,Hari,Omzet');
    }
}
