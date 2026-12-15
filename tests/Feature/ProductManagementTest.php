<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_produk_yang_sudah_dipakai_order_tidak_bisa_dihapus(): void
    {
        $user = User::factory()->create();
        $produk = Product::factory()->create(['nama' => 'Bebek Goreng Original']);

        $order = Order::factory()->create();
        $order->items()->create([
            'product_id' => $produk->getKey(),
            'qty' => 1,
            'harga' => $produk->harga,
        ]);

        $this->actingAs($user)
            ->delete('/produk/'.$produk->getKey())
            ->assertRedirect(route('pengaturan.index'))
            ->assertSessionHas('gagal');

        expect(Product::query()->whereKey($produk->getKey())->exists())->toBeTrue();
    }

    public function test_produk_yang_belum_dipakai_bisa_dihapus(): void
    {
        $user = User::factory()->create();
        $produk = Product::factory()->create(['nama' => 'Menu Baru']);

        $this->actingAs($user)
            ->delete('/produk/'.$produk->getKey())
            ->assertRedirect(route('pengaturan.index'))
            ->assertSessionHas('sukses');

        expect(Product::query()->whereKey($produk->getKey())->exists())->toBeFalse();
    }

    public function test_produk_baru_dan_perubahannya_divalidasi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/produk', [
                'nama' => 'Bebek Bumbu Hitam',
                'harga' => 38000,
                'satuan' => 'porsi',
                'porsi_per_ekor' => 4,
                'is_forecasted' => '1',
            ])
            ->assertRedirect(route('pengaturan.index'))
            ->assertSessionHas('sukses');

        $produk = Product::query()->where('nama', 'Bebek Bumbu Hitam')->firstOrFail();

        expect($produk->harga)->toBe(38000)
            ->and($produk->is_forecasted)->toBeTrue();

        $this->actingAs($user)
            ->put('/produk/'.$produk->getKey(), [
                'nama' => 'Bebek Bumbu Hitam',
                'harga' => 39000,
                'satuan' => 'porsi',
                'porsi_per_ekor' => 4,
            ])
            ->assertRedirect(route('pengaturan.index'));

        expect($produk->refresh()->harga)->toBe(39000)
            ->and($produk->is_forecasted)->toBeFalse();
    }

    public function test_produk_dengan_harga_tidak_valid_ditolak(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/pengaturan')
            ->post('/produk', [
                'nama' => 'Produk Murah',
                'harga' => 500,
                'satuan' => 'porsi',
                'porsi_per_ekor' => 4,
            ])
            ->assertRedirect('/pengaturan')
            ->assertSessionHasErrors('harga');

        expect(Product::query()->count())->toBe(0);
    }
}
