<?php

namespace App\Models;

use Database\Factories\SpecialDayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tanggal', 'nama', 'faktor_manual'])]
class SpecialDay extends Model
{
    /** @use HasFactory<SpecialDayFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'faktor_manual' => 'float',
        ];
    }
}
