<?php

namespace App\Services\Ocr;

use App\Contracts\VisionReceiptExtractor;

/**
 * Ekstraktor vision kosong saat driver LLM vision dimatikan.
 */
class NullVisionReceiptExtractor implements VisionReceiptExtractor
{
    public function extract(string $absolutePath): ?array
    {
        return null;
    }
}
