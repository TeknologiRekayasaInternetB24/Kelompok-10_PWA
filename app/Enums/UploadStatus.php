<?php

namespace App\Enums;

enum UploadStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Done = 'done';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu diproses',
            self::Processing => 'Sedang diproses',
            self::Done => 'Selesai',
            self::Failed => 'Gagal',
        };
    }

    public function isFinished(): bool
    {
        return in_array($this, [self::Done, self::Failed], true);
    }
}
