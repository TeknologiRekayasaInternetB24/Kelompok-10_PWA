<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockDaily;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public function __construct(private readonly CacheVersionService $cache) {}

    /**
     * Ringkasan angka untuk halaman dashboard, di-cache singkat agar query
     * agregat tidak dijalankan berulang pada setiap refresh.
     *
     * @return array<string, mixed>
     */
    public function ringkasan(): array
    {
        $hariIni = today();
        $ttl = max(1, (int) config('catat_bebek.cache.dashboard', 60));

        $ringkasan = Cache::remember(
            $this->cache->key('dashboard', $hariIni->toDateString()),
            now()->addSeconds($ttl),
            fn (): array => $this->hitungRingkasan($hariIni),
        );

        $upcomingPreorders = $this->preorderMendatang($hariIni);

        return [
            ...$ringkasan,
            'stok' => StockDaily::query()->whereDate('tanggal', $hariIni)->first(),
            'recent_orders' => $this->orderTerbaru(),
            'upcoming_preorders' => $upcomingPreorders,
            'total_preorder_ekor' => (int) ceil((float) $upcomingPreorders->sum(fn (Order $order): float => $order->jumlah_ekor)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function hitungRingkasan(Carbon $hariIni): array
    {
        $orderHariIni = Order::query()
            ->padaTanggal($hariIni)
            ->get();

        $omzetHariIni = (int) $orderHariIni->sum('total');
        $omzetKemarin = (int) Order::query()->padaTanggal($hariIni->copy()->subDay())->sum('total');

        $perubahan = $omzetKemarin > 0
            ? round((($omzetHariIni - $omzetKemarin) / $omzetKemarin) * 100, 1)
            : null;

        $dineIn = $orderHariIni->filter(fn (Order $order): bool => $order->tipe->value === 'dine_in')->count();

        $produkTerlaris = OrderItem::query()
            ->whereHas('order', fn (Builder $query): Builder => $query->padaTanggal($hariIni))
            ->selectRaw('product_id, SUM(qty) as total_qty, SUM(qty * harga) as total_omzet')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->with('product')
            ->first();

        $totalPorsi = (int) OrderItem::query()
            ->whereHas('order', fn (Builder $query): Builder => $query->padaTanggal($hariIni))
            ->sum('qty');

        return [
            'omzet_hari_ini' => $omzetHariIni,
            'omzet_kemarin' => $omzetKemarin,
            'perubahan_omzet' => $perubahan,
            'jumlah_order' => $orderHariIni->count(),
            'jumlah_dine_in' => $dineIn,
            'jumlah_bukan_dine_in' => $orderHariIni->count() - $dineIn,
            'produk_terlaris' => $produkTerlaris?->product?->nama,
            'produk_terlaris_qty' => (int) ($produkTerlaris->total_qty ?? 0),
            'produk_terlaris_persentase' => $totalPorsi > 0
                ? round(((int) ($produkTerlaris->total_qty ?? 0) / $totalPorsi) * 100, 1)
                : 0.0,
            'grafik_omzet' => $this->grafikOmzet($hariIni),
        ];
    }

    /**
     * @return Collection<int, Order>
     */
    private function orderTerbaru(): Collection
    {
        return Order::query()
            ->with(['items.product'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, Order>
     */
    private function preorderMendatang(Carbon $hariIni): Collection
    {
        return Order::query()
            ->with(['items.product'])
            ->where('is_preorder', true)
            ->whereDate('tanggal_pengambilan', '>=', $hariIni)
            ->orderBy('tanggal_pengambilan')
            ->orderBy('created_at')
            ->limit(5)
            ->get();
    }

    /**
     * Omzet tujuh hari terakhir untuk grafik batang dashboard.
     *
     * @return array<int, array{short: string, day: string, pct: int, amount: string, value: int, style: string}>
     */
    public function grafikOmzet(Carbon $sampai): array
    {
        $nilai = [];

        for ($i = 6; $i >= 0; $i--) {
            $tanggal = $sampai->copy()->subDays($i);
            $nilai[] = [
                'tanggal' => $tanggal,
                'omzet' => (int) Order::query()->padaTanggal($tanggal)->sum('total'),
            ];
        }

        $maksimal = max(1, collect($nilai)->max('omzet'));
        $gaya = ['striped', 'emerald', 'mint', 'forest', 'striped', 'striped', 'striped'];

        return collect($nilai)->values()->map(function (array $baris, int $index) use ($maksimal, $gaya): array {
            return [
                'short' => mb_substr($baris['tanggal']->locale('id')->isoFormat('dd'), 0, 1),
                'day' => $baris['tanggal']->locale('id')->isoFormat('dddd'),
                'pct' => max(4, (int) round(($baris['omzet'] / $maksimal) * 100)),
                'amount' => 'Rp'.number_format($baris['omzet'], 0, ',', '.'),
                'value' => $baris['omzet'],
                'style' => $gaya[$index % count($gaya)],
            ];
        })->all();
    }
}
