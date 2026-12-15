<?php

namespace App\Services\Ocr;

/**
 * Normalisasi jawaban JSON dari LLM agar bentuknya sama untuk ekstraktor
 * teks maupun vision. Menjaga item tetap berupa bilangan bulat rupiah dan
 * membuang nominal yang tidak wajar.
 */
trait NormalisasiJawabanLlm
{
    /**
     * Ambil objek JSON dari jawaban model, termasuk jika dibungkus markdown.
     *
     * @return array<string, mixed>|null
     */
    protected function ambilJson(?string $konten): ?array
    {
        if (! is_string($konten) || trim($konten) === '') {
            return null;
        }

        $konten = trim($konten);
        $awal = strpos($konten, '{');
        $akhir = strrpos($konten, '}');

        if ($awal !== false && $akhir !== false && $akhir > $awal) {
            $konten = substr($konten, $awal, $akhir - $awal + 1);
        }

        $data = json_decode($konten, true);

        return is_array($data) ? $data : null;
    }

    /**
     * @return array{nama: string, qty: int, harga: ?int, total: ?int, keyakinan: ?float}|null
     */
    protected function normalisasiItem(mixed $item, bool $wajibHarga = true): ?array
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
        $keyakinan = $this->keKeyakinan($item['keyakinan'] ?? null);

        $qty = $qty !== null && $qty >= 1 ? min(999, $qty) : 1;

        if ($harga === null && $total !== null) {
            $harga = $total % $qty === 0 ? intdiv($total, $qty) : $total;
        }

        if ($harga === null) {
            if ($wajibHarga) {
                return null;
            }

            return [
                'nama' => $nama,
                'qty' => $qty,
                'harga' => null,
                'total' => null,
                'keyakinan' => $keyakinan,
            ];
        }

        if ($harga < 100 || $harga > 10_000_000) {
            if ($wajibHarga) {
                return null;
            }

            $harga = null;
            $total = null;
        }

        if ($total === null) {
            $total = $harga !== null ? $harga * $qty : null;
        } elseif ($harga !== null && $qty > 1 && $total !== $harga * $qty && $total % $qty === 0) {
            $harga = intdiv($total, $qty);
        } elseif ($harga !== null && $total !== $harga * $qty) {
            $total = $harga * $qty;
        }

        if ($total !== null && ($total < 100 || $total > 10_000_000)) {
            $total = null;
        }

        return [
            'nama' => $nama,
            'qty' => $qty,
            'harga' => $harga,
            'total' => $total,
            'keyakinan' => $keyakinan,
        ];
    }

    protected function keBilangan(mixed $nilai): ?int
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

    protected function keKeyakinan(mixed $nilai): ?float
    {
        if (! is_numeric($nilai)) {
            return null;
        }

        return max(0.0, min(100.0, round((float) $nilai, 1)));
    }

    protected function normalisasiTanggal(mixed $tanggal): ?string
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

    protected function normalisasiPelanggan(mixed $pelanggan): ?string
    {
        if (! is_string($pelanggan)) {
            return null;
        }

        $pelanggan = trim(preg_replace('/\s+/u', ' ', $pelanggan) ?? '');

        if ($pelanggan === '' || mb_strlen($pelanggan) > 60) {
            return null;
        }

        return $pelanggan;
    }
}
