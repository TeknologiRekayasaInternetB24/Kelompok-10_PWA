<?php

namespace App\Console\Commands;

use App\Services\OcrProcessor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

#[Signature('ocr:akurasi {folder : Folder berisi foto nota} {--truth= : Berkas JSON jawaban benar, default akurasi.json di folder} {--min=85 : Ambang akurasi minimal (persen)} {--jeda=0 : Jeda detik antar nota untuk menghindari rate limit API}')]
#[Description('Ukur akurasi pembacaan nota terhadap jawaban benar (foto -> item, qty, harga)')]
class OcrAkurasi extends Command
{
    public function handle(OcrProcessor $processor): int
    {
        $folder = rtrim((string) $this->argument('folder'), '/\\');
        $truthPath = (string) ($this->option('truth') ?: $folder.DIRECTORY_SEPARATOR.'akurasi.json');

        if (! is_dir($folder)) {
            $this->components->error("Folder tidak ditemukan: {$folder}");

            return self::FAILURE;
        }

        if (! is_file($truthPath)) {
            $this->components->error("Berkas jawaban benar tidak ditemukan: {$truthPath}");
            $this->components->warn('Buat akurasi.json berisi {"nama-file.jpg": {"items": [{"nama": "...", "qty": 1, "harga": 35000}]}}.');

            return self::FAILURE;
        }

        $truth = json_decode((string) file_get_contents($truthPath), true);

        if (! is_array($truth)) {
            $this->components->error('Berkas jawaban benar bukan JSON yang valid.');

            return self::FAILURE;
        }

        $berkas = collect(glob($folder.DIRECTORY_SEPARATOR.'*.{jpg,jpeg,png,pdf}', GLOB_BRACE) ?: [])
            ->sort()
            ->values();

        if ($berkas->isEmpty()) {
            $this->components->error('Tidak ada berkas JPG/PNG/PDF di folder tersebut.');

            return self::FAILURE;
        }

        $baris = [];
        $totalBenar = 0;
        $totalField = 0;
        $jeda = max(0, (int) $this->option('jeda'));

        foreach ($berkas as $index => $path) {
            if ($jeda > 0 && $index > 0) {
                sleep($jeda);
            }

            $nama = basename($path);
            $harapan = $truth[$nama] ?? null;

            if (! is_array($harapan)) {
                $this->components->warn("Lewati {$nama}: tidak ada jawaban benar.");

                continue;
            }

            try {
                $hasil = $processor->analisis($path);
            } catch (Throwable $exception) {
                $this->components->warn("Gagal membaca {$nama}: {$exception->getMessage()}");

                continue;
            }

            $nilai = $this->nilaiSatuNota(
                $harapan['items'] ?? [],
                $hasil['rows'],
            );

            $totalBenar += $nilai['benar'];
            $totalField += $nilai['field'];

            $baris[] = [
                $nama,
                $hasil['sumber'] ?? '-',
                count($hasil['rows']),
                count($harapan['items'] ?? []),
                $nilai['benar'].'/'.$nilai['field'],
                $nilai['field'] > 0 ? number_format($nilai['benar'] / $nilai['field'] * 100, 1, ',', '.').'%' : '-',
            ];
        }

        if ($baris === []) {
            $this->components->error('Tidak ada nota yang dapat dinilai.');

            return self::FAILURE;
        }

        $this->table(
            ['Berkas', 'Sumber', 'Baris OCR', 'Baris asli', 'Benar', 'Akurasi'],
            $baris,
        );

        $akurasi = $totalField > 0 ? $totalBenar / $totalField * 100 : 0.0;
        $minimum = (float) $this->option('min');

        $this->components->info(sprintf(
            'Akurasi total: %s%% (%d dari %d field: nama, qty, harga) pada %d nota.',
            number_format($akurasi, 1, ',', '.'),
            $totalBenar,
            $totalField,
            count($baris),
        ));

        if ($akurasi < $minimum) {
            $this->components->error(sprintf('Di bawah target %s%%.', number_format($minimum, 1, ',', '.')));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Bandingkan item hasil OCR dengan jawaban benar. Nama dianggap benar
     * jika sama setelah normalisasi, menunjuk produk yang sama, atau mirip
     * minimal 85%. Baris OCR berlebih dihitung sebagai tiga field salah.
     *
     * @param  array<int, array{nama: string, qty: int, harga: int}>  $harapan
     * @param  array<int, array<string, mixed>>  $hasil
     * @return array{benar: int, field: int}
     */
    private function nilaiSatuNota(array $harapan, array $hasil): array
    {
        $terpakai = [];
        $benar = 0;

        foreach ($harapan as $item) {
            $terbaik = null;
            $skorTerbaik = -1.0;

            foreach ($hasil as $index => $row) {
                if (isset($terpakai[$index])) {
                    continue;
                }

                $skor = $this->skorNama((string) ($item['nama'] ?? ''), $row);

                if ($skor > $skorTerbaik) {
                    $skorTerbaik = $skor;
                    $terbaik = $index;
                }
            }

            if ($terbaik === null) {
                continue;
            }

            $terpakai[$terbaik] = true;
            $row = $hasil[$terbaik];

            if ($skorTerbaik < 85) {
                continue;
            }

            $benar++;

            if ((int) ($item['qty'] ?? 0) === (int) ($row['qty'] ?? 0)) {
                $benar++;
            }

            if ((int) ($item['harga'] ?? 0) === (int) ($row['price'] ?? 0)) {
                $benar++;
            }
        }

        $field = (count($harapan) + count($hasil) - count($terpakai)) * 3;

        return ['benar' => $benar, 'field' => $field];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function skorNama(string $harapan, array $row): float
    {
        $kiri = $this->normalisasi($harapan);

        if ($kiri === '') {
            return 0.0;
        }

        $terbaik = 0.0;

        foreach ([$row['name'] ?? '', $row['ocr_name'] ?? ''] as $kandidat) {
            $kanan = $this->normalisasi((string) $kandidat);

            if ($kanan === '') {
                continue;
            }

            if ($kiri === $kanan) {
                return 100.0;
            }

            similar_text($kiri, $kanan, $persen);
            $terbaik = max($terbaik, (float) $persen);
        }

        return $terbaik;
    }

    private function normalisasi(string $teks): string
    {
        $teks = Str::lower(trim($teks));
        $teks = preg_replace('/[^a-z0-9]+/u', ' ', $teks) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $teks) ?? '');
    }
}
