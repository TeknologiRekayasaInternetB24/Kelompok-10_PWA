<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductAlias;
use App\Services\Ocr\FakeOcrEngine;
use App\Services\OcrParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OcrParserServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_teks_nota_dibaca_menjadi_baris_menu_dan_tanggal(): void
    {
        $goreng = Product::factory()->create(['nama' => 'Bebek Goreng Original', 'harga' => 35000]);
        $bakar = Product::factory()->create(['nama' => 'Bebek Bakar Madu', 'harga' => 39000]);
        Product::factory()->create(['nama' => 'Bebek Sambal Ijo', 'harga' => 37000]);
        Product::factory()->create(['nama' => 'Es Teh Manis', 'harga' => 5000]);

        $hasil = app(OcrParserService::class)->parse(FakeOcrEngine::contohTeks());

        expect($hasil['tanggal'])->toBe('2026-12-13')
            ->and($hasil['rows'])->toHaveCount(4);

        $barisPertama = $hasil['rows'][0];

        expect($barisPertama['name'])->toBe('Bebek Goreng Original')
            ->and($barisPertama['ocr_name'])->toBe('Bebek Goreng Ori')
            ->and($barisPertama['product_id'])->toBe($goreng->getKey())
            ->and($barisPertama['qty'])->toBe(2)
            ->and($barisPertama['price'])->toBe(35000)
            ->and($barisPertama['uncertain'])->toBeFalse();

        $barisKedua = $hasil['rows'][1];

        expect($barisKedua['name'])->toBe('Bebek Bakar Madu')
            ->and($barisKedua['product_id'])->toBe($bakar->getKey())
            ->and($barisKedua['qty'])->toBe(1)
            ->and($barisKedua['price'])->toBe(39000)
            ->and($barisKedua['uncertain'])->toBeTrue();

        expect($hasil['confidence'])->toBeGreaterThan(0.0);
    }

    public function test_alias_produk_membuat_pencocokan_menjadi_yakin(): void
    {
        $bakar = Product::factory()->create(['nama' => 'Bebek Bakar Madu', 'harga' => 39000]);
        $parser = app(OcrParserService::class);

        $parser->simpanAlias('Bbk Bkr Mdu', $bakar);

        $hasil = $parser->cocokkanProduk('Bbk Bkr Mdu');

        expect($hasil['product']?->getKey())->toBe($bakar->getKey())
            ->and($hasil['confidence'])->toBe(100.0)
            ->and(ProductAlias::query()->where('alias', 'bbk bkr mdu')->exists())->toBeTrue();
    }

    public function test_produk_yang_tidak_dikenali_tetap_muncul_sebagai_baris_manual(): void
    {
        Product::factory()->create(['nama' => 'Bebek Goreng Original']);

        $hasil = app(OcrParserService::class)->parse('Menu Aneh Sekali x2 50.000');

        expect($hasil['rows'])->toHaveCount(1)
            ->and($hasil['rows'][0]['product_id'])->toBeNull()
            ->and($hasil['rows'][0]['uncertain'])->toBeTrue()
            ->and($hasil['rows'][0]['qty'])->toBe(2)
            ->and($hasil['rows'][0]['price'])->toBe(25000);
    }

    public function test_header_footer_dan_baris_qty_terpisah_dibaca_sebagai_item_saja(): void
    {
        $teks = implode("\n", [
            'ALFAMART JOGJA',
            'Jl. Kenangan',
            'Jogja',
            '18,7.2024 08:48',
            'Cimory',
            '1x 2,000 2,000',
            'Frestea Madu',
            '1x 9,000 9,000',
            'Ice Cream Aice',
            '1x 5.000 5.000',
            'Total Rp16.000',
            'Tunai Rp16.000',
            'Terima kasih',
        ]);

        $hasil = app(OcrParserService::class)->parse($teks);

        expect($hasil['tanggal'])->toBe('2024-07-18')
            ->and($hasil['rows'])->toHaveCount(3)
            ->and($hasil['rows'][0]['ocr_name'])->toBe('Cimory')
            ->and($hasil['rows'][0]['qty'])->toBe(1)
            ->and($hasil['rows'][0]['price'])->toBe(2000)
            ->and($hasil['rows'][1]['ocr_name'])->toBe('Frestea Madu')
            ->and($hasil['rows'][1]['price'])->toBe(9000)
            ->and($hasil['rows'][2]['ocr_name'])->toBe('Ice Cream Aice')
            ->and($hasil['rows'][2]['price'])->toBe(5000);
    }

    public function test_baris_total_menghentikan_pembacaan_dan_footer_tidak_menjadi_item(): void
    {
        $teks = implode("\n", [
            'WARUNG BEBEK SONGKEM',
            'Nota #18 - 13/12/2026 18:45',
            'Bebek Goreng Ori x2 70.000',
            'TOTAL 70.000',
            'Kasir: Sinta',
            'Lunas',
        ]);

        $hasil = app(OcrParserService::class)->parse($teks);

        expect($hasil['rows'])->toHaveCount(1)
            ->and($hasil['rows'][0]['ocr_name'])->toBe('Bebek Goreng Ori')
            ->and($hasil['rows'][0]['qty'])->toBe(2);
    }

    public function test_nomor_urut_satuan_lusin_dan_baris_qty_digabung_menjadi_item(): void
    {
        $teks = implode("\n", [
            'Toko Contoh',
            '2023-08-02 08:50:32',
            '1. Indomie Goreng',
            '1 lusin x 36,000 Rp 36.000',
            '2. Fruit Tea Apple',
            '1 500 mi x 7,000 Rp 7.000',
            '3. Belfood Sosis Bakar',
            '1 x 27,000 Rp 27.000',
            'Total QTY: 14',
            'Sub Total Rp 70.000',
        ]);

        $hasil = app(OcrParserService::class)->parse($teks);

        expect($hasil['rows'])->toHaveCount(3)
            ->and($hasil['rows'][0]['ocr_name'])->toBe('Indomie Goreng')
            ->and($hasil['rows'][0]['qty'])->toBe(12)
            ->and($hasil['rows'][0]['price'])->toBe(3000)
            ->and($hasil['rows'][1]['ocr_name'])->toBe('Fruit Tea Apple')
            ->and($hasil['rows'][1]['qty'])->toBe(1)
            ->and($hasil['rows'][1]['price'])->toBe(7000)
            ->and($hasil['rows'][2]['ocr_name'])->toBe('Belfood Sosis Bakar')
            ->and($hasil['rows'][2]['price'])->toBe(27000);
    }

    public function test_nomor_telepon_tidak_dibaca_sebagai_item(): void
    {
        $teks = implode("\n", [
            'ALFAMART JOGJA',
            'Jl. Kenangan',
            'Jogja',
            '08397482139 :',
            'Cimory',
            '1x 2.000 2.000',
            'Total Rp2.000',
        ]);

        $hasil = app(OcrParserService::class)->parse($teks);

        expect($hasil['rows'])->toHaveCount(1)
            ->and($hasil['rows'][0]['ocr_name'])->toBe('Cimory')
            ->and($hasil['rows'][0]['price'])->toBe(2000);
    }

    public function test_singkatan_bbk_gr_cocok_dengan_bebek_goreng(): void
    {
        $goreng = Product::factory()->create(['nama' => 'Bebek Goreng', 'harga' => 35000]);
        Product::factory()->create(['nama' => 'Bebek Bakar', 'harga' => 39000]);

        $hasil = app(OcrParserService::class)->cocokkanProduk('bbk gr');

        expect($hasil['product']?->getKey())->toBe($goreng->getKey())
            ->and($hasil['confidence'])->toBeGreaterThanOrEqual(OcrParserService::AMBANG_COCOK);
    }

    public function test_nama_produk_ambigu_tidak_langsung_dipilih(): void
    {
        Product::factory()->create(['nama' => 'Bebek Goreng']);
        Product::factory()->create(['nama' => 'Bebek Bakar']);

        $hasil = app(OcrParserService::class)->cocokkanProduk('Bebek');

        expect($hasil['product'])->toBeNull()
            ->and($hasil['confidence'])->toBeGreaterThan(0.0);
    }

    public function test_harga_nota_berbeda_memakai_harga_menu_dan_memberi_catatan(): void
    {
        $goreng = Product::factory()->create(['nama' => 'Bebek Goreng', 'harga' => 28000]);

        $hasil = app(OcrParserService::class)->parse('Bebek Goreng x1 31.000');

        expect($hasil['rows'][0]['product_id'])->toBe($goreng->getKey())
            ->and($hasil['rows'][0]['price'])->toBe(28000)
            ->and($hasil['rows'][0]['note'])->toContain('Harga nota Rp31.000');
    }

    public function test_baris_qty_yang_mendahului_nama_tetap_digabung(): void
    {
        $teks = implode("\n", [
            '1x 2.000 2.000',
            'Cimory',
            'Total Rp2.000',
        ]);

        $hasil = app(OcrParserService::class)->parse($teks);

        expect($hasil['rows'])->toHaveCount(1)
            ->and($hasil['rows'][0]['ocr_name'])->toBe('Cimory')
            ->and($hasil['rows'][0]['qty'])->toBe(1)
            ->and($hasil['rows'][0]['price'])->toBe(2000);
    }

    public function test_nama_qty_dan_harga_dalam_satu_baris(): void
    {
        $hasil = app(OcrParserService::class)->parse('Cimory 2x 2.000 4.000');

        expect($hasil['rows'])->toHaveCount(1)
            ->and($hasil['rows'][0]['ocr_name'])->toBe('Cimory')
            ->and($hasil['rows'][0]['qty'])->toBe(2)
            ->and($hasil['rows'][0]['price'])->toBe(2000);
    }

    public function test_format_struk_qty_di_depan_nama_dan_tanggal_inggris(): void
    {
        $teks = implode("\n", [
            'BreadTalk',
            'RUKO SUMMARECON BEKASI',
            'Check No : 606',
            '10 May 19 16:32:47',
            '1 Bread Butter Pudding Na 11,500',
            '1 Cream Bruille 14,000',
            '1 Choco Croissant 10,500',
            '1 Bank Of Chocolat 7,500',
            'le 43,500',
            'ele 13,500',
            'CLOSED 10 May 19 16:33:20',
        ]);

        $hasil = app(OcrParserService::class)->parse($teks);

        expect($hasil['tanggal'])->toBe('2019-05-10')
            ->and($hasil['rows'])->toHaveCount(4)
            ->and($hasil['rows'][0]['ocr_name'])->toBe('Bread Butter Pudding Na')
            ->and($hasil['rows'][0]['price'])->toBe(11500)
            ->and($hasil['rows'][1]['ocr_name'])->toBe('Cream Bruille')
            ->and($hasil['rows'][1]['price'])->toBe(14000)
            ->and($hasil['rows'][2]['ocr_name'])->toBe('Choco Croissant')
            ->and($hasil['rows'][2]['price'])->toBe(10500)
            ->and($hasil['rows'][3]['ocr_name'])->toBe('Bank Of Chocolat')
            ->and($hasil['rows'][3]['price'])->toBe(7500);
    }

    public function test_format_kasir_dengan_kode_qty_harga_dan_total(): void
    {
        $teks = implode("\n", [
            'Nama Toko Anda',
            'Jl. Dian Sastro gang Sandra Dewi No. 123',
            'Nama qty Harga Total',
            'Eskulin Mist Col 12 5 10,300 51,500',
            'Eskulin Splash Col 8 7,900 63,200',
            'Total-- 4 -~item(s). Rp. 201,000,-',
            '13/06/2011 18:40 Opr: Master',
        ]);

        $hasil = app(OcrParserService::class)->parse($teks);

        expect($hasil['rows'])->toHaveCount(2)
            ->and($hasil['rows'][0]['ocr_name'])->toBe('Eskulin Mist Col')
            ->and($hasil['rows'][0]['qty'])->toBe(5)
            ->and($hasil['rows'][0]['price'])->toBe(10300)
            ->and($hasil['rows'][1]['ocr_name'])->toBe('Eskulin Splash Col')
            ->and($hasil['rows'][1]['qty'])->toBe(8)
            ->and($hasil['rows'][1]['price'])->toBe(7900);
    }

    public function test_format_apotek_qty_desimal_dan_harga_desimal(): void
    {
        $teks = implode("\n", [
            'Apotek CCA',
            'Tanggal 31-07-2024',
            'SuneeEnssccesce eseccsanesseas SSESESS Rs | 00',
            'Microlax itube',
            '1,00 x 24.600,00 24.600,00 RU AREA',
            '1 item TOTAL 24.500.00 ang-baran',
            'GRAND TOTAL : 24.500,00',
            'Terima kasih atas kunjungan anda',
        ]);

        $hasil = app(OcrParserService::class)->parse($teks);

        expect($hasil['tanggal'])->toBe('2024-07-31')
            ->and($hasil['rows'])->toHaveCount(1)
            ->and($hasil['rows'][0]['ocr_name'])->toBe('Microlax itube')
            ->and($hasil['rows'][0]['qty'])->toBe(1)
            ->and($hasil['rows'][0]['price'])->toBe(24600);
    }

    public function test_baris_qty_kali_dua_nominal_memakai_nominal_terakhir_sebagai_total(): void
    {
        $teks = implode("\n", [
            'UNGGUL MART ANTASARI',
            'TRANS : 002-194709001',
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
        ]);

        $parser = app(OcrParserService::class);
        $hasil = $parser->parse($teks);

        expect($parser->totalNota($teks))->toBe(37000)
            ->and($hasil['tanggal'])->toBe('2024-10-31')
            ->and($hasil['rows'])->toHaveCount(4)
            ->and($hasil['rows'][0]['ocr_name'])->toBe('FINNA ULEG SAMBAL UDANG 10" SX15G/10')
            ->and($hasil['rows'][0]['qty'])->toBe(1)
            ->and($hasil['rows'][0]['price'])->toBe(14500)
            ->and($hasil['rows'][1]['price'])->toBe(14500)
            ->and($hasil['rows'][2]['price'])->toBe(3000)
            ->and($hasil['rows'][3]['price'])->toBe(5000)
            ->and(collect($hasil['rows'])->sum(fn (array $row): int => $row['qty'] * $row['price']))->toBe(37000);
    }
}
