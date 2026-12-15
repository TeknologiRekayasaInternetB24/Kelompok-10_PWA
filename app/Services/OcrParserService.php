<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductAlias;
use Carbon\Carbon;
use Illuminate\Support\Str;

class OcrParserService
{
    /**
     * Ambang batas keyakinan agar baris tidak perlu diperiksa manual.
     */
    public const AMBANG_YAKIN = 90.0;

    /**
     * Ambang batas minimal agar kandidat produk dianggap cocok.
     */
    public const AMBANG_COCOK = 70.0;

    /**
     * Nominal terkecil yang masih dianggap harga, bukan nomor meja atau qty.
     */
    private const HARGA_MIN = 100;

    /**
     * Nominal terbesar yang masih wajar untuk satu baris nota warung.
     */
    private const HARGA_MAX = 10_000_000;

    /**
     * Skor minimal agar nama tanpa harga tetap dianggap item.
     */
    private const SKOR_NAMA_SAJA = 80.0;

    /**
     * Baca teks mentah OCR menjadi baris menu dan tanggal nota.
     *
     * Hanya baris item yang diambil. Header toko, alamat, tanggal, kasir,
     * total, dan footer pembayaran diabaikan. Nama menu yang terpisah dari
     * baris "1x 2.000" digabung menjadi satu baris.
     *
     * @return array{tanggal: ?string, rows: array<int, array<string, mixed>>, confidence: float}
     */
    public function parse(string $teks): array
    {
        return $this->bentukHasil(
            $this->ekstrakItem($teks),
            $this->cariTanggal($teks),
        );
    }

    /**
     * Susun baris review dari item yang sudah diekstrak. Dipakai parser aturan
     * maupun ekstraktor LLM agar pencocokan produk dan catatan tetap sama.
     *
     * @param  array<int, array{nama: string, qty: ?int, harga: ?int, total: ?int, keyakinan?: ?float}>  $items
     * @return array{tanggal: ?string, rows: array<int, array<string, mixed>>, confidence: float}
     */
    public function bentukHasil(array $items, ?string $tanggal = null, bool $ketat = false): array
    {
        $rows = [];

        foreach ($items as $item) {
            $nama = $this->bersihkanNama((string) ($item['nama'] ?? ''));

            if ($nama === '' || ! $this->layakJadiBaris($nama)) {
                continue;
            }

            if ($ketat && (
                $this->barisHeader($nama)
                || $this->barisPenutup($nama)
                || $this->sampahOcr($nama)
                || ! $this->namaCukupJelas($nama)
            )) {
                continue;
            }

            $rows[] = $this->buatBaris([
                'nama' => $nama,
                'qty' => $item['qty'] ?? null,
                'harga' => $item['harga'] ?? null,
                'total' => $item['total'] ?? null,
                'keyakinan' => $item['keyakinan'] ?? null,
            ], count($rows) + 1);
        }

        $confidence = $rows === []
            ? 0.0
            : round(collect($rows)->avg('confidence'), 1);

        return [
            'tanggal' => $tanggal,
            'rows' => $rows,
            'confidence' => $confidence,
        ];
    }

    /**
     * Baca total belanja dari teks OCR. Dipakai untuk memeriksa apakah jumlah
     * baris konsisten dengan total yang tercetak di nota.
     */
    public function totalNota(string $teks): ?int
    {
        $total = null;

        foreach (preg_split('/\r\n|\r|\n/', $teks) ?: [] as $mentah) {
            $baris = trim(preg_replace('/\s+/u', ' ', $mentah) ?? '');

            if ($baris === '') {
                continue;
            }

            if (preg_match('/\b(?:grand\s*total|subtotal|total|jumlah)\b\s*[:.=]?\s*(?:rp\.?\s*)?(\d[\d.,]*)/iu', $baris, $cocok) !== 1) {
                continue;
            }

            $nilai = $this->parseHarga($cocok[1]);

            if ($nilai !== null && $nilai >= self::HARGA_MIN && $nilai <= self::HARGA_MAX) {
                $total = $nilai;
            }
        }

        return $total;
    }

