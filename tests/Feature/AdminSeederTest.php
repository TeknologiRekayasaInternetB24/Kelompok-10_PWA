<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;

it('menolak kata sandi kosong', function (): void {
    config()->set('catat_bebek.admin.email', 'admin@example.com');
    config()->set('catat_bebek.admin.password', '');

    expect(fn () => app(AdminSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'ADMIN_PASSWORD wajib diisi');
});

it('menolak kata sandi bawaan di produksi', function (): void {
    $environment = app()->environment();
    config()->set('catat_bebek.admin.email', 'admin@example.com');
    config()->set('catat_bebek.admin.password', 'password');
    app()->detectEnvironment(fn (): string => 'production');

    try {
        expect(fn () => app(AdminSeeder::class)->run())
            ->toThrow(RuntimeException::class, 'tidak boleh bernilai "password" di produksi');
    } finally {
        app()->detectEnvironment(fn (): string => $environment);
    }

    expect(User::query()->count())->toBe(0);
});
