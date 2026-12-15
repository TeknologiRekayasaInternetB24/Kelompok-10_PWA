<?php

use Database\Seeders\DemoDataSeeder;

it('menolak berjalan di produksi tanpa flag eksplisit', function (): void {
    $environment = app()->environment();
    app()->detectEnvironment(fn (): string => 'production');

    try {
        expect(fn () => app(DemoDataSeeder::class)->run())
            ->toThrow(RuntimeException::class, 'tanpa flag eksplisit');
    } finally {
        app()->detectEnvironment(fn (): string => $environment);
    }
});
