<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockDaily;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StockService
{
    /**
     * Hitung ulang terjual, sisa, dan jam_habis dari order pada tanggal efektif.
     *
     * Pre-order dihitung pada tanggal_pengambilan, bukan tanggal input. Hanya
     * item dari produk yang is_forecasted = true yang mengurangi stok ekor.
     * Porsi dibulatkan ke atas karena stok disimpan dalam ekor utuh.
     *
     * Jika baris stock_daily belum ada, stokAwal wajib diisi agar baris baru
     * dapat dibuat. Tanpa stokAwal, metode ini mengembalikan null.
     */
    public function hitungUlang(CarbonInterface|string $tanggal, ?int $stokAwal = null): ?StockDaily
    {
        $tanggal = $tanggal instanceof CarbonInterface
            ? $tanggal->toDateString()
            : Carbon::parse($tanggal)->toDateString();

        $stock = StockDaily::query()->whereDate('tanggal', $tanggal)->first();

        if ($stock === null) {
            if ($stokAwal === null) {
                return null;
            }

            $stock = new StockDaily([
                'tanggal' => $tanggal,
                'stok_awal' => max(0, $stokAwal),
                'terjual' => 0,
                'sisa' => 0,
                'terbuang' => 0,
            ]);
        } elseif ($stokAwal !== null) {
            $stock->stok_awal = max(0, $stokAwal);
        }

        $stokAwalEkor = (int) $stock->stok_awal;
        $terbuang = max(0, (int) $stock->terbuang);
        $terjualEkor = 0.0;
        $jamHabis = null;

        foreach ($this->orderPadaTanggal($tanggal) as $order) {
            $terjualEkor += $this->ekorOrder($order);

            if ($jamHabis === null && $stokAwalEkor > 0 && $terjualEkor >= $stokAwalEkor) {
                $jamHabis = $order->created_at?->format('H:i');
            }
        }

        $terjual = (int) ceil($terjualEkor);

        $stock->terjual = $terjual;
        $stock->sisa = max(0, $stokAwalEkor - $terjual - $terbuang);
        $stock->jam_habis = $stock->sisa === 0 && $stokAwalEkor > 0 ? $jamHabis : null;
        $stock->save();

        return $stock->refresh();
    }

    /**
     * Order yang dihitung pada tanggal bisnis tersebut.
     *
     * @return Collection<int, Order>
     */
    private function orderPadaTanggal(string $tanggal): Collection
    {
        return Order::query()
            ->where(function (Builder $query) use ($tanggal): void {
                $query->where(function (Builder $query) use ($tanggal): void {
                    $query->where('is_preorder', false)
                        ->whereDate('tanggal', $tanggal);
                })->orWhere(function (Builder $query) use ($tanggal): void {
                    $query->where('is_preorder', true)
                        ->whereDate('tanggal_pengambilan', $tanggal);
                });
            })
            ->with(['items.product'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Jumlah ekor pada satu order, hanya dari produk yang ikut prediksi.
     */
    private function ekorOrder(Order $order): float
    {
        return (float) $order->items->sum(function (OrderItem $item): float {
            $product = $item->product;

            if ($product === null || ! $product->is_forecasted) {
                return 0.0;
            }

            return $item->qty / max(1, $product->porsi_per_ekor);
        });
    }
}
