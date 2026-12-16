<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Services\CacheVersionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(CacheVersionService $cache): View
    {
        $ttl = max(1, (int) config('catat_bebek.cache.landing_menu', 300));

        $menus = Cache::remember(
            $cache->key('landing', 'menus'),
            now()->addSeconds($ttl),
            fn (): array => Menu::query()
                ->aktif()
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
                ->map(fn (Menu $menu): array => [
                    'nama' => $menu->nama,
                    'harga' => $menu->harga,
                    'tag' => $menu->tag,
                    'gambar_url' => $menu->gambarUrl(),
                ])
                ->all(),
        );

        return view('landing', [
            'menus' => $menus,
        ]);
    }
}