    /**
     * Cocokkan nama menu hasil OCR dengan produk memakai nama, alias, dan
     * kemiripan teks. Mengembalikan produk terbaik beserta skor 0-100.
     *
     * @return array{product: ?Product, confidence: float}
     */
    public function cocokkanProduk(string $nama): array
    {
        $normal = $this->normalisasi($nama);

        if ($normal === '') {
            return ['product' => null, 'confidence' => 0.0];
        }

        $produk = Product::query()->with('aliases')->orderBy('nama')->get();

        foreach ($produk as $item) {
            foreach ($item->aliases as $alias) {
                if ($this->normalisasi($alias->alias) === $normal) {
                    return ['product' => $item, 'confidence' => 100.0];
                }
            }
        }

        foreach ($produk as $item) {
            if ($this->normalisasi($item->nama) === $normal) {
                return ['product' => $item, 'confidence' => 100.0];
            }
        }

        $terbaik = null;
        $skorTerbaik = 0.0;
        $seri = false;

        foreach ($produk as $item) {
            $kandidat = $this->normalisasi($item->nama);
            $skor = $this->skorKemiripan($normal, $kandidat);

            if ($skor > $skorTerbaik + 0.05) {
                $skorTerbaik = $skor;
                $terbaik = $item;
                $seri = false;
            } elseif (abs($skor - $skorTerbaik) < 0.05 && $terbaik !== null && $item->getKey() !== $terbaik->getKey()) {
                $seri = true;
            }
        }

        if ($skorTerbaik < self::AMBANG_COCOK || $seri) {
            return ['product' => null, 'confidence' => round($skorTerbaik, 1)];
        }

        return ['product' => $terbaik, 'confidence' => round($skorTerbaik, 1)];
    }

    /**
     * Simpan koreksi nama OCR sebagai alias produk agar bacaan berikutnya
     * langsung dikenali.
     */
    public function simpanAlias(string $namaOcr, Product $product): void
    {
        $alias = $this->normalisasi($namaOcr);

        if ($alias === '' || $alias === $this->normalisasi($product->nama)) {
            return;
        }

        ProductAlias::query()->updateOrCreate(
            ['alias' => $alias],
            ['product_id' => $product->getKey()],
        );
    }

    /**
     * Kumpulkan baris item dari teks OCR.
     *
     * Nama menu disimpan sebagai pending sampai ditemukan baris qty/harga.
     * Baris tanpa bukti harga hanya dipakai jika namanya sangat cocok dengan
     * produk, sehingga header dan footer struk tidak ikut menjadi item.
     *
     * @return array<int, array{nama: string, qty: ?int, harga: ?int, total: ?int}>
     */
    private function ekstrakItem(string $teks): array
    {
        $items = [];
        $pending = null;
        $pendingDetail = null;

        foreach (preg_split('/\r\n|\r|\n/', $teks) ?: [] as $mentah) {
            $baris = $this->rapikanBaris($mentah);

            if ($baris === '') {
                continue;
            }

            if ($this->barisPenutup($baris)) {
                if ($pending !== null) {
                    $this->tambahkanNamaSaja($items, $pending);
                }

                break;
            }

            if ($this->barisTanggalAtauWaktu($baris)) {
                $pending = null;
                $pendingDetail = null;

                continue;
            }

            $detail = $this->parseDetail($baris);

            if ($detail !== null) {
                if ($pending !== null) {
                    $items[] = [
                        'nama' => $pending,
                        'qty' => $detail['qty'],
                        'harga' => $detail['harga'],
                        'total' => $detail['total'],
                    ];
                    $pending = null;
                } elseif ($detail['qty'] !== null && $detail['harga'] !== null) {
                    $pendingDetail = $detail;
                }

                continue;
            }

            if ($this->sampahOcr($baris) || $this->barisHeader($baris)) {
                $pending = null;
                $pendingDetail = null;

                continue;
            }

            $inline = $this->parseItemInline($baris);

            if ($inline !== null) {
                if ($pending !== null) {
                    $inline = $this->gabungNama($pending, $inline);
                }

                $items[] = $inline;
                $pending = null;
                $pendingDetail = null;

                continue;
            }

            $nama = $this->bersihkanNama($baris);

            if (! $this->layakJadiBaris($nama)) {
                $pending = null;
                $pendingDetail = null;

                continue;
            }

            if ($pendingDetail !== null) {
                $items[] = [
                    'nama' => $nama,
                    'qty' => $pendingDetail['qty'],
                    'harga' => $pendingDetail['harga'],
                    'total' => $pendingDetail['total'],
                ];
                $pendingDetail = null;

                continue;
            }

            if ($pending !== null) {
                $gabungan = $this->bersihkanNama($pending.' '.$nama);

                if ($this->cocokProdukKuat($gabungan)) {
                    $pending = $gabungan;

                    continue;
                }

                $this->tambahkanNamaSaja($items, $pending);
            }

            $pending = $nama;
        }

        if ($pending !== null) {
            $this->tambahkanNamaSaja($items, $pending);
        }

        return array_values(array_filter(
            $items,
            fn (array $item): bool => $this->namaCukupJelas($item['nama']) || $this->cocokProdukKuat($item['nama']),
        ));
    }

