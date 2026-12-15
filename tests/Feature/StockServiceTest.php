<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\StockDaily;
use App\Services\StockService;
use Carbon\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('menghitung terjual dan sisa dari order pada tanggal efektif', function (): void {
    $bebek = Product::factory()->create([
        'nama' => 'Bebek Goreng',
        'porsi_per_ekor' => 4,
        'is_forecasted' => true,
    ]);
    $nasi = Product::factory()->bukanPrediksi()->create([
        'nama' => 'Nasi',
    ]);

    $order = Order::factory()->create([
        'tanggal' => '2026-12-10',
    ]);
    $order->items()->createMany([
        ['product_id' => $bebek->getKey(), 'qty' => 8, 'harga' => $bebek->harga],
        ['product_id' => $nasi->getKey(), 'qty' => 2, 'harga' => $nasi->harga],
    ]);

    StockDaily::factory()->create([
        'tanggal' => '2026-12-10',
        'stok_awal' => 10,
    ]);

    $stock = app(StockService::class)->hitungUlang('2026-12-10');

    expect($stock)
        ->not->toBeNull()
        ->terjual->toBe(2)
        ->sisa->toBe(8)
        ->jam_habis->toBeNull();
});

it('mengurangi terjual setelah order dihapus', function (): void {
    $bebek = Product::factory()->create([
        'porsi_per_ekor' => 4,
        'is_forecasted' => true,
    ]);

    $order = Order::factory()->create([
        'tanggal' => '2026-12-10',
    ]);
    $order->items()->create([
        'product_id' => $bebek->getKey(),
        'qty' => 4,
        'harga' => $bebek->harga,
    ]);

    StockDaily::factory()->create([
        'tanggal' => '2026-12-10',
        'stok_awal' => 10,
    ]);

    $service = app(StockService::class);

    expect($service->hitungUlang('2026-12-10')->terjual)->toBe(1);

    $order->delete();

    $stock = $service->hitungUlang('2026-12-10');

    expect($stock)
        ->not->toBeNull()
        ->terjual->toBe(0)
        ->sisa->toBe(10)
        ->jam_habis->toBeNull();
});

it('menghitung pre-order pada tanggal pengambilan, bukan tanggal input', function (): void {
    $bebek = Product::factory()->create([
        'porsi_per_ekor' => 4,
        'is_forecasted' => true,
    ]);

    $order = Order::factory()->preorder('2026-12-11')->create([
        'tanggal' => '2026-12-10',
    ]);
    $order->items()->create([
        'product_id' => $bebek->getKey(),
        'qty' => 4,
        'harga' => $bebek->harga,
    ]);

    StockDaily::factory()->create(['tanggal' => '2026-12-10', 'stok_awal' => 5]);
    StockDaily::factory()->create(['tanggal' => '2026-12-11', 'stok_awal' => 5]);

    $service = app(StockService::class);

    expect($service->hitungUlang('2026-12-10')->terjual)->toBe(0)
        ->and($service->hitungUlang('2026-12-11')->terjual)->toBe(1);
});

it('mengisi jam habis ketika sisa stok nol', function (): void {
    $bebek = Product::factory()->create([
        'porsi_per_ekor' => 4,
        'is_forecasted' => true,
    ]);

    Carbon::setTestNow('2026-12-10 18:00:00');
    $orderPertama = Order::factory()->create(['tanggal' => '2026-12-10']);
    $orderPertama->items()->create([
        'product_id' => $bebek->getKey(),
        'qty' => 4,
        'harga' => $bebek->harga,
    ]);

    Carbon::setTestNow('2026-12-10 19:00:00');
    $orderKedua = Order::factory()->create(['tanggal' => '2026-12-10']);
    $orderKedua->items()->create([
        'product_id' => $bebek->getKey(),
        'qty' => 4,
        'harga' => $bebek->harga,
    ]);

    StockDaily::factory()->create([
        'tanggal' => '2026-12-10',
        'stok_awal' => 2,
    ]);

    $stock = app(StockService::class)->hitungUlang('2026-12-10');

    expect($stock)
        ->not->toBeNull()
        ->terjual->toBe(2)
        ->sisa->toBe(0)
        ->jam_habis->toBe('19:00');
});

it('membuat baris stok baru jika hanya stok awal yang diberikan', function (): void {
    $stock = app(StockService::class)->hitungUlang('2026-12-12', 7);

    expect($stock)
        ->not->toBeNull()
        ->stok_awal->toBe(7)
        ->terjual->toBe(0)
        ->sisa->toBe(7);
});
