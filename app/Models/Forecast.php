<?php

namespace App\Models;

use App\Enums\RiskMode;
use Database\Factories\ForecastFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'tanggal_target',
    'prediksi',
    'rentang_min',
    'rentang_max',
    'faktor',
    'alasan',
    'mode',
    'jumlah_final_dimasak',
    'aktual_terjual',
    'prediksi_awal',
])]
class Forecast extends Model
{
    /** @use HasFactory<ForecastFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_target' => 'date',
            'prediksi' => 'integer',
            'rentang_min' => 'integer',
            'rentang_max' => 'integer',
            'faktor' => 'array',
            'alasan' => 'array',
            'mode' => RiskMode::class,
            'jumlah_final_dimasak' => 'integer',
            'aktual_terjual' => 'integer',
            'prediksi_awal' => 'boolean',
        ];
    }

    /**
     * Angka yang benar-benar dipakai dapur: manual jika sudah diubah admin.
     */
    protected function prediksiFinal(): Attribute
    {
        return Attribute::get(fn (): int => $this->jumlah_final_dimasak ?? $this->prediksi);
    }

    public function sudahDievaluasi(): bool
    {
        return $this->aktual_terjual !== null;
    }
}