    /**
     * Nama item harus cukup jelas: minimal empat huruf atau terdiri dari dua
     * kata. Nama pendek tetap diterima jika cocok kuat dengan produk.
     */
    private function namaCukupJelas(string $nama): bool
    {
        $kata = array_values(array_filter(preg_split('/\s+/u', trim($nama)) ?: []));
        $huruf = mb_strlen(preg_replace('/[^a-z]/iu', '', $nama) ?? '');

        return $huruf >= 4 || count($kata) >= 2;
    }

    /**
     * Ubah satu item hasil ekstraksi menjadi baris review.
     *
     * @param  array{nama: string, qty: ?int, harga: ?int, total: ?int, keyakinan?: ?float}  $item
     * @return array<string, mixed>
     */
    private function buatBaris(array $item, int $id): array
    {
        $nama = $this->bersihkanNama($item['nama']);
        $cocokProduk = $this->cocokkanProduk($nama);
        $product = $cocokProduk['product'];
        $confidence = $cocokProduk['confidence'];
        $qty = $item['qty'];
        $harga = $item['harga'];
        $total = $item['total'];
        $catatanHarga = null;

        if ($qty === null || $qty < 1) {
            $qty = 1;
            $confidence -= 5;
        }

        if ($product !== null) {
            $hargaProduk = (int) $product->harga;
            $totalProduk = $hargaProduk * $qty;

            if ($harga === null) {
                $harga = $hargaProduk;
                $total = $totalProduk;
                $confidence -= 10;
            } elseif ($harga === $hargaProduk || $total === $totalProduk || $harga === $totalProduk) {
                $harga = $hargaProduk;
                $total = $totalProduk;
            } else {
                $catatanHarga = sprintf(
                    'Harga nota %s, harga menu %s.',
                    $this->rupiah($harga),
                    $this->rupiah($hargaProduk),
                );
                $harga = $hargaProduk;
                $total = $totalProduk;
                $confidence -= 15;
            }
        }

        $keyakinanBacaan = $item['keyakinan'] ?? null;

        if (is_numeric($keyakinanBacaan)) {
            $confidence = min($confidence, (float) $keyakinanBacaan);
        }

        $confidence = max(0.0, min(100.0, round($confidence, 1)));
        $uncertain = $product === null || $confidence < self::AMBANG_YAKIN;

        return [
            'id' => $id,
            'name' => $product?->nama ?? $nama,
            'ocr_name' => $nama,
            'product_id' => $product?->getKey(),
            'qty' => $qty,
            'price' => $harga ?? 0,
            'confidence' => $confidence,
            'uncertain' => $uncertain,
            'note' => $this->catatan($nama, $product, $confidence, $catatanHarga),
        ];
    }

    /**
     * Gabungkan nama yang terpotong dengan nama item pada baris berikutnya
     * bila gabungannya lebih cocok dengan produk.
     *
     * @param  array{nama: string, qty: ?int, harga: ?int, total: ?int}  $inline
     * @return array{nama: string, qty: ?int, harga: ?int, total: ?int}
     */
    private function gabungNama(string $pending, array $inline): array
    {
        $gabungan = $this->bersihkanNama($pending.' '.$inline['nama']);

        if (! $this->layakJadiBaris($gabungan)) {
            return $inline;
        }

        $skorGabungan = $this->cocokkanProduk($gabungan)['confidence'];
        $skorInline = $this->cocokkanProduk($inline['nama'])['confidence'];

        if ($skorGabungan >= max($skorInline, self::AMBANG_COCOK)) {
            $inline['nama'] = $gabungan;
        }

        return $inline;
    }

