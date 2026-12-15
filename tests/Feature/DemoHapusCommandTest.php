<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\StockDaily;

it('hanya menghapus order dan stok yang ditandai demo', function (): void {
    $bebek = Product::factory()->create();

    $demoOrder = Order::factory()->demo()->create(['tanggal' => '2026-12-01']);
    $demoItem = $demoOrder->items()->create([
        'product_id' => $bebek->getKey(),
        'qty' => 4,
        'harga' => $bebek->harga,
    ]);

    $realOrder = Order::factory()->create(['tanggal' => '2026-12-02']);
    $realItem = $realOrder->items()->create([
        'product_id' => $bebek->getKey(),
        'qty' => 4,
        'harga' => $bebek->harga,
    ]);

    $demoStock = StockDaily::factory()->create([
        'tanggal' => '2026-12-01',
        'is_demo' => true,
    ]);
    $realStock = StockDaily::factory()->create([
        'tanggal' => '2026-12-02',
        'is_demo' => false,
    ]);

    $this->artisan('demo:hapus')->assertSuccessful();

    expect(Order::query()->whereKey($demoOrder->getKey())->exists())->toBeFalse()
        ->and(Order::query()->whereKey($realOrder->getKey())->exists())->toBeTrue()
        ->and($demoItem->fresh())->toBeNull()
        ->and($realItem->fresh())->not->toBeNull()
        ->and(StockDaily::query()->whereKey($demoStock->getKey())->exists())->toBeFalse()
        ->and(StockDaily::query()->whereKey($realStock->getKey())->exists())->toBeTrue();
});
