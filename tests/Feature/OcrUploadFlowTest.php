<?php

namespace Tests\Feature;

use App\Contracts\OcrEngine;
use App\Contracts\ReceiptExtractor;
use App\Contracts\VisionReceiptExtractor;
use App\Enums\UploadStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAlias;
use App\Models\Setting;
use App\Models\Upload;
use App\Models\User;
use App\Services\Ocr\FakeOcrEngine;
use App\Services\ProcessOcrUpload;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OcrUploadFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tidak_bisa_membuka_upload_nota(): void
    {
        $this->get('/nota')->assertRedirect('/login');
        $this->post('/nota')->assertRedirect('/login');
    }

    public function test_halaman_upload_dan_contoh_nota_dapat_dibuka(): void
    {
        $user = User::factory()->create();

        Product::factory()->create(['nama' => 'Bebek Goreng Original', 'harga' => 35000]);

        $this->actingAs($user)
            ->get('/nota')
            ->assertOk()
            ->assertSee('Upload Nota (OCR)');

        $response = $this->actingAs($user)
            ->postJson('/nota/contoh')
            ->assertOk()
            ->assertJsonStructure(['review_url', 'jumlah_baris']);

        $this->actingAs($user)
            ->get($response->json('review_url'))
            ->assertOk()
            ->assertSee('Review Hasil Bacaan Nota');
    }

    public function test_berkas_nota_diproses_lalu_disimpan_menjadi_order(): void
    {
        Storage::fake('local');
        Setting::factory()->create();

        $goreng = Product::factory()->create(['nama' => 'Bebek Goreng Original', 'harga' => 35000]);
        $bakar = Product::factory()->create(['nama' => 'Bebek Bakar Madu', 'harga' => 39000]);
        $sambal = Product::factory()->create(['nama' => 'Bebek Sambal Ijo', 'harga' => 37000]);
        $teh = Product::factory()->create(['nama' => 'Es Teh Manis', 'harga' => 5000]);

        $this->app->instance(OcrEngine::class, new FakeOcrEngine);

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post('/nota', [
                'berkas' => UploadedFile::fake()->image('nota-warung.jpg', 600, 800),
            ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('status', 'done')
            ->assertJsonStructure(['review_url', 'jumlah_baris']);

        $upload = Upload::query()->firstOrFail();

        expect($upload->status)->toBe(UploadStatus::Done)
            ->and($upload->hasil_json['tanggal'])->toBe('2026-12-13')
            ->and($upload->hasil_json['sumber'])->toBe('rule')
            ->and($upload->hasil_json['rows'])->toHaveCount(4);

        $this->actingAs($user)
            ->get('/nota/review/'.$upload->getKey())
            ->assertOk()
            ->assertSee('Review Hasil Bacaan Nota')
            ->assertSee('Bebek Goreng Original');

        $rows = collect($upload->hasil_json['rows'])
            ->map(fn (array $row): array => [
                'name' => $row['name'],
                'ocr_name' => $row['ocr_name'],
                'qty' => $row['qty'],
            ])
            ->all();

        $this->actingAs($user)
            ->post('/nota/'.$upload->getKey().'/simpan', [
                'tanggal' => '2026-12-13',
                'tipe' => 'takeaway',
                'metode_bayar' => 'Tunai',
                'pelanggan' => 'Nota Kertas',
                'items' => $rows,
            ])
            ->assertRedirect('/order')
            ->assertSessionHas('sukses');

        $order = Order::query()->with('items')->firstOrFail();

        expect($order->sumber->value)->toBe('ocr')
            ->and($order->upload_id)->toBe($upload->getKey())
            ->and($order->items)->toHaveCount(4)
            ->and((int) $order->total)->toBe(
                (2 * $goreng->harga) + (1 * $bakar->harga) + (2 * $sambal->harga) + (4 * $teh->harga)
            );

        $itemGoreng = $order->items->firstWhere('product_id', $goreng->getKey());

        expect((int) $itemGoreng->harga)->toBe($goreng->harga);

        expect(ProductAlias::query()->where('alias', 'bbk bkr mdu')->firstOrFail()->product_id)
            ->toBe($bakar->getKey());

        $this->actingAs($user)
            ->get('/order')
            ->assertOk()
            ->assertSee('Lihat nota asli')
            ->assertSee(route('nota.berkas', $upload), false);
    }

    public function test_nota_yang_sudah_disimpan_tidak_bisa_disimpan_dua_kali(): void
    {
        Storage::fake('local');
        Setting::factory()->create();

        Product::factory()->create(['nama' => 'Bebek Goreng Original', 'harga' => 35000]);

        $this->app->instance(OcrEngine::class, new FakeOcrEngine('Bebek Goreng Original x1 35.000'));

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/nota', [
                'berkas' => UploadedFile::fake()->image('nota.jpg', 400, 500),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $upload = Upload::query()->firstOrFail();
        $payload = [
            'tanggal' => '2026-12-13',
            'tipe' => 'takeaway',
            'metode_bayar' => 'Tunai',
            'items' => [
                ['name' => 'Bebek Goreng Original', 'ocr_name' => '', 'qty' => 1],
            ],
        ];

        $this->actingAs($user)
            ->post('/nota/'.$upload->getKey().'/simpan', $payload)
            ->assertRedirect('/order');

        $this->actingAs($user)
            ->post('/nota/'.$upload->getKey().'/simpan', $payload)
            ->assertSessionHas('error');

        expect(Order::query()->count())->toBe(1);
    }

    public function test_berkas_selain_gambar_atau_pdf_ditolak(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/nota', [
                'berkas' => UploadedFile::fake()->create('nota.txt', 10, 'text/plain'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('berkas');

        $this->assertDatabaseCount('uploads', 0);
    }

    public function test_berkas_nota_asli_dapat_dibuka_dari_halaman_review(): void
    {
        Storage::fake('local');

        $this->app->instance(OcrEngine::class, new FakeOcrEngine);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/nota', [
                'berkas' => UploadedFile::fake()->image('nota-warung.jpg', 400, 600),
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $upload = Upload::query()->firstOrFail();

        $this->actingAs($user)
            ->get('/nota/review/'.$upload->getKey())
            ->assertOk()
            ->assertSee('Buka file asli')
            ->assertSee(route('nota.berkas', $upload), false);

        $this->actingAs($user)
            ->get(route('nota.berkas', $upload))
            ->assertOk();
    }

    public function test_pdf_tanpa_pdftoppm_menghasilkan_status_gagal_dan_pesan_jelas(): void
    {
        Storage::fake('local');

        $this->app->instance(OcrEngine::class, new FakeOcrEngine);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/nota', [
                'berkas' => UploadedFile::fake()->createWithContent(
                    'nota.pdf',
                    "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF",
                ),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('status', 'failed');

        $upload = Upload::query()->firstOrFail();

        expect($upload->status)->toBe(UploadStatus::Failed)
            ->and($upload->error)->toContain('PDF belum didukung');
    }

    public function test_hasil_ocr_kosong_masih_bisa_disimpan_manual(): void
    {
        Storage::fake('local');
        Setting::factory()->create();

        $produk = Product::factory()->create(['nama' => 'Bebek Goreng Original', 'harga' => 35000]);

        $this->app->instance(OcrEngine::class, new FakeOcrEngine(''));

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/nota', [
                'berkas' => UploadedFile::fake()->image('kosong.jpg', 300, 400),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('status', 'done')
            ->assertJsonPath('jumlah_baris', 0);

        $upload = Upload::query()->firstOrFail();

        $this->actingAs($user)
            ->get('/nota/review/'.$upload->getKey())
            ->assertOk()
            ->assertSee('Tidak ada teks yang terbaca');

        $this->actingAs($user)
            ->post('/nota/'.$upload->getKey().'/simpan', [
                'tanggal' => '2026-12-13',
                'tipe' => 'dine_in',
                'metode_bayar' => 'Tunai',
                'items' => [
                    ['name' => $produk->nama, 'ocr_name' => '', 'qty' => 1],
                ],
            ])
            ->assertRedirect('/order');

        expect(Order::query()->count())->toBe(1);
    }

    public function test_llm_dipakai_saat_parser_tidak_menemukan_item(): void
    {
        Storage::fake('local');

        $this->app->instance(OcrEngine::class, new FakeOcrEngine(implode("\n", [
            'Toko Contoh',
            'Barang A',
            'Barang B',
            'Total',
        ])));

        $this->app->instance(ReceiptExtractor::class, new class implements ReceiptExtractor
        {
            public function extract(string $teks): ?array
            {
                return [
                    'tanggal' => '2026-12-13',
                    'items' => [
                        ['nama' => 'Bebek Goreng', 'qty' => 2, 'harga' => 35000, 'total' => 70000],
                        ['nama' => 'Es Teh', 'qty' => 3, 'harga' => 5000, 'total' => 15000],
                    ],
                ];
            }
        });

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/nota', [
                'berkas' => UploadedFile::fake()->image('nota-asing.jpg', 500, 700),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('status', 'done')
            ->assertJsonPath('jumlah_baris', 2);

        $upload = Upload::query()->firstOrFail();

        expect($upload->hasil_json['sumber'])->toBe('llm')
            ->and($upload->hasil_json['tanggal'])->toBe('2026-12-13')
            ->and($upload->hasil_json['rows'])->toHaveCount(2)
            ->and($upload->hasil_json['rows'][0]['ocr_name'])->toBe('Bebek Goreng')
            ->and($upload->hasil_json['rows'][0]['qty'])->toBe(2)
            ->and($upload->hasil_json['rows'][0]['price'])->toBe(35000)
            ->and($upload->hasil_json['rows'][1]['ocr_name'])->toBe('Es Teh')
            ->and($upload->hasil_json['rows'][1]['price'])->toBe(5000);

        $this->actingAs($user)
            ->get('/nota/review/'.$upload->getKey())
            ->assertOk()
            ->assertSee('Dibaca AI');
    }

    public function test_hasil_rule_tetap_dipakai_saat_jumlahnya_cocok_dengan_total_nota(): void
    {
        Storage::fake('local');

        $this->app->instance(OcrEngine::class, new FakeOcrEngine(implode("\n", [
            'UNGGUL MART ANTASARI',
            'KASSA ; 002-IRGI 31,10.24 [19:47]',
            'FINNA ULEG SAMBAL UDANG 10" SX15G/10',
            '1,00 X 814.500 14.500',
            'FINNA ULEG SAMBAL BAWANG 10°SX20G/10',
            '1,00 X 814.500 14.500',
            'WALL"S PADLE POP 55ML LEMON TEA/36',
            '1,00 X 63.000 : 3.000',
            'WALLS 57ML COOKIES & CREAM/42',
            '1,00 X 85.000 5.000',
            'Item : 4 TOTAL :Rp 37.000 =',
            'TUNAI :Rp 50.000',
            'Qty :4 KEMBALI :Rp 13.000',
        ])));

        $this->app->instance(ReceiptExtractor::class, new class implements ReceiptExtractor
        {
            public function extract(string $teks): ?array
            {
                return [
                    'tanggal' => '2024-10-31',
                    'items' => [
                        ['nama' => 'FINNA ULEG SAMBAL UDANG 10" SX15G/10', 'qty' => 1, 'harga' => 814500, 'total' => 814500],
                        ['nama' => 'FINNA ULEG SAMBAL BAWANG 10°SX20G/10', 'qty' => 1, 'harga' => 814500, 'total' => 814500],
                        ['nama' => 'WALL"S PADLE POP 55ML LEMON TEA/36', 'qty' => 1, 'harga' => 63000, 'total' => 63000],
                        ['nama' => 'WALLS 57ML COOKIES & CREAM/42', 'qty' => 1, 'harga' => 85000, 'total' => 85000],
                    ],
                ];
            }
        });

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/nota', [
                'berkas' => UploadedFile::fake()->image('unggul-mart.jpg', 500, 900),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('status', 'done')
            ->assertJsonPath('jumlah_baris', 4);

        $upload = Upload::query()->firstOrFail();

        expect($upload->hasil_json['sumber'])->toBe('rule')
            ->and($upload->hasil_json['rows'][0]['price'])->toBe(14500)
            ->and($upload->hasil_json['rows'][1]['price'])->toBe(14500)
            ->and($upload->hasil_json['rows'][2]['price'])->toBe(3000)
            ->and($upload->hasil_json['rows'][3]['price'])->toBe(5000)
            ->and(collect($upload->hasil_json['rows'])->sum(fn (array $row): int => $row['qty'] * $row['price']))->toBe(37000);
    }

    public function test_llm_dipakai_saat_jumlah_baris_tidak_cocok_dengan_total_nota(): void
    {
        Storage::fake('local');

        $this->app->instance(OcrEngine::class, new FakeOcrEngine(implode("\n", [
            'Toko Contoh',
            'Kopi Susu',
            '1 x 999.999',
            'TOTAL :Rp 10.000',
        ])));

        $this->app->instance(ReceiptExtractor::class, new class implements ReceiptExtractor
        {
            public function extract(string $teks): ?array
            {
                return [
                    'tanggal' => null,
                    'items' => [
                        ['nama' => 'Kopi Susu', 'qty' => 1, 'harga' => 10000, 'total' => 10000],
                    ],
                ];
            }
        });

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/nota', [
                'berkas' => UploadedFile::fake()->image('nota-total-beda.jpg', 500, 700),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('status', 'done')
            ->assertJsonPath('jumlah_baris', 1);

        $upload = Upload::query()->firstOrFail();

        expect($upload->hasil_json['sumber'])->toBe('llm')
            ->and($upload->hasil_json['rows'][0]['ocr_name'])->toBe('Kopi Susu')
            ->and($upload->hasil_json['rows'][0]['price'])->toBe(10000);
    }

    public function test_nota_tulis_tangan_dibaca_vision_lalu_direview_dan_disimpan(): void
    {
        Storage::fake('local');
        Setting::factory()->create();
        config(['catat_bebek.ocr.vision.driver' => 'groq']);

        $bakar = Product::factory()->create(['nama' => 'Bebek Bakar Madu', 'harga' => 39000]);
        $teh = Product::factory()->create(['nama' => 'Es Teh Manis', 'harga' => 5000]);

        $this->app->instance(OcrEngine::class, new FakeOcrEngine('teks tesseract tidak dipakai'));

        $this->app->instance(VisionReceiptExtractor::class, new class implements VisionReceiptExtractor
        {
            public function extract(string $absolutePath): ?array
            {
                return [
                    'tanggal' => '2026-12-15',
                    'pelanggan' => 'Bu Siti',
                    'items' => [
                        ['nama' => 'Bebek Bakar Madu', 'qty' => 1, 'harga' => 39000, 'total' => 39000, 'keyakinan' => 92.0],
                        ['nama' => 'Es Teh Manis', 'qty' => 4, 'harga' => 5000, 'total' => 20000, 'keyakinan' => 55.0],
                    ],
                ];
            }
        });

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/nota', [
                'berkas' => UploadedFile::fake()->image('nota-tangan.jpg', 900, 1200),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('status', 'done')
            ->assertJsonPath('jumlah_baris', 2);

        $upload = Upload::query()->firstOrFail();
        $rows = $upload->hasil_json['rows'];

        expect($upload->hasil_json['sumber'])->toBe('vision')
            ->and($upload->hasil_json['tanggal'])->toBe('2026-12-15')
            ->and($upload->hasil_json['pelanggan'])->toBe('Bu Siti')
            ->and($rows[0]['name'])->toBe($bakar->nama)
            ->and($rows[0]['price'])->toBe(39000)
            ->and($rows[0]['uncertain'])->toBeFalse()
            ->and($rows[1]['name'])->toBe($teh->nama)
            ->and($rows[1]['price'])->toBe(5000)
            ->and($rows[1]['confidence'])->toBeLessThan(90)
            ->and($rows[1]['uncertain'])->toBeTrue();

        $this->actingAs($user)
            ->get('/nota/review/'.$upload->getKey())
            ->assertOk()
            ->assertSee('Dibaca AI')
            ->assertSee('Bu Siti');

        $this->actingAs($user)
            ->post('/nota/'.$upload->getKey().'/simpan', [
                'tanggal' => '2026-12-15',
                'tipe' => 'takeaway',
                'metode_bayar' => 'Tunai',
                'pelanggan' => 'Bu Siti',
                'items' => collect($rows)->map(fn (array $row): array => [
                    'name' => $row['name'],
                    'ocr_name' => $row['ocr_name'],
                    'qty' => $row['qty'],
                ])->all(),
            ])
            ->assertRedirect('/order');

        expect((int) Order::query()->firstOrFail()->total)->toBe(39000 + (4 * 5000));
    }

    public function test_job_process_ocr_upload_berjalan_langsung_dan_bisa_diantrekan(): void
    {
        Storage::fake('local');

        Product::factory()->create(['nama' => 'Bebek Goreng Original', 'harga' => 35000]);

        $this->app->instance(OcrEngine::class, new FakeOcrEngine('Bebek Goreng Original x1 35.000'));

        $file = UploadedFile::fake()->image('nota-job.jpg', 400, 600);
        $path = $file->store('nota', 'local');

        $upload = Upload::query()->create([
            'original_name' => 'nota-job.jpg',
            'file_path' => $path,
            'mime' => 'image/jpeg',
            'status' => UploadStatus::Pending,
        ]);

        expect(new ProcessOcrUpload($upload))->toBeInstanceOf(ShouldQueue::class);

        ProcessOcrUpload::dispatchSync($upload);

        expect($upload->refresh()->status)->toBe(UploadStatus::Done)
            ->and($upload->hasil_json['rows'])->toHaveCount(1);
    }
}