    /**
     * Tambahkan nama tanpa harga hanya jika sangat cocok dengan produk.
     *
     * @param  array<int, array{nama: string, qty: ?int, harga: ?int, total: ?int}>  $items
     */
    private function tambahkanNamaSaja(array &$items, string $nama): void
    {
        $cocok = $this->cocokkanProduk($nama);

        if ($cocok['product'] === null || $cocok['confidence'] < self::SKOR_NAMA_SAJA) {
            return;
        }

        $items[] = [
            'nama' => $nama,
            'qty' => null,
            'harga' => null,
            'total' => null,
        ];
    }

    private function cocokProdukKuat(string $nama): bool
    {
        $cocok = $this->cocokkanProduk($nama);

        return $cocok['product'] !== null && $cocok['confidence'] >= self::SKOR_NAMA_SAJA;
    }

    /**
     * @return array{nama: string, qty: ?int, harga: ?int, total: ?int}|null
     */
    private function parseItemInline(string $baris): ?array
    {
        if (preg_match(
            '/^(?<nama>[a-z][a-z\s.\'&\/()-]*?)\s+(?<angka>\d[\d.,]*(?:\s+\d[\d.,]*){2,3})$/iu',
            $baris,
            $cocok,
        ) === 1) {
            $nama = $this->bersihkanNama($cocok['nama']);
            $angka = array_values(array_filter(preg_split('/\s+/u', trim($cocok['angka'])) ?: []));

            if (count($angka) === 4) {
                array_shift($angka);
            }

            if (count($angka) === 3 && $this->layakJadiBaris($nama)) {
                $qty = (int) $angka[0];
                $harga = $this->parseHarga($angka[1]);
                $total = $this->parseHarga($angka[2]);

                if (
                    $qty >= 1 && $qty <= 999
                    && $harga !== null && $harga >= self::HARGA_MIN && $harga <= self::HARGA_MAX
                    && $total !== null && $total >= self::HARGA_MIN && $total <= self::HARGA_MAX
                    && $qty * $harga === $total
                ) {
                    return [
                        'nama' => $nama,
                        'qty' => $qty,
                        'harga' => $harga,
                        'total' => $total,
                    ];
                }
            }
        }

        if (preg_match(
            '/^(?<qty>\d{1,3})\s+(?<nama>[a-z][^\d]*?)\s+(?:Rp\.?\s*)?(?<nominal1>[\d.,]+)(?:\s+(?:Rp\.?\s*)?(?<nominal2>[\d.,]+))?$/iu',
            $baris,
            $cocok,
        ) === 1) {
            $nama = $this->bersihkanNama($cocok['nama']);
            $qty = (int) $cocok['qty'];
            $nominal1 = $this->parseHarga($cocok['nominal1']);
            $nominal2 = isset($cocok['nominal2']) && $cocok['nominal2'] !== ''
                ? $this->parseHarga($cocok['nominal2'])
                : null;

            if ($this->layakJadiBaris($nama) && $nominal1 !== null && $nominal1 >= self::HARGA_MIN && $nominal1 <= self::HARGA_MAX) {
                if ($nominal2 !== null && $nominal2 >= self::HARGA_MIN && $nominal2 <= self::HARGA_MAX) {
                    return [
                        'nama' => $nama,
                        'qty' => $qty,
                        'harga' => $nominal1,
                        'total' => $nominal2,
                    ];
                }

                return $this->susunItem($nama, $qty, $nominal1, true);
            }
        }

        if (preg_match(
            '/^(?<nama>.+?)\s+(?<qty>\d{1,3})\s*[xX@%]\s*(?<nominal1>(?:Rp\.?\s*)?[\d.,]+)(?:\s+(?<nominal2>(?:Rp\.?\s*)?[\d.,]+))?$/u',
            $baris,
            $cocok,
        ) === 1) {
            $nama = $this->bersihkanNama($cocok['nama']);
            $qty = (int) $cocok['qty'];
            $harga = $this->parseHarga($cocok['nominal1']);
            $total = isset($cocok['nominal2']) && $cocok['nominal2'] !== ''
                ? $this->parseHarga($cocok['nominal2'])
                : null;

            if (
                $this->layakJadiBaris($nama)
                && $harga !== null && $harga >= self::HARGA_MIN && $harga <= self::HARGA_MAX
            ) {
                if ($total !== null && $total >= self::HARGA_MIN && $total <= self::HARGA_MAX) {
                    return [
                        'nama' => $nama,
                        'qty' => $qty,
                        'harga' => $harga,
                        'total' => $total,
                    ];
                }

                return $this->susunItem($nama, $qty, $harga, false);
            }
        }

        $pola = [
            '/^(?<nama>.+?)\s+[xX@%]\s*(?<qty>\d{1,3})(?:\s+(?<nominal>(?:Rp\.?\s*)?[\d.,]+))?$/u' => true,
            '/^(?<nama>.+?)\s+(?<qty>\d{1,3})\s*[xX@%]\s*(?<nominal>(?:Rp\.?\s*)?[\d.,]+)$/u' => false,
            '/^(?<nama>.+?)\s+(?<qty>\d{1,3})\s+(?<nominal>(?:Rp\.?\s*)?[\d.,]+)$/u' => true,
            '/^(?<nama>.+?)\s+(?<nominal>(?:Rp\.?\s*)?[\d.,]+)$/u' => false,
        ];

        foreach ($pola as $regex => $nominalTotal) {
            if (preg_match($regex, $baris, $cocok) !== 1) {
                continue;
            }

            $nama = $this->bersihkanNama($cocok['nama']);
            $qty = isset($cocok['qty']) && $cocok['qty'] !== ''
                ? (int) $cocok['qty']
                : null;
            $mentahNominal = $cocok['nominal'] ?? '';
            $nominal = $mentahNominal !== '' ? $this->parseHarga($mentahNominal) : null;

            if (! $this->layakJadiBaris($nama)) {
                continue;
            }

            if ($mentahNominal !== '' && ($nominal === null || $nominal < self::HARGA_MIN || $nominal > self::HARGA_MAX)) {
                continue;
            }

            return $this->susunItem($nama, $qty, $nominal, $nominalTotal);
        }

        if (preg_match('/^(?<nama>.+?)\s+(?<qty>\d{1,3})$/u', $baris, $cocok) === 1) {
            $nama = $this->bersihkanNama($cocok['nama']);

            if ($this->layakJadiBaris($nama) && $this->cocokProdukKuat($nama)) {
                return $this->susunItem($nama, (int) $cocok['qty'], null, false);
            }
        }

        return null;
    }

