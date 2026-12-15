<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Versi cache per kelompok data. Setiap kali data berubah, versi dinaikkan
 * sehingga semua kunci turunan lama otomatis tidak lagi dipakai.
 */
class CacheVersionService
{
    public function key(string $group, string $key): string
    {
        return sprintf('%s:v%d:%s', $group, $this->version($group), $key);
    }

    public function version(string $group): int
    {
        return (int) Cache::rememberForever($this->versionKey($group), fn (): int => 1);
    }

    public function bump(string $group): void
    {
        $key = $this->versionKey($group);

        $this->version($group);
        Cache::increment($key);
    }

    private function versionKey(string $group): string
    {
        return 'cache-version:'.$group;
    }
}
