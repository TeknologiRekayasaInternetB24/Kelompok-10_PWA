<?php

namespace App\Services\Ocr;

use App\Contracts\VisionReceiptExtractor;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Membaca nota langsung dari foto memakai LLM vision (Groq, API
 * OpenAI-compatible). Dipakai untuk nota tulis tangan yang tidak dapat
 * dibaca Tesseract. Jawaban model dipaksa JSON agar mudah divalidasi.
 */
class GroqVisionReceiptExtractor implements VisionReceiptExtractor
{
    use NormalisasiJawabanLlm;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly int $timeout,
        private readonly int $maxImagePx,
    ) {}

    public function extract(string $absolutePath): ?array
    {
        if ($this->apiKey === '' || ! is_file($absolutePath)) {
            return null;
        }

        $gambar = $this->siapkanGambar($absolutePath);

        if ($gambar === null) {
            Log::warning('Gambar nota gagal disiapkan untuk LLM vision.');

            return null;
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post(rtrim($this->baseUrl, '/').'/chat/completions', [
                    'model' => $this->model,
                    'temperature' => 0,
                    'max_tokens' => 2048,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $this->promptSistem()],
                        [
                            'role' => 'user',
                            'content' => [
                                [
                                    'type' => 'text',
                                    'text' => 'Baca nota pada foto ini dan kembalikan JSON sesuai skema.',
                                ],
                                [
                                    'type' => 'image_url',
                                    'image_url' => ['url' => $gambar],
                                ],
                            ],
                        ],
                    ],
                ]);
        } catch (Throwable $exception) {
            Log::warning('Permintaan LLM vision gagal.', [
                'pesan' => $exception->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('LLM vision mengembalikan status gagal.', [
                'status' => $response->status(),
                'pesan' => $response->json('error.message'),
            ]);

            return null;
        }

        $data = $this->ambilJson($response->json('choices.0.message.content'));

        if ($data === null) {
            Log::warning('Jawaban LLM vision bukan JSON valid.');

            return null;
        }

        $items = [];

        foreach (($data['items'] ?? []) as $item) {
            $normal = $this->normalisasiItem($item, wajibHarga: false);

            if ($normal !== null) {
                $items[] = $normal;
            }
        }

        return [
            'tanggal' => $this->normalisasiTanggal($data['tanggal'] ?? null),
            'pelanggan' => $this->normalisasiPelanggan($data['pelanggan'] ?? null),
            'items' => $items,
        ];
    }

    /**
     * Perkecil foto HP dan ubah ke JPEG base64 agar hemat token sekaligus
     * tetap tajam untuk tulisan tangan. Mengembalikan data URI siap kirim.
     */
    private function siapkanGambar(string $absolutePath): ?string
    {
        $data = @file_get_contents($absolutePath);

        if ($data === false) {
            return null;
        }

        if (! function_exists('imagecreatefromstring')) {
            return 'data:'.($this->mimeDariData($data) ?? 'image/jpeg').';base64,'.base64_encode($data);
        }

        $gambar = @imagecreatefromstring($data);

        if ($gambar === false) {
            return null;
        }

        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $maksimal = max(1000, min(2000, $this->maxImagePx));
        $skala = $lebar > $maksimal ? $maksimal / $lebar : 1.0;

        if ($skala < 1.0) {
            $baru = imagescale($gambar, (int) round($lebar * $skala), (int) round($tinggi * $skala));

            if ($baru !== false) {
                imagedestroy($gambar);
                $gambar = $baru;
            }
        }

        ob_start();
        imagejpeg($gambar, null, 85);
        $jpeg = ob_get_clean();
        imagedestroy($gambar);

        if (! is_string($jpeg) || $jpeg === '') {
            return null;
        }

        return 'data:image/jpeg;base64,'.base64_encode($jpeg);
    }

    private function mimeDariData(string $data): ?string
    {
        $info = @getimagesizefromstring($data);

        return $info['mime'] ?? null;
    }

    private function promptSistem(): string
    {
        return <<<'PROMPT'
Anda adalah kasir yang membaca nota warung Indonesia, termasuk nota tulis tangan. Balas HANYA JSON valid tanpa markdown.

Skema:
{"tanggal":"YYYY-MM-DD atau null","pelanggan":"nama pelanggan atau null","items":[{"nama":"tertulis di nota","qty":1,"harga":35000,"total":35000,"keyakinan":95}]}

Aturan:
- Ambil hanya baris menu yang dipesan. Abaikan judul, alamat, tanggal, nomor nota, total, dan footer.
- nama ditulis persis seperti di nota, termasuk singkatan (mis. "Bbk Bkr Mdu"). Jangan menebak nama menu lain.
- qty adalah angka setelah tanda x; jika tidak ada, isi 1.
- harga adalah harga satuan; total adalah qty x harga.
- Nominal berupa bilangan bulat tanpa titik/koma/"Rp". Contoh: 70.000 menjadi 70000.
- keyakinan 0-100 untuk tiap baris: 90-100 jika tulisan jelas, 60-89 jika ada huruf/angka yang ambigu, di bawah 60 jika sangat tidak terbaca.
- Jangan mengarang item. Jika harga tidak terbaca, tulis harga 0.
- pelanggan diisi hanya jika nota menulis nama pelanggan; jika tidak ada, null.
PROMPT;
    }
}
