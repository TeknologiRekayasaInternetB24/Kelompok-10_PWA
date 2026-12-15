<?php

namespace App\Models;

use App\Models\Concerns\InvalidatesCache;
use Database\Factories\StockDailyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Table('stock_daily')]
#[Fillable(['tanggal', 'stok_awal', 'terjual', 'sisa', 'terbuang', 'alasan_terbuang', 'jam_habis', 'is_demo'])]
class StockDaily extends Model
{
    /** @use HasFactory<StockDailyFactory> */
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
            'stok_awal' => 'integer',
            'terjual' => 'integer',
            'sisa' => 'integer',
            'terbuang' => 'integer',
            'is_demo' => 'boolean',
        ];
    }

    /**
     * Persentase sisa stok terhadap stok awal (0-100).
     */
    protected function persentaseSisa(): Attribute
    {
        return Attribute::get(function (): float {
            if ($this->stok_awal <= 0) {
                return 0.0;
            }

            return round(($this->sisa / $this->stok_awal) * 100, 1);
        });
    }

    /**
     * Samakan format jam habis dari SQLite dan MySQL menjadi HH:MM.
     */
    protected function jamHabis(): Attribute
    {
        return Attribute::get(function (mixed $value): ?string {
            if ($value === null || $value === '') {
                return null;
            }

            return substr((string) $value, 0, 5);
        });
    }

    public function stokMenipis(): bool
    {
        return $this->persentase_sisa <= 20;
    }
}
