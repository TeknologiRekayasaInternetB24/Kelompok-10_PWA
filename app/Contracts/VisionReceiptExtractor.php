<?php

namespace App\Contracts;

interface VisionReceiptExtractor
{
    /**
     * Baca nota langsung dari berkas gambar memakai LLM vision.
     *
     * @return array{tanggal: ?string, pelanggan: ?string, items: array<int, array{nama: string, qty: int, harga: ?int, total: ?int, keyakinan: ?float}>}|null
     */
    public function extract(string $absolutePath): ?array;
}
