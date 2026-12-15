<?php

namespace App\Models;

use App\Enums\WeatherSource;
use Carbon\CarbonInterface;
use Database\Factories\WeatherDailyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Table('weather_daily')]
#[Fillable([
    'tanggal',
    'latitude',
    'longitude',
    'prob_hujan',
    'curah_hujan',
    'suhu_max',
    'weather_code',
    'sumber',
])]
class WeatherDaily extends Model
{
    /** @use HasFactory<WeatherDailyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'latitude' => 'float',
            'longitude' => 'float',
            'prob_hujan' => 'integer',
            'curah_hujan' => 'float',
            'suhu_max' => 'float',
            'weather_code' => 'integer',
            'sumber' => WeatherSource::class,
        ];
    }

    public function scopeUntukTanggal(Builder $query, CarbonInterface|string $tanggal): Builder
    {
        return $query->whereDate('tanggal', $tanggal);
    }

    public function scopeUntukLokasi(Builder $query, float $latitude, float $longitude): Builder
    {
        return $query
            ->where('latitude', round($latitude, 2))
            ->where('longitude', round($longitude, 2));
    }
}
