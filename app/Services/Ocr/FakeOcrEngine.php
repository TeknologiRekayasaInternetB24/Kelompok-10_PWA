<?php

namespace App\Services\Ocr;

use App\Contracts\OcrEngine;

/**
 * Mesin OCR palsu untuk pengujian dan CI tanpa biner Tesseract.
 */
class FakeOcrEngine implements OcrEngine
{
    public function __construct(private readonly ?string $teks = null) {}

    public function baca(string $absolutePath): string
    {
        return $this->teks ?? self::contohTeks();
    }

    public static function contohTeks(): string
    {
        return implode("\n", [
            'WARUNG BEBEK SONGKEM',
            'Nota #18 - 13/12/2026 18:45',
            'Bebek Goreng Ori x2 70.000',
            'Bbk Bkr Mdu x1 39.000',
            'Bebek Sambal Ijo x2 74.000',
            'Es Teh Mns x4 20.000',
            'TOTAL 203.000',
        ]);
    }
}
