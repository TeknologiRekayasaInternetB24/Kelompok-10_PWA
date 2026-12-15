<?php

namespace App\Models;

use App\Models\Concerns\InvalidatesCache;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'harga', 'satuan', 'porsi_per_ekor', 'is_forecasted'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, InvalidatesCache;

    /**
     * @return array<int, string>
     */
    protected static function cacheGroups(): array
    {
        return ['dashboard', 'report'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'porsi_per_ekor' => 'integer',
            'is_forecasted' => 'boolean',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<ProductAlias, $this>
     */
    public function aliases(): HasMany
    {
        return $this->hasMany(ProductAlias::class);
    }

    /**
     * Produk yang ikut dihitung dalam prediksi penjualan bebek.
     */
    public function scopeForecasted(Builder $query): Builder
    {
        return $query->where('is_forecasted', true);
    }

    /**
     * Konversi jumlah porsi menjadi ekor bebek.
     */
    public function porsiKeEkor(int $porsi): float
    {
        return $porsi / max(1, $this->porsi_per_ekor);
    }

    /**
     * Konversi jumlah ekor bebek menjadi porsi.
     */
    public function ekorKePorsi(float $ekor): float
    {
        return $ekor * max(1, $this->porsi_per_ekor);
    }
}
