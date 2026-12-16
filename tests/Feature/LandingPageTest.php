<?php

namespace Tests\Feature;

use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_at_the_homepage(): void
    {
        Menu::factory()->create([
            'nama' => 'Bebek Songkem Haji Ahmad',
            'harga' => 35000,
            'tag' => 'Paling dicari',
            'gambar' => 'images/menu-bebek-songkem.webp',
            'urutan' => 1,
        ]);

        Menu::factory()->create([
            'nama' => 'Bebek Bakar Madu',
            'harga' => 38000,
            'tag' => 'Manis smoky',
            'gambar' => 'images/menu-bebek-bakar-madu.webp',
            'urutan' => 2,
        ]);

        Menu::factory()->nonaktif()->create([
            'nama' => 'Menu Rahasia',
        ]);

        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertViewIs('landing')
            ->assertSee('Bebek Songkem')
            ->assertSee('Bebek Bakar Madu')
            ->assertSee('Rp 35.000')
            ->assertSee('Paling dicari')
            ->assertSee('images/menu-bebek-songkem.webp')
            ->assertSee('images/menu-bebek-bakar-madu.webp')
            ->assertDontSee('Menu Rahasia')
            ->assertSee('Jl. KHR. M. Abbas 2 No. 26')
            ->assertSee('Buduran, Sidoarjo')
            ->assertSee('Depan Pondok Putri Al Khoziny')
            ->assertSee('+6285707078955')
            ->assertSee(route('login'));
    }

    public function test_landing_page_is_also_available_at_its_original_url(): void
    {
        $this->get('/landing')
            ->assertOk()
            ->assertViewIs('landing');
    }

    public function test_landing_page_menampilkan_pesan_saat_belum_ada_menu_aktif(): void
    {
        Menu::factory()->nonaktif()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('Menu sedang diperbarui');
    }

    public function test_landing_page_tetap_tampil_saat_menu_diambil_dari_cache_database(): void
    {
        config(['cache.default' => 'database']);
        Cache::purge();

        Menu::factory()->create([
            'nama' => 'Bebek Songkem Haji Ahmad',
            'harga' => 35000,
            'urutan' => 1,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Bebek Songkem Haji Ahmad');

        $this->get('/')
            ->assertOk()
            ->assertSee('Bebek Songkem Haji Ahmad')
            ->assertSee('Rp 35.000');
    }
}
