<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockDaily;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_menyimpan_stok_menghitung_ulang_terjual_dari_order(): void
    {
        $user = User::factory()->create();
        $bebek = Product::factory()->create([
            'porsi_per_ekor' => 4,
            'is_forecasted' => true,
        ]);
        $nasi = Product::factory()->bukanPrediksi()->create();

        $order = Order::factory()->create(['tanggal' => '2026-12-10']);
        $order->items()->createMany([
            ['product_id' => $bebek->getKey(), 'qty' => 8, 'harga' => $bebek->harga],
            ['product_id' => $nasi->getKey(), 'qty' => 4, 'harga' => $nasi->harga],
        ]);

        $this->actingAs($user)
            ->post('/stok', [
                'tanggal' => '2026-12-10',
                'stok_awal' => 10,
                'terbuang' => 1,
                'alasan_terbuang' => 'Gosong saat penggorengan',
            ])
            ->assertRedirect(route('stok.index'))
            ->assertSessionHas('sukses');

        $stok = StockDaily::query()->whereDate('tanggal', '2026-12-10')->firstOrFail();

        expect($stok->stok_awal)->toBe(10)
            ->and($stok->terjual)->toBe(2)
            ->and($stok->sisa)->toBe(7)
            ->and($stok->terbuang)->toBe(1)
            ->and($stok->alasan_terbuang)->toBe('Gosong saat penggorengan');
    }

    public function test_alasan_terbuang_wajib_diisi_jika_ada_bebek_terbuang(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/stok')
            ->post('/stok', [
                'tanggal' => '2026-12-10',
                'stok_awal' => 10,
                'terbuang' => 2,
            ])
            ->assertRedirect('/stok')
            ->assertSessionHasErrors('alasan_terbuang');

        expect(StockDaily::query()->count())->toBe(0);
    }

    public function test_menyimpan_stok_tanggal_sama_dua_kali_memperbarui_baris_yang_sama(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/stok', [
                'tanggal' => '2026-12-10',
                'stok_awal' => 10,
                'terbuang' => 0,
            ])
            ->assertRedirect(route('stok.index'));

        $this->actingAs($user)
            ->post('/stok', [
                'tanggal' => '2026-12-10',
                'stok_awal' => 15,
                'terbuang' => 2,
                'alasan_terbuang' => 'Sisa tidak terjual',
            ])
            ->assertRedirect(route('stok.index'));

        $stok = StockDaily::query()->whereDate('tanggal', '2026-12-10')->get();

        expect($stok)->toHaveCount(1)
            ->and($stok->first()->stok_awal)->toBe(15)
            ->and($stok->first()->terbuang)->toBe(2);
    }

    public function test_stok_menipis_ketika_sisa_dua_puluh_persen_atau_kurang(): void
    {
        $stok = StockDaily::factory()->create([
            'tanggal' => '2026-12-10',
            'stok_awal' => 10,
            'terjual' => 8,
            'sisa' => 2,
            'terbuang' => 0,
        ]);

        expect($stok->persentase_sisa)->toBe(20.0)
            ->and($stok->stokMenipis())->toBeTrue();
    }
}
