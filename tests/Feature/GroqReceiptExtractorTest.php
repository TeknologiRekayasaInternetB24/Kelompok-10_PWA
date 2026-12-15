<?php

namespace Tests\Feature;

use App\Services\Ocr\GroqReceiptExtractor;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GroqReceiptExtractorTest extends TestCase
{
    public function test_jawaban_json_dinormalisasi_menjadi_item(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'tanggal' => '2019-05-10',
                            'items' => [
                                ['nama' => 'Bread Butter Pudding', 'qty' => 1, 'harga' => 11500, 'total' => 11500],
                                ['nama' => 'Cream Bruille', 'qty' => 2, 'harga' => '14.000', 'total' => 28000],
                            ],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $hasil = $this->extractor()->extract('teks nota');

        expect($hasil)->not->toBeNull()
            ->and($hasil['tanggal'])->toBe('2019-05-10')
            ->and($hasil['items'])->toHaveCount(2)
            ->and($hasil['items'][0]['nama'])->toBe('Bread Butter Pudding')
            ->and($hasil['items'][0]['harga'])->toBe(11500)
            ->and($hasil['items'][1]['harga'])->toBe(14000)
            ->and($hasil['items'][1]['total'])->toBe(28000);
    }

    public function test_total_yang_tertukar_dengan_harga_satuan_dikoreksi(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'tanggal' => '2011-06-13',
                            'items' => [
                                ['nama' => 'Eskulin Splash Col', 'qty' => 8, 'harga' => 63200, 'total' => 63200],
                            ],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $hasil = $this->extractor()->extract('teks nota');

        expect($hasil['items'][0]['harga'])->toBe(7900)
            ->and($hasil['items'][0]['total'])->toBe(63200);
    }

    public function test_jawaban_bukan_json_mengembalikan_null(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'Maaf, saya tidak bisa membaca nota ini.'],
                ]],
            ]),
        ]);

        expect($this->extractor()->extract('teks nota'))->toBeNull();
    }

    public function test_kegagalan_api_mengembalikan_null(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'error' => ['message' => 'Rate limit exceeded'],
            ], 429),
        ]);

        expect($this->extractor()->extract('teks nota'))->toBeNull();
    }

    public function test_permintaan_memakai_model_dan_mode_json(): void
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode(['tanggal' => null, 'items' => []]),
                    ],
                ]],
            ]),
        ]);

        $this->extractor()->extract('teks nota');

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.groq.com/openai/v1/chat/completions'
                && $request['model'] === 'openai/gpt-oss-120b'
                && $request['response_format']['type'] === 'json_object'
                && str_contains($request['messages'][0]['content'], 'HANYA JSON');
        });
    }

    private function extractor(): GroqReceiptExtractor
    {
        return new GroqReceiptExtractor(
            apiKey: 'kunci-uji',
            model: 'openai/gpt-oss-120b',
            baseUrl: 'https://api.groq.com/openai/v1',
            timeout: 10,
            maxChars: 16000,
        );
    }
}
