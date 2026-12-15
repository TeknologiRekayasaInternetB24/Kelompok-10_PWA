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

        $konten = $response->json('choices.0.message.content');

        if (! is_string($konten) || trim($konten) === '') {
            Log::warning('LLM OCR tidak mengembalikan konten.');

            return null;
        }

        $konten = trim($konten);
        $awal = strpos($konten, '{');
        $akhir = strrpos($konten, '}');

        if ($awal !== false && $akhir !== false && $akhir > $awal) {
            $konten = substr($konten, $awal, $akhir - $awal + 1);
        }

        $data = json_decode($konten, true);

        if (! is_array($data)) {
            Log::warning('Jawaban LLM OCR bukan JSON valid.');

            return null;
        }

        $items = [];

        foreach (($data['items'] ?? []) as $item) {
            $normal = $this->normalisasiItem($item);

            if ($normal !== null) {
                $items[] = $normal;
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

    /**
     * @return array{nama: string, qty: int, harga: int, total: int}|null
     */
    private function normalisasiItem(mixed $item): ?array
    {
        if (! is_array($item)) {
            return null;
        }

        $nama = trim((string) ($item['nama'] ?? ''));
        $nama = preg_replace('/\s+/u', ' ', $nama) ?? $nama;

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 120) {
            return null;
        }

        $qty = $this->keBilangan($item['qty'] ?? null);
        $harga = $this->keBilangan($item['harga'] ?? null);
        $total = $this->keBilangan($item['total'] ?? null);

        $qty = $qty !== null && $qty >= 1 ? min(999, $qty) : 1;

        if ($harga === null && $total !== null) {
            $harga = $total % $qty === 0 ? intdiv($total, $qty) : $total;
        }

        if ($harga === null) {
            return null;
        }

        if ($total === null) {
            $total = $harga * $qty;
        } elseif ($qty > 1 && $total !== $harga * $qty && $total % $qty === 0) {
            $harga = intdiv($total, $qty);
        } elseif ($total !== $harga * $qty) {
            $total = $harga * $qty;
        }

        if ($harga < 100 || $harga > 10_000_000 || $total < 100 || $total > 10_000_000) {
            return null;
        }

        return [
            'nama' => $nama,
            'qty' => $qty,
            'harga' => $harga,
            'total' => $total,
        ];
    }

    private function keBilangan(mixed $nilai): ?int
    {
        if (is_int($nilai)) {
            return $nilai;
        }

        if (is_float($nilai)) {
            return (int) round($nilai);
        }

        if (! is_string($nilai)) {
            return null;
        }

        $nilai = trim($nilai);

        if ($nilai === '') {
            return null;
        }

        $nilai = preg_replace('/(?<=\d)[.,]\d{1,2}$/', '', $nilai) ?? $nilai;
        $angka = preg_replace('/[^\d]/', '', $nilai) ?? '';

        return $angka === '' ? null : (int) $angka;
    }

    private function normalisasiTanggal(mixed $tanggal): ?string
    {
        if (! is_string($tanggal)) {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($tanggal), $cocok) !== 1) {
            return null;
        }

        return checkdate((int) $cocok[2], (int) $cocok[3], (int) $cocok[1])
            ? trim($tanggal)
            : null;
    }
}