    /**
     * @return array{qty: ?int, harga: ?int, total: ?int}|null
     */
    private function parseDetail(string $baris): ?array
    {
        $satuan = 'lusin|kodi|gros|rim|pcs|buah|biji|pack|botol|gelas|porsi|ekor|liter|ltr|kg|gram|ml|mi|l|box|bungkus|sachet|dus|\d{1,4}\s*(?:ml|mi|gr|g|kg)';

        if (preg_match(
            '/^(?<qty>\d{1,3}(?:[.,]\d{1,2})?)\s*(?:(?<satuan>'.$satuan.'))?\s*[xX@%]\s*(?<nominal1>[\d.,]+)(?:\s*[:;=]?\s*(?:Rp\.?\s*)?(?<nominal2>[\d.,]+))?(?:\s+[a-z][a-z\s.\-]*)?$/iu',
            $baris,
            $cocok,
        ) === 1) {
            $qtyAsli = max(1, (int) round((float) str_replace(',', '.', $cocok['qty'])));
            $pengali = $this->pengaliSatuan($cocok['satuan'] ?? '');
            $nominal1 = $this->parseHarga($cocok['nominal1']);
            $nominal2 = isset($cocok['nominal2']) && $cocok['nominal2'] !== ''
                ? $this->parseHarga($cocok['nominal2'])
                : null;

            if ($nominal2 !== null) {
                // Nominal paling kanan adalah total baris. Hitung harga
                // satuan dari total agar digit nyasar di nominal kiri tidak
                // ikut terbaca (mis. "1,00 X 814.500 14.500").
                $total = $nominal2;
                $harga = $total % $qtyAsli === 0 ? intdiv($total, $qtyAsli) : $nominal1;
            } else {
                $harga = $nominal1;
                $total = $harga !== null ? $harga * $qtyAsli : null;
            }

            if ($harga === null && $total === null) {
                return null;
            }

            if (($harga !== null && $harga > self::HARGA_MAX) || ($total !== null && $total > self::HARGA_MAX)) {
                return null;
            }

            if ($harga !== null && $pengali > 1 && $harga % $pengali === 0) {
                $harga = intdiv($harga, $pengali);
            }

            return [
                'qty' => min(999, $qtyAsli * $pengali),
                'harga' => $harga !== null && $harga >= self::HARGA_MIN ? $harga : null,
                'total' => $total !== null && $total >= self::HARGA_MIN ? $total : null,
            ];
        }

        if (preg_match('/^(?:Rp\.?\s*)?(?<nominal>[\d.,]+)$/u', $baris, $cocok) === 1) {
            $nominal = $this->parseHarga($cocok['nominal']);

            if ($nominal === null || $nominal < self::HARGA_MIN || $nominal > self::HARGA_MAX) {
                return null;
            }

            return ['qty' => null, 'harga' => $nominal, 'total' => $nominal];
        }

        return null;
    }

