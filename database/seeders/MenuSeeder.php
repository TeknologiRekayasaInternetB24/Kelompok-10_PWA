<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Menu awal yang tampil di landing page.
     */
    public function run(): void
    {
        $menus = [
            [
                'nama' => 'Bebek Songkem Haji Ahmad',
                'harga' => 35000,
                'tag' => 'Paling dicari',
                'gambar' => 'images/menu-bebek-songkem.webp',
                'is_active' => true,
                'urutan' => 1,
            ],
            [
                'nama' => 'Bebek Sambal Ijo',
                'harga' => 37000,
                'tag' => 'Pedas segar',
                'gambar' => 'images/menu-bebek-sambal-ijo.webp',
                'is_active' => true,
                'urutan' => 2,
            ],
            [
                'nama' => 'Bebek Bakar Madu',
                'harga' => 38000,
                'tag' => 'Manis smoky',
                'gambar' => 'images/menu-bebek-bakar-madu.webp',
                'is_active' => true,
                'urutan' => 3,
            ],
        ];

        foreach ($menus as $menu) {
            Menu::query()->updateOrCreate(
                ['nama' => $menu['nama']],
                $menu,
            );
        }
    }
}
