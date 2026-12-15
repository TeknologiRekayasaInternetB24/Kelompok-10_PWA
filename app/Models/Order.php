<?php

namespace App\Models;

use App\Enums\OrderSource;
use App\Enums\OrderType;
use App\Models\Concerns\InvalidatesCache;
use Carbon\CarbonInterface;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tanggal',
    'tipe',
    'pelanggan',
    'metode_bayar',
    'total',
    'sumber',
    'upload_id',
    'is_preorder',
    'tanggal_pengambilan',
    'is_demo',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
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
            'tanggal' => 'date',
            'tipe' => OrderType::class,
            'total' => 'integer',
            'sumber' => OrderSource::class,
            'is_preorder' => 'boolean',
            'tanggal_pengambilan' => 'date',
            'is_demo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Filter order berdasarkan tanggal bisnis. Pre-order dihitung pada
     * tanggal pengambilan, bukan tanggal input.
     */
    public function scopePadaTanggal(
        Builder $query,
        CarbonInterface|string $mulai,
        CarbonInterface|string|null $sampai = null,
    ): Builder {
        $mulai = $mulai instanceof CarbonInterface ? $mulai->toDateString() : $mulai;
        $sampai = $sampai instanceof CarbonInterface
            ? $sampai->toDateString()
            : ($sampai ?? $mulai);

        return $query->where(function (Builder $query) use ($mulai, $sampai): void {
            $query->where(function (Builder $query) use ($mulai, $sampai): void {
                $query->where('is_preorder', false)
                    ->whereDate('tanggal', '>=', $mulai)
                    ->whereDate('tanggal', '<=', $sampai);
            })->orWhere(function (Builder $query) use ($mulai, $sampai): void {
                $query->where('is_preorder', true)
                    ->whereDate('tanggal_pengambilan', '>=', $mulai)
                    ->whereDate('tanggal_pengambilan', '<=', $sampai);
            });
        });
    }

    /**
     * @return BelongsTo<Upload, $this>
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    /**
     * Kode order yang ditampilkan di antarmuka.
     */
    protected function kode(): Attribute
    {
        return Attribute::get(
            fn (): string => '#BL-'.str_pad((string) $this->getKey(), 3, '0', STR_PAD_LEFT),
        );
    }

    /**
     * Tanggal bisnis: pre-order dihitung pada tanggal pengambilan.
     */
    protected function tanggalEfektif(): Attribute
    {
        return Attribute::get(
            fn (): mixed => $this->is_preorder
                ? ($this->tanggal_pengambilan ?? $this->tanggal)
                : $this->tanggal,
        );
    }

    /**
     * Ringkasan menu untuk tabel order, mis. "Bebek Goreng ×2, Nasi ×1".
     */
    protected function itemsRingkas(): Attribute
    {
        return Attribute::get(function (): string {
            $items = $this->relationLoaded('items')
                ? $this->items
                : $this->items()->with('product')->get();

            return $items
                ->map(fn (OrderItem $item): string => sprintf('%s ×%d', $item->product?->nama ?? 'Produk', $item->qty))
                ->implode(', ');
        });
    }

    /**
     * Total ekor bebek pada order ini, dihitung dari porsi tiap produk.
     */
    protected function jumlahEkor(): Attribute
    {
        return Attribute::get(function (): float {
            $items = $this->relationLoaded('items')
                ? $this->items
                : $this->items()->with('product')->get();

            $total = $items->sum(function (OrderItem $item): float {
                $porsiPerEkor = $item->product?->porsi_per_ekor ?: 1;

                return $item->qty / max(1, $porsiPerEkor);
            });

            return round((float) $total, 2);
        });
    }
}
