<?php

namespace App\Models;

use App\Enums\RiskMode;
use App\Models\Concerns\InvalidatesCache;
use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'nama_usaha',
    'jam_buka',
    'jam_tutup',
    'mode_risiko',
    'location_name',
    'latitude',
    'longitude',
])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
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
            'mode_risiko' => RiskMode::class,
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function punyaLokasi(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }
}
