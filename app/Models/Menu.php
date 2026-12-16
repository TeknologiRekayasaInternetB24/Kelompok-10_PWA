<?php

namespace App\Models;

use App\Models\Concerns\InvalidatesCache;
use Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nama', 'harga', 'tag', 'gambar', 'is_active', 'urutan'])]
class Menu extends Model
{
    /** @use HasFactory<MenuFactory> */
    use HasFactory, InvalidatesCache;

    /**
     * @return array<int, string>
     */
    protected static function cacheGroups(): array
    {
        return ['landing'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'is_active' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    /**
     * Menu yang ditampilkan di landing page.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * URL publik gambar menu dari nilai kolom gambar.
     */
    public static function urlGambar(?string $gambar): ?string
    {
        if (blank($gambar)) {
            return null;
        }

        if (str_starts_with($gambar, 'images/')) {
            return asset($gambar);
        }

        return asset('storage/'.$gambar);
    }

    /**
     * URL publik gambar menu, baik bawaan di public/images maupun unggahan.
     */
    public function gambarUrl(): ?string
    {
        return self::urlGambar($this->gambar);
    }

    /**
     * Apakah gambar tersimpan di disk publik (bukan aset bawaan).
     */
    public function isGambarUnggahan(): bool
    {
        return filled($this->gambar) && ! str_starts_with($this->gambar, 'images/');
    }
}
