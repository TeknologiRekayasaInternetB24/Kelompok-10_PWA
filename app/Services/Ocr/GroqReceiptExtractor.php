<?php

namespace App\Services\Ocr;

use App\Contracts\ReceiptExtractor;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Ekstraktor cadangan memakai Groq (OpenAI-compatible) untuk nota yang
 * formatnya tidak dikenali parser aturan.
 */
class GroqReceiptExtractor implements ReceiptExtractor
{
    use NormalisasiJawabanLlm;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly int $timeout,
        private readonly int $maxChars,
    ) {}

    public function extract(string $teks): ?array
    {
        $teks = trim($teks);

        if ($teks === '' || $this->apiKey === '') {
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
                        ['role' => 'user', 'content' => "Teks OCR nota:\n\n".mb_substr($teks, 0, $this->maxChars)],
                    ],
                ]);
        } catch (Throwable $exception) {
            Log::warning('Permintaan LLM OCR gagal.', [
                'pesan' => $exception->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('LLM OCR mengembalikan status gagal.', [
                'status' => $response->status(),
                'pesan' => $response->json('error.message'),
            ]);

            return null;
        }

        $data = $this->ambilJson($response->json('choices.0.message.content'));

        if ($data === null) {
            Log::warning('Jawaban LLM OCR bukan JSON valid.');

            return null;
        }

        $items = [];

        foreach (($data['items'] ?? []) as $item) {
            $normal = $this->normalisasiItem($item);

            if ($normal !== null) {
                $items[] = [
                    'nama' => $normal['nama'],
                    'qty' => $normal['qty'],
                    'harga' => $normal['harga'],
                    'total' => $normal['total'],
                ];
            }
        }

        return [
            'tanggal' => $this->normalisasiTanggal($data['tanggal'] ?? null),
            'items' => $items,
        ];
    }

    private function promptSistem(): string
    {
        return <<<'PROMPT'
Anda adalah ekstraktor item struk belanja Indonesia. Balas HANYA JSON valid tanpa markdown.

Skema:
{"tanggal":"YYYY-MM-DD atau null","items":[{"nama":"Nama item","qty":1,"harga":2000,"total":2000}]}

Aturan:
- Ambil hanya baris item yang benar-benar dibeli.
- harga adalah harga satuan; total adalah qty dikali harga.
- Jika struk punya kolom qty, harga satuan, dan total, gunakan harga satuan, bukan total.
- Jika satu baris memuat beberapa nominal (mis. "1,00 X 814.500 14.500"), nominal paling kanan adalah total baris. Hitung harga satuan = total baris / qty, dan abaikan nominal kiri yang tidak konsisten.
- Jika teks memuat baris TOTAL, pastikan jumlah (qty x harga) semua item sama dengan TOTAL tersebut.
- qty harus bilangan bulat; jika tidak tertulis, isi 1.
- Tulis nominal sebagai bilangan bulat tanpa titik, koma, atau "Rp". Contoh: 10.300 menjadi 10300.
- Abaikan nama toko, alamat, nomor telepon, tanggal/waktu, nomor nota, kasir, subtotal, total, diskon, pajak, pembayaran, kembalian, dan footer.
- Jangan mengarang item atau harga. Jika harga tidak terbaca, tetap tulis item dengan harga 0.
- tanggal dalam format YYYY-MM-DD; null jika tidak ada tanggal yang valid.
PROMPT;
    }
}
