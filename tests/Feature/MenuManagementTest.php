<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_menambah_menu_yang_langsung_tampil_di_landing_page(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/menu', [
                'nama' => 'Bebek Bumbu Hitam',
                'harga' => 39000,
                'tag' => 'Menu baru',
                'urutan' => 4,
                'is_active' => '1',
                'gambar' => UploadedFile::fake()->image('bebek-bumbu-hitam.jpg', 800, 800),
            ])
            ->assertRedirect(route('menus.index'))
            ->assertSessionHas('sukses');

        $menu = Menu::query()->firstOrFail();

        expect($menu->nama)->toBe('Bebek Bumbu Hitam')
            ->and($menu->harga)->toBe(39000)
            ->and($menu->tag)->toBe('Menu baru')
            ->and($menu->urutan)->toBe(4)
            ->and($menu->is_active)->toBeTrue()
            ->and($menu->gambar)->toStartWith('menus/');

        Storage::disk('public')->assertExists($menu->gambar);

        $this->get('/')
            ->assertOk()
            ->assertSee('Bebek Bumbu Hitam')
            ->assertSee('Rp 39.000')
            ->assertSee('Menu baru');
    }

    public function test_menu_dapat_disembunyikan_dan_ditampilkan_kembali(): void
    {
        $user = User::factory()->create();
        $menu = Menu::factory()->create(['nama' => 'Bebek Spesial']);

        $this->actingAs($user)
            ->patch('/menu/'.$menu->getKey().'/status')
            ->assertRedirect(route('menus.index'))
            ->assertSessionHas('sukses');

        expect($menu->refresh()->is_active)->toBeFalse();
        $this->get('/')->assertDontSee('Bebek Spesial');

        $this->actingAs($user)
            ->patch('/menu/'.$menu->getKey().'/status')
            ->assertRedirect(route('menus.index'));

        expect($menu->refresh()->is_active)->toBeTrue();
        $this->get('/')->assertSee('Bebek Spesial');
    }

    public function test_menu_dapat_diubah_dan_foto_lama_diganti(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('menus/foto-lama.jpg', 'foto lama');

        $user = User::factory()->create();
        $menu = Menu::factory()->create([
            'nama' => 'Bebek Original',
            'harga' => 35000,
            'gambar' => 'menus/foto-lama.jpg',
        ]);

        $this->actingAs($user)
            ->put('/menu/'.$menu->getKey(), [
                'nama' => 'Bebek Original Spesial',
                'harga' => 40000,
                'tag' => 'Favorit',
                'urutan' => 2,
                'is_active' => '1',
                'gambar' => UploadedFile::fake()->image('foto-baru.webp', 800, 800),
            ])
            ->assertRedirect(route('menus.index'))
            ->assertSessionHas('sukses');

        $menu->refresh();

        expect($menu->nama)->toBe('Bebek Original Spesial')
            ->and($menu->harga)->toBe(40000)
            ->and($menu->tag)->toBe('Favorit')
            ->and($menu->urutan)->toBe(2)
            ->and($menu->is_active)->toBeTrue()
            ->and($menu->gambar)->not->toBe('menus/foto-lama.jpg');

        Storage::disk('public')->assertMissing('menus/foto-lama.jpg');
        Storage::disk('public')->assertExists($menu->gambar);
    }

    public function test_menu_dapat_dihapus_dan_foto_unggahannya_ikut_dihapus(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('menus/foto-hapus.jpg', 'foto');

        $user = User::factory()->create();
        $menu = Menu::factory()->create([
            'nama' => 'Menu Sementara',
            'gambar' => 'menus/foto-hapus.jpg',
        ]);

        $this->actingAs($user)
            ->delete('/menu/'.$menu->getKey())
            ->assertRedirect(route('menus.index'))
            ->assertSessionHas('sukses');

        expect(Menu::query()->whereKey($menu->getKey())->exists())->toBeFalse();
        Storage::disk('public')->assertMissing('menus/foto-hapus.jpg');
    }

    public function test_data_menu_baru_divalidasi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/menu')
            ->post('/menu', [
                'nama' => '',
                'harga' => 500,
                'urutan' => 0,
                'gambar' => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect('/menu')
            ->assertSessionHasErrors(['nama', 'harga', 'urutan', 'gambar']);

        expect(Menu::query()->count())->toBe(0);
    }

    public function test_nama_menu_tidak_boleh_dobel(): void
    {
        $user = User::factory()->create();
        Menu::factory()->create(['nama' => 'Bebek Madu']);

        $this->actingAs($user)
            ->from('/menu')
            ->post('/menu', [
                'nama' => 'Bebek Madu',
                'harga' => 38000,
                'urutan' => 1,
            ])
            ->assertRedirect('/menu')
            ->assertSessionHasErrors('nama');

        expect(Menu::query()->count())->toBe(1);
    }
}
