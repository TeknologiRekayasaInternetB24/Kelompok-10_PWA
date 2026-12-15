<?php

namespace App\Contracts;

interface OcrEngine
{
    /**
     * Baca seluruh teks dari berkas gambar dan kembalikan sebagai string.
     */
    public function baca(string $absolutePath): string;
}
