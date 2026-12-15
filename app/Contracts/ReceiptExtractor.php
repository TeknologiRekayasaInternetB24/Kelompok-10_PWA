<?php

namespace App\Contracts;

interface ReceiptExtractor
{
    /**
     * Ekstrak item dari teks mentah OCR memakai LLM.
     *
     * @return array{tanggal: ?string, items: array<int, array{nama: string, qty: int, harga: int, total: int}>}|null
     */
    public function extract(string $teks): ?array;
}
