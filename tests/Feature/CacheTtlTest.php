<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockDaily;
use App\Models\User;
use App\Services\CacheVersionService;
use App\Services\DashboardService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CacheTtlTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_menu_landing_di_cache_dan_kedaluwarsa_setelah_ttl(): void
    {
        config()->set('catat_bebek.cache.landing_menu', 60);

        $menu = Menu::factory()->create(['nama' => 'Menu Awal']);

        $this->get('/')->assertSee('Menu Awal');

        DB::table('menus')->where('id', $menu->getKey())
            ->update(['nama' => 'Menu Setelah TTL']);

        $this->get('/')
            ->assertSee('Menu Awal')
            ->assertDontSee('Menu Setelah TTL');

        $this->travel(61)->seconds();

        $this->get('/')
            ->assertSee('Menu Setelah TTL')
            ->assertDontSee('Menu Awal');
    }

    public function test_perubahan_menu_langsung_membersihkan_cache_landing(): void
    {
        config()->set('catat_bebek.cache.landing_menu', 300);

        $menu = Menu::factory()->create(['nama' => 'Menu Lama']);

        $this->get('/')->assertSee('Menu Lama');

        $menu->update(['nama' => 'Menu Baru']);

        $this->get('/')
            ->assertSee('Menu Baru')
            ->assertDontSee('Menu Lama');
    }

    public function test_ringkasan_dashboard_di_cache_dan_kedaluwarsa_setelah_ttl(): void
    {
        config()->set('catat_bebek.cache.dashboard', 60);

        $service = app(DashboardService::class);

        expect($service->ringkasan()['omzet_hari_ini'])->toBe(0);

        DB::table('orders')->insert([
            'tanggal' => today()->toDateString(),
            'tipe' => 'dine_in',
            'pelanggan' => null,
            'metode_bayar' => 'Tunai',
            'total' => 50000,
            'sumber' => 'manual',
            'upload_id' => null,
            'is_preorder' => false,
            'tanggal_pengambilan' => null,
            'is_demo' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        expect($service->ringkasan()['omzet_hari_ini'])->toBe(0);

        $this->travel(61)->seconds();

        expect($service->ringkasan()['omzet_hari_ini'])->toBe(50000);
    }

    public function test_laporan_langsung_diperbarui_saat_order_baru_dibuat(): void
    {
        $service = app(ReportService::class);
        $tanggal = today()->toDateString();

        expect($service->harian($tanggal)['omzet'])->toBe(0);

        Order::factory()->create([
            'tanggal' => $tanggal,
            'total' => 75000,
        ]);

        expect($service->harian($tanggal)['omzet'])->toBe(75000);
    }

    public function test_laporan_mingguan_di_cache_dan_kedaluwarsa_setelah_ttl(): void
    {
        config()->set('catat_bebek.cache.report_mingguan', 5);
        $ttl = (int) config('catat_bebek.cache.report_mingguan');

        $mulai = today()->toDateString();

        $order = Order::factory()->create([
            'tanggal' => $mulai,
            'total' => 25000,
        ]);

        $service = app(ReportService::class);

        expect($service->mingguan($mulai)['total'])->toBe(25000);

        DB::table('orders')
            ->where('id', $order->getKey())
            ->update(['total' => 50000]);

        expect($service->mingguan($mulai)['total'])->toBe(25000);

        $this->travel($ttl + 1)->seconds();

        expect($service->mingguan($mulai)['total'])->toBe(50000);
    }

    public function test_product_stock_daily_dan_setting_menaikkan_versi_cache(): void
    {
        Cache::flush();

        $cache = app(CacheVersionService::class);

        $models = [
            Product::factory(),
            StockDaily::factory(),
            Setting::factory(),
        ];

        foreach ($models as $factory) {
            $dashboardAwal = $cache->version('dashboard');
            $reportAwal = $cache->version('report');

            $model = $factory->create();

            expect($cache->version('dashboard'))->toBe($dashboardAwal + 1)
                ->and($cache->version('report'))->toBe($reportAwal + 1);

            $dashboardSebelumUpdate = $cache->version('dashboard');
            $reportSebelumUpdate = $cache->version('report');

            $model->save();

            expect($cache->version('dashboard'))->toBe($dashboardSebelumUpdate + 1)
                ->and($cache->version('report'))->toBe($reportSebelumUpdate + 1);
        }
    }

    public function test_dashboard_tetap_tampil_saat_ringkasan_diambil_dari_cache_database(): void
    {
        config(['cache.default' => 'database']);
        Cache::purge();

        $user = User::factory()->create();

        Order::factory()->create(['total' => 50000]);
        Order::factory()->preorder()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp50.000');

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp50.000');
    }
}
