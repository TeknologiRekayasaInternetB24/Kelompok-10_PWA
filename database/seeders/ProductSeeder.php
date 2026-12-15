<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Produk awal warung. Harga dalam rupiah dan porsi per ekor bebek.
     */
    public function run(): void
    {
        $products = [
            [
                'nama' => 'Bebek Goreng',
                'harga' => 28000,
                'satuan' => 'porsi',
                'porsi_per_ekor' => 4,
                'is_forecasted' => true,
            ],
            [
                'nama' => 'Bebek Bakar',
                'harga' => 30000,
                'satuan' => 'porsi',
                'porsi_per_ekor' => 4,
                'is_forecasted' => true,
            ],
            [
                'nama' => 'Nasi',
                'harga' => 5000,
                'satuan' => 'porsi',
                'porsi_per_ekor' => 1,
                'is_forecasted' => false,
            ],
            [
                'nama' => 'Es Teh',
                'harga' => 4000,
                'satuan' => 'porsi',
                'porsi_per_ekor' => 1,
                'is_forecasted' => false,
            ],
        ];

        foreach ($products as $product) {
            Product::query()->updateOrCreate(
                ['nama' => $product['nama']],
                $product,
            );
        }
    }
}
