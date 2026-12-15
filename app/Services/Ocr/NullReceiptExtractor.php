<?php

namespace App\Services\Ocr;

use App\Contracts\ReceiptExtractor;

/**
 * Ekstraktor kosong saat fitur LLM dimatikan atau tidak dikonfigurasi.
 */
class NullReceiptExtractor implements ReceiptExtractor
{
    public function extract(string $teks): ?array
    {
        return null;
    }
}
