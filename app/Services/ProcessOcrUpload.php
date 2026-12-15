<?php

namespace App\Services;

use App\Contracts\OcrEngine;
use App\Contracts\ReceiptExtractor;
use App\Enums\UploadStatus;
use App\Models\Upload;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class ProcessOcrUpload
{
    public function __construct(
        private readonly OcrEngine $ocrEngine,
        private readonly OcrParserService $parser,
        private readonly ReceiptExtractor $llmExtractor,
    ) {}

    /**
     * Proses satu upload nota secara langsung (sinkron). Hasil bacaan dan
     * baris menu disimpan ke kolom raw_text dan hasil_json. Kegagalan OCR
     * disimpan sebagai status failed agar admin dapat mengisi manual.
     */
    public function proses(Upload $upload): Upload
    {
        $upload->update([
            'status' => UploadStatus::Processing,
            'error' => null,
        ]);

        $berkasSementara = [];

        try {
            $path = Storage::disk('local')->path($upload->file_path);

            if (! is_file($path)) {
                throw new RuntimeException('Berkas nota tidak ditemukan di penyimpanan.');
            }

            if ($upload->mime === 'application/pdf') {
                $path = $this->pdfKeGambar($path, $berkasSementara);
            } else {
                $gambar = $this->siapkanGambar($path, $berkasSementara);

                if ($gambar !== null) {
                    $path = $gambar;
                }
            }

            $teks = trim($this->ocrEngine->baca($path));
            $hasil = $this->parser->parse($teks);
            $totalNota = $this->parser->totalNota($teks);
            $sumber = 'rule';

            if ($teks !== '' && $this->perluLlm($hasil, $teks, $totalNota)) {
                $llm = $this->llmExtractor->extract($teks);

                if ($llm !== null && $llm['items'] !== []) {
                    $hasilLlm = $this->parser->bentukHasil(
                        $llm['items'],
                        $llm['tanggal'] ?? $hasil['tanggal'],
                        true,
                    );

                    if ($this->layakGantiHasil($hasil, $hasilLlm, $totalNota)) {
                        $hasil = $hasilLlm;
                        $sumber = 'llm';
                    }
                }
            }

            $upload->update([
                'status' => UploadStatus::Done,
                'raw_text' => $teks,
                'hasil_json' => [
                    'tanggal' => $hasil['tanggal'],
                    'rows' => $hasil['rows'],
                    'sumber' => $sumber,
                ],
                'confidence' => $hasil['confidence'],
                'error' => $teks === ''
                    ? 'Tidak ada teks yang terbaca. Tambahkan baris menu secara manual.'
                    : null,
            ]);
        } catch (Throwable $exception) {
            Log::error('OCR nota gagal diproses.', [
                'upload_id' => $upload->getKey(),
                'pesan' => $exception->getMessage(),
            ]);

            $upload->update([
                'status' => UploadStatus::Failed,
                'error' => $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Nota gagal dibaca. Periksa pemasangan Tesseract atau isi baris menu secara manual.',
                'hasil_json' => ['tanggal' => null, 'rows' => []],
                'confidence' => 0,
            ]);
        } finally {
            foreach ($berkasSementara as $berkas) {
                if (is_file($berkas)) {
                    @unlink($berkas);
                }
            }
        }

        return $upload->refresh();
    }

    /**
     * Parser aturan tetap menjadi pilihan pertama. LLM hanya dipanggil saat
     * hasil parser kosong, ada harga yang gagal terbaca, jumlah baris jauh
     * lebih sedikit daripada baris bernominal, atau jumlah baris tidak
     * konsisten dengan total yang tercetak di nota.
     *
     * @param  array{tanggal: ?string, rows: array<int, array<string, mixed>>, confidence: float}  $hasil
     */
    private function perluLlm(array $hasil, string $teks, ?int $totalNota): bool
    {
        $mode = (string) config('catat_bebek.ocr.llm.mode', 'fallback');

        if ($mode === 'off') {
            return false;
        }

        if ($mode === 'always') {
            return true;
        }

        $rows = $hasil['rows'] ?? [];

        if ($rows === []) {
            return true;
        }

        $selisih = $this->selisihTotal($hasil, $totalNota);

        if ($selisih !== null && $selisih <= $this->toleransiTotal($totalNota)) {
            return false;
        }

        foreach ($rows as $row) {
            if ((int) ($row['price'] ?? 0) <= 0) {
                return true;
            }
        }

        if ($selisih !== null) {
            return true;
        }

        $kandidat = $this->hitungKandidatBaris($teks);

        return $kandidat >= 2 && count($rows) < max(1, (int) ceil($kandidat / 2));
    }

    /**
     * Perkiraan jumlah baris item dari baris yang memuat nominal uang.
     * Header dan baris pembayaran diabaikan agar tidak memicu LLM berlebihan.
     */
    private function hitungKandidatBaris(string $teks): int
    {
        $jumlah = 0;

        foreach (preg_split('/\r\n|\r|\n/', $teks) ?: [] as $mentah) {
            $baris = trim(preg_replace('/\s+/u', ' ', $mentah) ?? '');

            if ($baris === '') {
                continue;
            }

            if (preg_match('/^(?:total|subtotal|grand\s*total|jumlah|bayar|pembayaran|tunai|cash|kembali|kembalian|lunas|qris|debit|kredit|transfer|diskon|pajak|ppn)\b/iu', $baris) === 1) {
                continue;
            }

            if (preg_match('/\d{1,3}(?:[.,]\d{3})+|\bRp\.?\s*\d/iu', $baris) === 1) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * @param  array{tanggal: ?string, rows: array<int, array<string, mixed>>, confidence: float}  $hasil
     */
    private function skorHasil(array $hasil): int
    {
        return count(array_filter(
            $hasil['rows'] ?? [],
            fn (array $row): bool => (int) ($row['qty'] ?? 0) > 0
                && (int) ($row['price'] ?? 0) > 0,
        ));
    }

    /**
     * Pilih hasil LLM hanya jika barisnya lebih lengkap atau lebih dekat ke
     * total nota dibanding hasil parser aturan.
     *
     * @param  array{tanggal: ?string, rows: array<int, array<string, mixed>>, confidence: float}  $lama
     * @param  array{tanggal: ?string, rows: array<int, array<string, mixed>>, confidence: float}  $baru
     */
    private function layakGantiHasil(array $lama, array $baru, ?int $totalNota): bool
    {
        $skorBaru = $this->skorHasil($baru);

        if ($skorBaru === 0) {
            return false;
        }

        if ($totalNota !== null) {
            $jarakLama = abs($this->jumlahBaris($lama) - $totalNota);
            $jarakBaru = abs($this->jumlahBaris($baru) - $totalNota);

            if ($jarakBaru !== $jarakLama) {
                return $jarakBaru < $jarakLama;
            }
        }

        return $skorBaru > $this->skorHasil($lama);
    }

    /**
     * @param  array{tanggal: ?string, rows: array<int, array<string, mixed>>, confidence: float}  $hasil
     */
    private function jumlahBaris(array $hasil): int
    {
        $jumlah = 0;

        foreach ($hasil['rows'] ?? [] as $row) {
            $jumlah += max(0, (int) ($row['qty'] ?? 0)) * max(0, (int) ($row['price'] ?? 0));
        }

        return $jumlah;
    }

    /**
     * @param  array{tanggal: ?string, rows: array<int, array<string, mixed>>, confidence: float}  $hasil
     */
    private function selisihTotal(array $hasil, ?int $totalNota): ?int
    {
        return $totalNota === null ? null : abs($this->jumlahBaris($hasil) - $totalNota);
    }

    private function toleransiTotal(int $totalNota): int
    {
        return max(100, (int) round($totalNota * 0.01));
    }

    /**
     * Perbesar dan ubah gambar menjadi grayscale agar Tesseract lebih mudah
     * membaca tulisan nota. Mengembalikan null jika GD tidak tersedia.
     *
     * @param  array<int, string>  $berkasSementara
     */
    private function siapkanGambar(string $path, array &$berkasSementara): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $data = @file_get_contents($path);

        if ($data === false) {
            return null;
        }

        $gambar = @imagecreatefromstring($data);

        if ($gambar === false) {
            return null;
        }

        imagefilter($gambar, IMG_FILTER_GRAYSCALE);

        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $skala = min(2.0, 2400 / max(1, $lebar));

        if ($skala > 1.0) {
            $diperbesar = imagescale($gambar, (int) round($lebar * $skala), (int) round($tinggi * $skala));

            if ($diperbesar !== false) {
                imagedestroy($gambar);
                $gambar = $diperbesar;
            }
        }

        $tujuan = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bebek-ocr-'.Str::uuid().'.png';
        $berhasil = imagepng($gambar, $tujuan);
        imagedestroy($gambar);

        if (! $berhasil) {
            return null;
        }

        $berkasSementara[] = $tujuan;

        return $tujuan;
    }

    /**
     * Konversi halaman pertama PDF menjadi gambar jika pdftoppm tersedia.
     *
     * @param  array<int, string>  $berkasSementara
     */
    private function pdfKeGambar(string $path, array &$berkasSementara): string
    {
        if (! $this->punyaPdftoppm()) {
            throw new RuntimeException('PDF belum didukung, gunakan foto.');
        }

        $prefix = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bebek-pdf-'.Str::uuid();

        $proses = Process::run([
            'pdftoppm', '-png', '-f', '1', '-l', '1', '-r', '200', $path, $prefix,
        ]);

        if (! $proses->successful()) {
            throw new RuntimeException('PDF gagal dikonversi menjadi gambar. Gunakan foto nota.');
        }

        $berkas = glob($prefix.'*.png') ?: [];

        if ($berkas === []) {
            throw new RuntimeException('Halaman PDF tidak dapat dibaca. Gunakan foto nota.');
        }

        foreach ($berkas as $item) {
            $berkasSementara[] = $item;
        }

        return $berkas[0];
    }

    private function punyaPdftoppm(): bool
    {
        try {
            $proses = Process::run(['pdftoppm', '-v']);

            return $proses->successful() || str_contains($proses->getErrorOutput(), 'pdftoppm');
        } catch (Throwable) {
            return false;
        }
    }
}
