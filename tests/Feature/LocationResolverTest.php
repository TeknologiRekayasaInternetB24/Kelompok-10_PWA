<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\LocationResolver;

beforeEach(function (): void {
    config()->set('catat_bebek.usaha.latitude', null);
    config()->set('catat_bebek.usaha.longitude', null);
    config()->set('catat_bebek.usaha.location_name', null);
});

it('memakai koordinat GPS browser yang masih segar', function (): void {
    $user = User::factory()->create([
        'latitude' => -7.75,
        'longitude' => 110.38,
        'location_name' => 'Rumah admin',
        'location_updated_at' => now()->subHour(),
    ]);

    Setting::factory()->create([
        'latitude' => -7.68,
        'longitude' => 110.36,
        'location_name' => 'Warung',
    ]);

    config()->set('catat_bebek.usaha.latitude', -7.60);
    config()->set('catat_bebek.usaha.longitude', 110.40);

    $hasil = app(LocationResolver::class)->resolve($user);

    expect($hasil)
        ->not->toBeNull()
        ->and($hasil['latitude'])->toBe(-7.75)
        ->and($hasil['longitude'])->toBe(110.38)
        ->and($hasil['location_name'])->toBe('Rumah admin')
        ->and($hasil['sumber'])->toBe('gps_browser');
});

it('mengabaikan GPS browser yang sudah kedaluwarsa lebih dari 24 jam', function (): void {
    $user = User::factory()->create([
        'latitude' => -7.75,
        'longitude' => 110.38,
        'location_name' => 'Rumah admin',
        'location_updated_at' => now()->subHours(25),
    ]);

    Setting::factory()->create([
        'latitude' => -7.68,
        'longitude' => 110.36,
        'location_name' => 'Warung',
    ]);

    $hasil = app(LocationResolver::class)->resolve($user);

    expect($hasil)
        ->not->toBeNull()
        ->and($hasil['latitude'])->toBe(-7.68)
        ->and($hasil['longitude'])->toBe(110.36)
        ->and($hasil['location_name'])->toBe('Warung')
        ->and($hasil['sumber'])->toBe('lokasi_warung');
});

it('mengabaikan GPS browser yang belum memiliki waktu pembaruan', function (): void {
    $user = User::factory()->create([
        'latitude' => -7.75,
        'longitude' => 110.38,
        'location_updated_at' => null,
    ]);

    Setting::factory()->create([
        'latitude' => -7.68,
        'longitude' => 110.36,
    ]);

    $hasil = app(LocationResolver::class)->resolve($user);

    expect($hasil)
        ->not->toBeNull()
        ->and($hasil['sumber'])->toBe('lokasi_warung');
});

it('memakai lokasi tetap warung jika GPS browser tidak ada', function (): void {
    $user = User::factory()->create();

    Setting::factory()->create([
        'latitude' => -7.70,
        'longitude' => 110.35,
        'location_name' => 'Lokasi warung',
    ]);

    config()->set('catat_bebek.usaha.latitude', -7.60);
    config()->set('catat_bebek.usaha.longitude', 110.40);

    $hasil = app(LocationResolver::class)->resolve($user);

    expect($hasil)
        ->not->toBeNull()
        ->and($hasil['latitude'])->toBe(-7.70)
        ->and($hasil['longitude'])->toBe(110.35)
        ->and($hasil['location_name'])->toBe('Lokasi warung')
        ->and($hasil['sumber'])->toBe('lokasi_warung');
});

it('memakai GPS admin terbaru saat dijalankan tanpa sesi login', function (): void {
    User::factory()->create([
        'latitude' => -7.75,
        'longitude' => 110.38,
        'location_name' => 'Rumah admin',
        'location_updated_at' => now()->subHour(),
    ]);

    Setting::factory()->create([
        'latitude' => -7.68,
        'longitude' => 110.36,
        'location_name' => 'Warung',
    ]);

    $hasil = app(LocationResolver::class)->resolve();

    expect($hasil)
        ->not->toBeNull()
        ->and($hasil['latitude'])->toBe(-7.75)
        ->and($hasil['longitude'])->toBe(110.38)
        ->and($hasil['sumber'])->toBe('gps_browser');
});

it('memakai koordinat config sebagai cadangan terakhir', function (): void {
    $user = User::factory()->create();

    Setting::factory()->create([
        'latitude' => null,
        'longitude' => null,
        'location_name' => null,
    ]);

    config()->set('catat_bebek.usaha.latitude', -7.60);
    config()->set('catat_bebek.usaha.longitude', 110.40);
    config()->set('catat_bebek.usaha.location_name', 'Cadangan');

    $hasil = app(LocationResolver::class)->resolve($user);

    expect($hasil)
        ->not->toBeNull()
        ->and($hasil['latitude'])->toBe(-7.60)
        ->and($hasil['longitude'])->toBe(110.40)
        ->and($hasil['location_name'])->toBe('Cadangan')
        ->and($hasil['sumber'])->toBe('bawaan_config');
});

it('mengembalikan null jika semua sumber lokasi kosong', function (): void {
    $user = User::factory()->create();

    Setting::factory()->create([
        'latitude' => null,
        'longitude' => null,
        'location_name' => null,
    ]);

    expect(app(LocationResolver::class)->resolve($user))->toBeNull();
});
