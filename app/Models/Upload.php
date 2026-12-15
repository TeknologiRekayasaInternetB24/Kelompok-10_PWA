<?php

namespace App\Models;

use App\Enums\UploadStatus;
use Database\Factories\UploadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['original_name', 'file_path', 'mime', 'status', 'raw_text', 'hasil_json', 'confidence', 'error'])]
class Upload extends Model
{
    /** @use HasFactory<UploadFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => UploadStatus::class,
            'hasil_json' => 'array',
            'confidence' => 'float',
        ];
    }

    /**
     * Order yang dibuat dari hasil review nota ini.
     *
     * @return HasOne<Order, $this>
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function sudahSelesai(): bool
    {
        return $this->status->isFinished();
    }
}