    private function pengaliSatuan(string $satuan): int
    {
        return match (Str::lower(trim($satuan))) {
            'lusin' => 12,
            'kodi' => 20,
            'gros' => 144,
            'rim' => 500,
            default => 1,
        };
    }

    /**
     * @return array{nama: string, qty: ?int, harga: ?int, total: ?int}
     */
    private function susunItem(string $nama, ?int $qty, ?int $nominal, bool $nominalTotal): array
    {
        $qty = $qty !== null && $qty > 0 ? $qty : null;

        if ($nominal === null) {
            return ['nama' => $nama, 'qty' => $qty, 'harga' => null, 'total' => null];
        }

        if ($qty !== null && $qty > 1 && $nominalTotal) {
            return $nominal % $qty === 0
                ? ['nama' => $nama, 'qty' => $qty, 'harga' => intdiv($nominal, $qty), 'total' => $nominal]
                : ['nama' => $nama, 'qty' => $qty, 'harga' => $nominal, 'total' => $nominal * $qty];
        }

        return [
            'nama' => $nama,
            'qty' => $qty,
            'harga' => $nominal,
            'total' => $qty !== null ? $nominal * $qty : $nominal,
        ];
    }

    private function rapikanBaris(string $baris): string
    {
        $baris = str_replace(["\u{00A0}", "\t"], ' ', $baris);
        $baris = preg_replace('/\s+/u', ' ', $baris) ?? '';
        $baris = trim($baris, " \t\n\r\0\x0B|");

        $baris = preg_replace('/^(?:tx|lx|ix)\s+/iu', '1x ', $baris) ?? $baris;
        $baris = preg_replace('/^(\d{1,3})\s*%\s*/u', '${1}x ', $baris) ?? $baris;

        return $baris;
    }

    private function sampahOcr(string $baris): bool
    {
        if (preg_match('/^(?:estimating|warning|detected|resolution|image|page|block|paragraph|line|word|char)\b/iu', $baris) === 1) {
            return true;
        }

        $huruf = preg_replace('/[^a-z]/iu', '', $baris) ?? '';

        return mb_strlen($huruf) < 2;
    }

    private function barisPenutup(string $baris): bool
    {
        return preg_match(
            '/^(?:total|subtotal|grand\s*total|jumlah|bayar|pembayaran|tunai|cash|kembali|kembalian|lunas|qris|debit|kredit|transfer)\b/iu',
            $baris,
        ) === 1;
    }

    private function barisTanggalAtauWaktu(string $baris): bool
    {
        return preg_match('/\b\d{1,2}[\/\-.,]\d{1,2}[\/\-.,]\d{2,4}\b/u', $baris) === 1
            || preg_match('/\b\d{4}-\d{2}-\d{2}\b/u', $baris) === 1
            || preg_match('/\b\d{1,2}:\d{2}(?::\d{2})?\b/u', $baris) === 1;
    }

