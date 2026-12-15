<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Services\DashboardService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        DB::table('menus')->where('id', $menu->getKey())->update(['nama' => 'Menu Setelah TTL']);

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
}
