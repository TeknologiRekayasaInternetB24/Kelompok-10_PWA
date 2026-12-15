<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockDaily;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_total_dan_harga_item_selalu_dihitung_server_dari_produk(): void
    {
        $user = User::factory()->create();
        $bebek = Product::factory()->create([
            'nama' => 'Bebek Goreng Original',
            'harga' => 35000,
            'porsi_per_ekor' => 4,
            'is_forecasted' => true,
        ]);

        $this->actingAs($user)
            ->post('/order', [
                'tanggal' => '2026-12-10',
                'tipe' => OrderType::DineIn->value,
                'metode_bayar' => 'Tunai',
                'pelanggan' => 'Ibu Sari',
                'items' => [
                    ['product_id' => $bebek->getKey(), 'qty' => 2, 'harga' => 1000],
                ],
            ])
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('sukses');

        $order = Order::query()->firstOrFail();

        expect($order->total)->toBe(70000)
            ->and($order->items()->firstOrFail()->harga)->toBe(35000);
    }

    public function test_preorder_dihitung_pada_tanggal_pengambilan_bukan_tanggal_input(): void
    {
        $user = User::factory()->create();
        $bebek = Product::factory()->create([
            'harga' => 35000,
            'porsi_per_ekor' => 4,
            'is_forecasted' => true,
        ]);

        $stok = StockDaily::factory()->create([
            'tanggal' => '2026-12-11',
            'stok_awal' => 10,
            'terjual' => 0,
            'sisa' => 10,
        ]);

        $this->actingAs($user)
            ->post('/order', [
                'tanggal' => '2026-12-10',
                'tipe' => OrderType::Takeaway->value,
                'metode_bayar' => 'QRIS',
                'pelanggan' => 'Mas Yoga',
                'is_preorder' => '1',
                'tanggal_pengambilan' => '2026-12-11',
                'items' => [
                    ['product_id' => $bebek->getKey(), 'qty' => 8],
                ],
            ])
            ->assertRedirect(route('orders.index'));

        $order = Order::query()->firstOrFail();

        expect($order->is_preorder)->toBeTrue()
            ->and($order->tanggal_efektif->toDateString())->toBe('2026-12-11');

        $stok->refresh();

        expect($stok->terjual)->toBe(2)
            ->and($stok->sisa)->toBe(8);
    }

    public function test_mengubah_tanggal_order_menghitung_ulang_stok_tanggal_lama_dan_baru(): void
    {
        $user = User::factory()->create();
        $bebek = Product::factory()->create([
            'harga' => 35000,
            'porsi_per_ekor' => 4,
            'is_forecasted' => true,
        ]);

        $stokLama = StockDaily::factory()->create([
            'tanggal' => '2026-12-09',
            'stok_awal' => 10,
            'terjual' => 0,
            'sisa' => 10,
        ]);
        $stokBaru = StockDaily::factory()->create([
            'tanggal' => '2026-12-10',
            'stok_awal' => 10,
            'terjual' => 0,
            'sisa' => 10,
        ]);

        $order = Order::factory()->create(['tanggal' => '2026-12-09']);
        $order->items()->create([
            'product_id' => $bebek->getKey(),
            'qty' => 4,
            'harga' => $bebek->harga,
        ]);

        app(StockService::class)->hitungUlang('2026-12-09');

        expect($stokLama->refresh()->terjual)->toBe(1);

        $this->actingAs($user)
            ->put('/order/'.$order->getKey(), [
                'tanggal' => '2026-12-10',
                'tipe' => OrderType::DineIn->value,
                'metode_bayar' => 'Tunai',
                'items' => [
                    ['product_id' => $bebek->getKey(), 'qty' => 4],
                ],
            ])
            ->assertRedirect(route('orders.index'));

        expect($stokLama->refresh()->terjual)->toBe(0)
            ->and($stokLama->sisa)->toBe(10)
            ->and($stokBaru->refresh()->terjual)->toBe(1)
            ->and($stokBaru->sisa)->toBe(9);
    }

    public function test_menghapus_order_menghitung_ulang_stok(): void
    {
        $user = User::factory()->create();
        $bebek = Product::factory()->create([
            'harga' => 35000,
            'porsi_per_ekor' => 4,
            'is_forecasted' => true,
        ]);
        $stok = StockDaily::factory()->create([
            'tanggal' => '2026-12-10',
            'stok_awal' => 10,
            'terjual' => 0,
            'sisa' => 10,
        ]);

        $order = Order::factory()->create(['tanggal' => '2026-12-10']);
        $order->items()->create([
            'product_id' => $bebek->getKey(),
            'qty' => 8,
            'harga' => $bebek->harga,
        ]);
        app(StockService::class)->hitungUlang('2026-12-10');

        expect($stok->refresh()->terjual)->toBe(2);

        $this->actingAs($user)
            ->delete('/order/'.$order->getKey())
            ->assertRedirect(route('orders.index'));

        expect(Order::query()->count())->toBe(0)
            ->and($stok->refresh()->terjual)->toBe(0)
            ->and($stok->sisa)->toBe(10);
    }

    public function test_tamu_tidak_bisa_menambah_order(): void
    {
        $this->post('/order', [])->assertRedirect('/login');

        expect(Order::query()->count())->toBe(0);
    }
}
