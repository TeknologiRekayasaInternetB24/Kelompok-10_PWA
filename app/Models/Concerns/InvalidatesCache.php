<?php

namespace App\Models\Concerns;

use App\Services\CacheVersionService;

trait InvalidatesCache
{
    protected static function bootInvalidatesCache(): void
    {
        static::saved(function (): void {
            static::bumpCacheVersions();
        });

        static::deleted(function (): void {
            static::bumpCacheVersions();
        });
    }

    protected static function bumpCacheVersions(): void
    {
        $cache = app(CacheVersionService::class);

        foreach (static::cacheGroups() as $group) {
            $cache->bump($group);
        }
    }

    /**
     * Kelompok cache yang perlu diperbarui saat model ini berubah.
     *
     * @return array<int, string>
     */
    protected static function cacheGroups(): array
    {
        return [];
    }
}
