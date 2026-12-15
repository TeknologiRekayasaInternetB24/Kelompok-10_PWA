<?php

namespace App\Enums;

enum OrderSource: string
{
    case Manual = 'manual';
    case Ocr = 'ocr';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Input manual',
            self::Ocr => 'Hasil OCR',
        };
    }
}
