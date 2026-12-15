<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\StockDaily;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ReportService
{
    public function __construct(private readonly CacheVersionService $cache) {}

    /**
     * Laporan satu hari: omzet, order, produk terlaris, stok, jam ramai, dan
     * waktu stok habis. Pre-order dihitung pada tanggal pengambilan.
     *
     * @return array<string, mixed>
     */
    public function harian(CarbonInterface|string $tanggal): array
    {
        $tanggal = Carbon::parse($tanggal)->startOfDay();
        $ttl = max(1, (int) config('catat_bebek.cache.report_harian', 120));

        return Cache::remember(
            $this->cache->key('report', 'harian:'.$tanggal->toDateString()),
            now()->addSeconds($ttl),
            fn (): array => $this->hitungHarian($tanggal),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function hitungHarian(Carbon $tanggal): array
    {
        $kemarin = $tanggal->copy()->subDay();

        $orders = Order::query()
            ->padaTanggal($tanggal)
            ->with(['items.product'])
            ->get();

        $omzet = (int) $orders->sum('total');
        $omzetKemarin = (int) Order::query()->padaTanggal($kemarin)->sum('total');
        $jumlahOrder = $orders->count();
        $rataOrder = $jumlahOrder > 0 ? (int) round($omzet / $jumlahOrder) : 0;

        $produk = OrderItem::query()
            ->whereHas('order', fn (Builder $query): Builder => $query->padaTanggal($tanggal))
            ->selectRaw('product_id, SUM(qty) as total_qty, SUM(qty * harga) as total_omzet')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->with('product')
            ->first();

        $stok = StockDaily::query()->whereDate('tanggal', $tanggal->toDateString())->first();
        $stokAwal = (int) ($stok?->stok_awal ?? 0);
        $terjual = (int) ($stok?->terjual ?? 0);
        $sisa = (int) ($stok?->sisa ?? 0);
        $terbuang = (int) ($stok?->terbuang ?? 0);

        $jamRamai = $this->jamRamai($orders);
        $puncak = collect($jamRamai)->sortByDesc('orders')->first();

        return [
            'tanggal' => $tanggal->toDateString(),
            'label_tanggal' => $tanggal->locale('id')->translatedFormat('l, d F Y'),
            'omzet' => $omzet,
            'omzet_kemarin' => $omzetKemarin,
            'perubahan_omzet' => $omzetKemarin > 0
                ? round((($omzet - $omzetKemarin) / $omzetKemarin) * 100, 1)
                : null,
            'jumlah_order' => $jumlahOrder,
            'rata_order' => $rataOrder,
            'produk_terlaris' => $produk?->product?->nama,
            'produk_terlaris_qty' => (int) ($produk->total_qty ?? 0),
            'produk_terlaris_omzet' => (int) ($produk->total_omzet ?? 0),
            'stok' => $stok,
            'stok_awal' => $stokAwal,
            'terjual' => $terjual,
            'sisa' => $sisa,
            'terbuang' => $terbuang,
            'persen_terjual' => $this->persen($terjual, $stokAwal),
            'persen_sisa' => $this->persen($sisa, $stokAwal),
            'persen_terbuang' => $this->persen($terbuang, $stokAwal),
            'jam_ramai' => $jamRamai,
            'jam_puncak' => $puncak['hour'] ?? null,
            'jumlah_puncak' => (int) ($puncak['orders'] ?? 0),
            'jam_habis' => $stok?->jam_habis,
        ];
    }

    /**
     * Laporan 7 hari mulai tanggal tertentu, dibandingkan 7 hari sebelumnya.
     *
     * @return array<string, mixed>
     */
    public function mingguan(CarbonInterface|string $mulai): array
    {
        $mulai = Carbon::parse($mulai)->startOfDay();
        $ttl = max(1, (int) config('catat_bebek.cache.report_mingguan', 300));

        return Cache::remember(
            $this->cache->key('report', 'mingguan:'.$mulai->toDateString()),
            now()->addSeconds($ttl),
            fn (): array => $this->hitungMingguan($mulai),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function hitungMingguan(Carbon $mulai): array
    {
        $mingguLalu = $mulai->copy()->subWeek();

        $hari = collect(range(0, 6))->map(function (int $offset) use ($mulai, $mingguLalu): array {
            $tanggal = $mulai->copy()->addDays($offset);
            $tanggalLalu = $mingguLalu->copy()->addDays($offset);

            $omzet = (int) Order::query()->padaTanggal($tanggal)->sum('total');
            $omzetLalu = (int) Order::query()->padaTanggal($tanggalLalu)->sum('total');
            $stok = StockDaily::query()->whereDate('tanggal', $tanggal->toDateString())->first();

            return [
                'tanggal' => $tanggal->toDateString(),
                'label' => $tanggal->locale('id')->translatedFormat('l'),
                'singkat' => $tanggal->locale('id')->translatedFormat('D'),
                'omzet' => $omzet,
                'omzet_lalu' => $omzetLalu,
                'target' => max($omzet, $omzetLalu),
                'terjual' => (int) ($stok?->terjual ?? 0),
            ];
        })->values();

        $total = (int) $hari->sum('omzet');
        $totalLalu = (int) $hari->sum('omzet_lalu');
        $stocks = StockDaily::query()
            ->whereDate('tanggal', '>=', $mulai->toDateString())
            ->whereDate('tanggal', '<=', $mulai->copy()->addDays(6)->toDateString())
            ->get();

        $best = $hari->sortByDesc('omzet')->first();
        $weakest = $hari->sortBy('omzet')->first();

        return [
            'mulai' => $mulai->toDateString(),
            'label_periode' => $mulai->locale('id')->translatedFormat('d M').' – '.$mulai->copy()->addDays(6)->locale('id')->translatedFormat('d M Y'),
            'total' => $total,
            'total_minggu_lalu' => $totalLalu,
            'perubahan' => $totalLalu > 0
                ? round((($total - $totalLalu) / $totalLalu) * 100, 1)
                : null,
            'hari' => $hari->all(),
            'hari_terbaik' => $total > 0 ? $best : null,
            'hari_terlemah' => $total > 0 ? $weakest : null,
            'rata_sisa' => round((float) ($stocks->avg('sisa') ?? 0), 1),
            'hari_habis' => $stocks->filter(fn (StockDaily $stock): bool => $stock->jam_habis !== null)->count(),
            'chart' => [
                'labels' => $hari->pluck('label')->all(),
                'current' => $hari->pluck('omzet')->all(),
                'previous' => $hari->pluck('omzet_lalu')->all(),
                'target' => $hari->pluck('target')->all(),
            ],
        ];
    }

    /**
     * Kelompokkan order per slot 2 jam sesuai jam buka/tutup warung.
     *
     * @param  Collection<int, Order>  $orders
     * @return array<int, array{hour: string, orders: int, pct: int}>
     */
    private function jamRamai(Collection $orders): array
    {
        $setting = Setting::query()->first();
        $buka = (int) substr((string) ($setting?->jam_buka ?? '10:00'), 0, 2);
        $tutup = (int) substr((string) ($setting?->jam_tutup ?? '22:00'), 0, 2);

        if ($tutup <= $buka) {
            $tutup = $buka + 12;
        }

        $slot = [];

        for ($jam = $buka; $jam < $tutup; $jam += 2) {
            $akhir = min($jam + 2, $tutup);
            $slot[sprintf('%02d:00–%02d:00', $jam, $akhir)] = 0;
        }

        foreach ($orders as $order) {
            $jamOrder = (int) ($order->created_at?->format('H') ?? 0);

            if ($jamOrder < $buka || $jamOrder >= $tutup) {
                continue;
            }

            $awalSlot = $buka + intdiv($jamOrder - $buka, 2) * 2;
            $label = sprintf('%02d:00–%02d:00', $awalSlot, min($awalSlot + 2, $tutup));

            if (array_key_exists($label, $slot)) {
                $slot[$label]++;
            }
        }

        $maksimal = max(1, max($slot));

        return collect($slot)
            ->map(fn (int $jumlah, string $label): array => [
                'hour' => $label,
                'orders' => $jumlah,
                'pct' => (int) round(($jumlah / $maksimal) * 100),
            ])
            ->values()
            ->all();
    }

    private function persen(int $nilai, int $stokAwal): float
    {
        if ($stokAwal <= 0) {
            return 0.0;
        }

        return round(min(100, ($nilai / $stokAwal) * 100), 1);
    }
}
