<?php

namespace App\Services;

use App\Models\WeatherDaily;

class WeatherImpactService
{
    /**
     * Terjemahkan cuaca menjadi label dan faktor pengali prediksi.
     *
     * Aturan:
     * - Kurang mendukung (0,85): peluang hujan >= 70%, curah hujan >= 10 mm,
     *   atau kode cuaca >= 95 (badai/hujan lebat).
     * - Cukup (0,93): peluang hujan 40-69%.
     * - Mendukung (1,00): kondisi lain atau cuaca tidak tersedia.
     *
     * @return array{label: string, faktor: float, keterangan: string}
     */
    public function nilai(?WeatherDaily $cuaca): array
    {
        if ($cuaca === null) {
            return [
                'label' => 'Tidak tersedia',
                'faktor' => 1.00,
                'keterangan' => 'Prakiraan cuaca belum tersedia, prediksi dihitung tanpa faktor cuaca.',
            ];
        }

        $peluang = (int) ($cuaca->prob_hujan ?? 0);
        $curah = (float) ($cuaca->curah_hujan ?? 0);
        $kode = (int) ($cuaca->weather_code ?? 0);

        if ($peluang >= 70 || $curah >= 10 || $kode >= 95) {
            return [
                'label' => 'Kurang mendukung',
                'faktor' => 0.85,
                'keterangan' => sprintf(
                    'Peluang hujan %d%% dan curah %.1f mm membuat kunjungan cenderung turun.',
                    $peluang,
                    $curah,
                ),
            ];
        }

        if ($peluang >= 40) {
            return [
                'label' => 'Cukup',
                'faktor' => 0.93,
                'keterangan' => sprintf(
                    'Peluang hujan %d%%; penjualan diperkirakan sedikit di bawah hari cerah.',
                    $peluang,
                ),
            ];
        }

        return [
            'label' => 'Mendukung',
            'faktor' => 1.00,
            'keterangan' => sprintf(
                'Peluang hujan %d%%; cuaca diperkirakan mendukung kunjungan pelanggan.',
                $peluang,
            ),
        ];
    }
}