    private function barisHeader(string $baris): bool
    {
        $awalan = '/^(?:nota|invoice|struk|receipt|kasir|pramuniaga|tanggal|waktu|jam|alamat|jl\.?|jalan|telp|telepon|hp|wa|whatsapp|email|npwp|member|poin|promo|voucher|hemat|diskon|potongan|pajak|ppn|dpp|service|biaya|admin|shift|check|item|barang|no\.?|nomor|kode|barcode|alfamart|alfamidi|indomaret|superindo|hypermart|transmart|carrefour|giant|warung|rumah\s*makan|resto|restoran|cafe|kafe)\b/iu';

        $frasa = '/\b(?:terima\s*kasih|selamat\s*datang|barang\s+yang\s+sudah\s+dibeli|tidak\s+bisa\s+dikembalikan|bukti\s+pembayaran|struk\s+ini|lunas)\b/iu';

        return preg_match($awalan, $baris) === 1
            || preg_match($frasa, $baris) === 1;
    }

    private function rupiah(int $nilai): string
    {
        return 'Rp'.number_format($nilai, 0, ',', '.');
    }

    private function bersihkanNama(string $nama): string
    {
        $nama = trim($nama, " \t\n\r\0\x0B.-");
        $nama = preg_replace('/\s*[xX@%]\s*$/u', '', $nama) ?? $nama;
        $nama = preg_replace('/^\d{1,3}\s*[.)-]\s*/u', '', $nama) ?? $nama;
        $nama = preg_replace('/\s*[|:;]+\s*$/u', '', $nama) ?? $nama;

        return trim(preg_replace('/\s+/u', ' ', $nama) ?? '');
    }

    private function layakJadiBaris(string $nama): bool
    {
        $nama = trim($nama);

        if (mb_strlen($nama) < 3 || preg_match('/[a-z]/iu', $nama) !== 1) {
            return false;
        }

        if (preg_match('/[=|{}\[\]<>_]/u', $nama) === 1) {
            return false;
        }

        if (preg_match('/^\d/u', $nama) === 1) {
            return false;
        }

        if (preg_match('/^(lusin|kodi|gros|rim|pcs|buah|biji|pack|botol|gelas|porsi|ekor|liter|ltr|kg|gram|ml|mi|l|box|bungkus|sachet|dus)$/iu', $nama) === 1) {
            return false;
        }

        $jumlahHuruf = mb_strlen(preg_replace('/[^a-z]/iu', '', $nama) ?? '');

        if ($jumlahHuruf < 3) {
            return false;
        }

        return preg_match(
            '/^(total|subtotal|jumlah|bayar|kembali|kembalian|tunai|qris|transfer|diskon|pajak|nota|warung|tanggal|kasir|terima kasih|jl\.?|alamat|hp|telp|no\.?|item|barang)\b/iu',
            $nama,
        ) !== 1;
    }

    private function parseHarga(string $teks): ?int
    {
        $teks = trim(preg_replace('/[^\d.,]/u', '', $teks) ?? '');

        if ($teks === '') {
            return null;
        }

        $teks = preg_replace('/(?<=\d)[.,]\d{1,2}$/', '', $teks) ?? $teks;

        if (preg_match('/^\d{1,3}(,\d{3})+$/', $teks) === 1) {
            $teks = str_replace(',', '', $teks);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $teks) === 1) {
            $teks = str_replace('.', '', $teks);
        } else {
            $teks = preg_replace('/[^\d]/', '', $teks) ?? '';
        }

        $nilai = (int) $teks;

