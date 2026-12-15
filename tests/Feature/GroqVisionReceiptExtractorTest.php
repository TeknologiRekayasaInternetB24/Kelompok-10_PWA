<?php

namespace Tests\Feature;

use App\Services\Ocr\GroqVisionReceiptExtractor;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GroqVisionReceiptExtractorTest extends TestCase
{
    public function test_jawaban_vision_dinormalisasi_menjadi_item(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'tanggal' => '2026-12-15',
                            'pelanggan' => 'Bu Siti',
                            'items' => [
                                ['nama' => 'Bbk Bkr Mdu', 'qty' => 1, 'harga' => '39.000', 'total' => 39000, 'keyakinan' => 92],
                                ['nama' => 'Es Teh', 'qty' => '4', 'harga' => 4000, 'total' => 16000, 'keyakinan' => 58],
                            ],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $hasil = $this->extractor()->extract($this->gambarContoh());

        expect($hasil)->not->toBeNull()
            ->and($hasil['tanggal'])->toBe('2026-12-15')
            ->and($hasil['pelanggan'])->toBe('Bu Siti')
            ->and($hasil['items'])->toHaveCount(2)
            ->and($hasil['items'][0]['nama'])->toBe('Bbk Bkr Mdu')
            ->and($hasil['items'][0]['harga'])->toBe(39000)
            ->and($hasil['items'][0]['qty'])->toBe(1)
            ->and($hasil['items'][0]['keyakinan'])->toBe(92.0)
            ->and($hasil['items'][1]['qty'])->toBe(4)
            ->and($hasil['items'][1]['keyakinan'])->toBe(58.0);
    }

    public function test_gambar_dikirim_sebagai_data_uri_dengan_model_vision(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [[
                    'message' => ['content' => json_encode(['tanggal' => null, 'items' => []])],
                ]],
            ]),
        ]);

        $this->extractor()->extract($this->gambarContoh());

        Http::assertSent(function (Request $request): bool {
            $isi = $request['messages'][1]['content'] ?? [];

            return $request['model'] === 'meta-llama/llama-4-scout-17b-16e-instruct'
                && $request['response_format']['type'] === 'json_object'
                && str_starts_with((string) ($isi[1]['image_url']['url'] ?? ''), 'data:image/jpeg;base64,')
                && str_contains($request['messages'][0]['content'], 'tulis tangan');
        });
    }

    public function test_jawaban_bukan_json_mengembalikan_null(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'Maaf, notanya tidak terbaca.'],
                ]],
            ]),
        ]);

        expect($this->extractor()->extract($this->gambarContoh()))->toBeNull();
    }

    public function test_api_key_kosong_tidak_memanggil_api(): void
    {
        Http::fake();

        $hasil = (new GroqVisionReceiptExtractor(
            apiKey: '',
            model: 'meta-llama/llama-4-scout-17b-16e-instruct',
            baseUrl: 'https://api.groq.com/openai/v1',
            timeout: 10,
            maxImagePx: 1600,
        ))->extract($this->gambarContoh());

        expect($hasil)->toBeNull();
        Http::assertNothingSent();
    }

    private function extractor(): GroqVisionReceiptExtractor
    {
        return new GroqVisionReceiptExtractor(
            apiKey: 'kunci-uji',
            model: 'meta-llama/llama-4-scout-17b-16e-instruct',
            baseUrl: 'https://api.groq.com/openai/v1',
            timeout: 10,
            maxImagePx: 1600,
        );
    }

    private function gambarContoh(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'nota-vision-').'.jpg';
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
        ));

        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $path;
    }
}
