<?php

namespace App\Services;

use App\Enums\RiskMode;
use App\Models\Forecast;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\SpecialDay;
use App\Models\StockDaily;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class ForecastService
{
    /**
     * Tambahan ekor saat hari yang sama minggu lalu sudah habis lebih awal.
     * Angka ini mewakili permintaan yang tidak tercatat karena stok habis.
     */
    public const KOREKSI_TERSENSOR = 5;

    /**
     * Bobot minggu terbaru sampai terlama untuk rata-rata baseline.
     *
     * @var array<int, float>
     */
    private const BOBOT_MINGGU = [0.40, 0.30, 0.20, 0.10];

    public function __construct(
        private readonly WeatherService $weatherService,
        private readonly WeatherImpactService $weatherImpactService,
    ) {}

    /**
     * Hitung dan simpan prediksi untuk tanggal target.
     */
    public function buat(CarbonInterface|string $tanggalTarget, ?RiskMode $mode = null): Forecast
    {
        $target = $tanggalTarget instanceof CarbonInterface
            ? Carbon::parse($tanggalTarget->toDateString())
            : Carbon::parse($tanggalTarget)->startOfDay();

        $setting = Setting::query()->first();
        $mode ??= $setting?->mode_risiko ?? RiskMode::Seimbang;

        $baseline = $this->baseline($target);
        $cuaca = $this->weatherService->untukTanggal($target);
        $dampakCuaca = $this->weatherImpactService->nilai($cuaca);
        $faktorHariKhusus = $this->faktorHariKhusus($target);
        $preorder = $this->preorder($target);
        $koreksi = $this->koreksiTersensor($target);
        $buffer = (int) round($baseline * $mode->bufferPercentage());

        $prediksi = max(0, (int) round(
            ($baseline * $dampakCuaca['faktor'] * $faktorHariKhusus) + $preorder + $koreksi + $buffer
        ));

        $prediksiAwal = StockDaily::query()
            ->whereDate('tanggal', '<', $target->toDateString())
            ->count() < 14;

        $forecast = Forecast::query()
            ->whereDate('tanggal_target', $target->toDateString())
            ->first()
            ?? new Forecast(['tanggal_target' => $target->toDateString()]);

        $forecast->fill([
            'prediksi' => $prediksi,
            'rentang_min' => max(1, $prediksi - 4),
            'rentang_max' => $prediksi + 4,
            'faktor' => [
                'baseline' => round($baseline, 2),
                'cuaca' => $dampakCuaca['faktor'],
                'hari_khusus' => $faktorHariKhusus,
                'preorder' => $preorder,
                'koreksi_tersensor' => $koreksi,
                'buffer' => $buffer,
            ],
            'alasan' => $this->alasan(
                target: $target,
                baseline: $baseline,
                dampakCuaca: $dampakCuaca,
                probHujan: (int) ($cuaca?->prob_hujan ?? 0),
                faktorHariKhusus: $faktorHariKhusus,
                preorder: $preorder,
                koreksi: $koreksi,
                buffer: $buffer,
                prediksiAwal: $prediksiAwal,
            ),
            'mode' => $mode,
            'prediksi_awal' => $prediksiAwal,
        ])->save();

        return $forecast;
    }

    /**
     * Prediksi tersimpan untuk tanggal target, atau buat baru jika belum ada.
     */
    public function untukTanggal(CarbonInterface|string $tanggalTarget): Forecast
    {
        $target = Carbon::parse($tanggalTarget)->toDateString();

        return Forecast::query()->whereDate('tanggal_target', $target)->first()
            ?? $this->buat($target);
    }

    /**
     * Isi aktual_terjual pada forecast tanggal yang sudah lewat berdasarkan
     * stok harian, supaya tabel evaluasi prediksi terisi otomatis.
     */
    public function perbaruiAktual(CarbonInterface|string|null $tanggal = null): int
    {
        $target = $tanggal !== null
            ? Carbon::parse($tanggal)->toDateString()
            : today()->subDay()->toDateString();

        $stok = StockDaily::query()->whereDate('tanggal', $target)->first();

        if ($stok === null) {
            return 0;
        }

        return Forecast::query()
            ->whereDate('tanggal_target', $target)
            ->update(['aktual_terjual' => (int) $stok->terjual]);
    }

    /**
     * Rata-rata penjualan ekor pada hari yang sama selama 4 minggu terakhir.
     * Minggu terbaru mendapat bobot paling besar; minggu tanpa data dilewati
     * dan bobotnya dinormalisasi ulang.
     */
    private function baseline(Carbon $target): float
    {
        $total = 0.0;
        $totalBobot = 0.0;

        foreach (self::BOBOT_MINGGU as $index => $bobot) {
            $tanggal = $target->copy()->subWeeks($index + 1);
            $stock = StockDaily::query()->whereDate('tanggal', $tanggal->toDateString())->first();

            if ($stock === null) {
                continue;
            }

            $total += (int) $stock->terjual * $bobot;
            $totalBobot += $bobot;
        }

        return $totalBobot > 0 ? round($total / $totalBobot, 2) : 0.0;
    }

    private function faktorHariKhusus(Carbon $target): float
    {
        $faktor = SpecialDay::query()
            ->whereDate('tanggal', $target->toDateString())
            ->max('faktor_manual');

        return $faktor !== null ? (float) $faktor : 1.0;
    }

    /**
     * Total ekor dari pre-order yang diambil pada tanggal target.
     */
    private function preorder(Carbon $target): int
    {
        $orders = Order::query()
            ->where('is_preorder', true)
            ->whereDate('tanggal_pengambilan', $target->toDateString())
            ->with(['items.product'])
            ->get();

        $ekor = $orders->sum(function (Order $order): float {
            return $order->items->sum(function (OrderItem $item): float {
                $product = $item->product;

                if ($product === null || ! $product->is_forecasted) {
                    return 0.0;
                }

                return $item->qty / max(1, $product->porsi_per_ekor);
            });
        });

        return (int) ceil($ekor);
    }

    /**
     * Hari yang sama minggu lalu habis sebelum tutup menandakan permintaan
     * terpotong; tambahkan koreksi tetap agar prediksi tidak terlalu rendah.
     */
    private function koreksiTersensor(Carbon $target): int
    {
        $mingguLalu = StockDaily::query()
            ->whereDate('tanggal', $target->copy()->subWeek()->toDateString())
            ->first();

        return $mingguLalu?->jam_habis !== null ? self::KOREKSI_TERSENSOR : 0;
    }

    /**
     * @param  array{label: string, faktor: float, keterangan: string}  $dampakCuaca
     * @return array<int, string>
     */
    private function alasan(
        Carbon $target,
        float $baseline,
        array $dampakCuaca,
        int $probHujan,
        float $faktorHariKhusus,
        int $preorder,
        int $koreksi,
        int $buffer,
        bool $prediksiAwal,
    ): array {
        $hari = $target->locale('id')->isoFormat('dddd');
        $alasan = [
            sprintf('%s, dasar penjualan %s ekor dari 4 minggu terakhir.', $hari, number_format($baseline, 0, ',', '.')),
        ];

        if ($dampakCuaca['label'] === 'Tidak tersedia') {
            $alasan[] = 'Cuaca belum tersedia, prediksi dihitung tanpa faktor cuaca.';
        } else {
            $alasan[] = sprintf(
                'Hujan %d%% (%s).',
                $probHujan,
                mb_strtolower($dampakCuaca['label']),
            );
        }

        if ($faktorHariKhusus !== 1.0) {
            $alasan[] = sprintf('Hari khusus memberi faktor %.2f.', $faktorHariKhusus);
        }

        if ($preorder > 0) {
            $alasan[] = sprintf('Ada pre-order %d ekor untuk tanggal ini.', $preorder);
        }

        if ($koreksi > 0) {
            $alasan[] = sprintf('Minggu lalu habis lebih awal, ditambah koreksi %d ekor.', $koreksi);
        }

        $alasan[] = sprintf('Buffer risiko %d ekor.', $buffer);

        if ($prediksiAwal) {
            $alasan[] = 'Prediksi awal karena data penjualan masih kurang dari 14 hari.';
        }

        return $alasan;
    }
}