        return $nilai > 0 ? $nilai : null;
    }

    private function catatan(string $namaOcr, ?Product $product, float $confidence, ?string $catatanHarga = null): string
    {
        if ($product === null) {
            return sprintf('Produk belum dikenali, pilih manual (%s%%).', number_format($confidence, 0, ',', '.'));
        }

        if ($confidence >= self::AMBANG_YAKIN) {
            $pesan = sprintf('Keyakinan %s%%.', number_format($confidence, 0, ',', '.'));
        } else {
            $pesan = sprintf(
                'Tulisan "%s" kurang jelas (%s%%).',
                $namaOcr,
                number_format($confidence, 0, ',', '.'),
            );
        }

        return $catatanHarga !== null ? trim($pesan.' '.$catatanHarga) : $pesan;
    }

    private function normalisasi(string $teks): string
    {
        $teks = Str::lower(trim($teks));
        $teks = preg_replace('/[^a-z0-9]+/u', ' ', $teks) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $teks) ?? '');
    }

    private function skorKemiripan(string $input, string $kandidat): float
    {
        similar_text($input, $kandidat, $persen);

        $panjang = max(mb_strlen($input), mb_strlen($kandidat));
        $levenshtein = $panjang > 0
            ? max(0.0, (1 - (levenshtein($input, $kandidat) / $panjang)) * 100)
            : 0.0;

        $token = $this->skorToken($input, $kandidat);

        return round(max((float) $persen, $levenshtein, $token), 1);
    }

    private function skorToken(string $input, string $kandidat): float
    {
        $kataInput = array_values(array_filter(explode(' ', $input)));
        $kataKandidat = array_values(array_filter(explode(' ', $kandidat)));

        if ($kataInput === [] || $kataKandidat === []) {
            return 0.0;
        }

        $total = 0.0;

        foreach ($kataInput as $kata) {
            $skorKata = 0.0;

            foreach ($kataKandidat as $kandidatKata) {
                if ($kata === $kandidatKata) {
                    $skorKata = max($skorKata, 1.0);

                    continue;
                }

                $kerangkaInput = $this->kerangkaKonsonan($kata);
                $kerangkaKandidat = $this->kerangkaKonsonan($kandidatKata);

                if ($kerangkaInput === '' || $kerangkaKandidat === '') {
                    continue;
                }

                if ($kerangkaInput === $kerangkaKandidat) {
                    $skorKata = max($skorKata, mb_strlen($kata) < mb_strlen($kandidatKata) ? 0.85 : 1.0);
                } elseif (str_starts_with($kerangkaKandidat, $kerangkaInput)) {
                    $skorKata = max($skorKata, 0.8);
                }
            }

            $total += $skorKata;
        }

        return ($total / count($kataInput)) * 100;
    }

    private function kerangkaKonsonan(string $kata): string
    {
        $kata = preg_replace('/[aiueo]/u', '', Str::lower($kata)) ?? '';

        return preg_replace('/[^a-z]/u', '', $kata) ?? '';
    }

    private function cariTanggal(string $teks): ?string
    {
        if (preg_match('/\b(\d{4})-(\d{2})-(\d{2})\b/', $teks, $cocok) === 1) {
            [$tahun, $bulan, $hari] = [(int) $cocok[1], (int) $cocok[2], (int) $cocok[3]];

            return checkdate($bulan, $hari, $tahun)
                ? Carbon::create($tahun, $bulan, $hari)->toDateString()
                : null;
        }

        if (preg_match('/\b(\d{1,2})[\/\-.,](\d{1,2})[\/\-.,](\d{2,4})\b/', $teks, $cocok) === 1) {
            $hari = (int) $cocok[1];
            $bulan = (int) $cocok[2];
            $tahun = (int) $cocok[3];

            if ($bulan > 12 && $hari <= 12) {
                [$hari, $bulan] = [$bulan, $hari];
            }

            if ($tahun < 100) {
                $tahun += 2000;
            }

            return checkdate($bulan, $hari, $tahun)
                ? Carbon::create($tahun, $bulan, $hari)->toDateString()
                : null;
        }

        $namaBulan = [
            'januari' => 1, 'january' => 1, 'jan' => 1,
            'februari' => 2, 'february' => 2, 'feb' => 2,
            'maret' => 3, 'march' => 3, 'mar' => 3,
            'april' => 4, 'apr' => 4,
            'mei' => 5, 'may' => 5,
            'juni' => 6, 'june' => 6, 'jun' => 6,
            'juli' => 7, 'july' => 7, 'jul' => 7,
            'agustus' => 8, 'august' => 8, 'aug' => 8,
            'september' => 9, 'sep' => 9, 'sept' => 9,
            'oktober' => 10, 'october' => 10, 'oct' => 10,
            'november' => 11, 'nov' => 11,
            'desember' => 12, 'december' => 12, 'dec' => 12,
        ];

        $polaBulan = implode('|', array_keys($namaBulan));

        if (preg_match('/\b(\d{1,2})\s+('.$polaBulan.')\s+(\d{2,4})\b/iu', $teks, $cocok) === 1) {
            $hari = (int) $cocok[1];
            $bulan = $namaBulan[Str::lower($cocok[2])] ?? 0;
            $tahun = (int) $cocok[3];

            if ($tahun < 100) {
                $tahun += 2000;
            }

            return checkdate($bulan, $hari, $tahun)
                ? Carbon::create($tahun, $bulan, $hari)->toDateString()
                : null;
        }

        return null;
    }
}
