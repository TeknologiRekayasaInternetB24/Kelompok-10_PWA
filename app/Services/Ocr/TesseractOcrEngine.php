<?php

namespace App\Services\Ocr;

use App\Contracts\OcrEngine;
use thiagoalessio\TesseractOCR\TesseractOCR;

class TesseractOcrEngine implements OcrEngine
{
    public function baca(string $absolutePath): string
    {
        $tesseract = new TesseractOCR($absolutePath);
        $tesseract->lang((string) config('catat_bebek.ocr.language', 'ind+eng'));

        $binary = config('catat_bebek.ocr.tesseract_path');

        if (is_string($binary) && $binary !== '') {
            $tesseract->executable($binary);
        }

        $tessdata = config('catat_bebek.ocr.tessdata_path');

        if (is_string($tessdata) && $tessdata !== '') {
            $tesseract->tessdataDir($tessdata);
        }

        $psm = (int) config('catat_bebek.ocr.psm', 6);

        if ($psm > 0) {
            $tesseract->psm($psm);
        }

        return trim((string) $tesseract->run());
    }
}
