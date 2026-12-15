<?php

namespace App\Services;

use App\Enums\OrderSource;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockDaily;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    /**
     * Daftar order dengan pencarian dan filter tanggal/tipe.
     *
     * @param  array{q?: string|null, tanggal?: string|null, tipe?: string|null}  $filter
     * @return Collection<int, Order>
     */
    public function daftar(array $filter = []): Collection
    {
        $query = Order::query()
            ->with(['items.product', 'upload'])
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $pencarian = trim((string) ($filter['q'] ?? ''));

        if ($pencarian !== '') {
            $query->where(function (Builder $query) use ($pencarian): void {
                $query->where('pelanggan', 'like', "%{$pencarian}%")
                    ->orWhere('metode_bayar', 'like', "%{$pencarian}%")
                    ->orWhereHas('items.product', fn (Builder $query): Builder => $query->where('nama', 'like', "%{$pencarian}%"));

                $angka = preg_replace('/\D+/', '', $pencarian);

                if ($angka !== '') {
                    $query->orWhere('id', (int) $angka);
                }
            });
        }

        $tanggal = $filter['tanggal'] ?? null;

        if ($tanggal === 'hari_ini') {
            $query->padaTanggal(today());
        } elseif ($tanggal === 'kemarin') {
            $query->padaTanggal(today()->subDay());
        } elseif ($tanggal === 'minggu_ini') {
            $query->padaTanggal(today()->subDays(6), today());
        } elseif (is_string($tanggal) && $tanggal !== '' && $tanggal !== 'semua') {
            $query->padaTanggal($tanggal);
        }

        $tipe = $filter['tipe'] ?? null;

        if (is_string($tipe) && $tipe !== '' && $tipe !== 'semua') {
            $query->where('tipe', $tipe);
        }

        return $query->get();
    }

    /**
     * Buat order beserta item dalam satu transaksi. Harga dan total selalu
     * diambil dari tabel products, bukan dari input form.
     *
     * @param  array<string, mixed>  $data
     */
    public function buat(array $data, OrderSource $sumber = OrderSource::Manual, ?int $uploadId = null): Order
    {
        return DB::transaction(function () use ($data, $sumber, $uploadId): Order {
            $items = $this->normalisasiItem($data['items'] ?? []);

            if ($items === []) {
                throw new InvalidArgumentException('Order minimal memiliki satu item.');
            }

            $order = Order::query()->create([
                'tanggal' => $data['tanggal'],
                'tipe' => $data['tipe'],
                'pelanggan' => $data['pelanggan'] ?? null,
                'metode_bayar' => $data['metode_bayar'],
                'total' => 0,
                'sumber' => $sumber,
                'upload_id' => $uploadId,
                'is_preorder' => (bool) ($data['is_preorder'] ?? false),
                'tanggal_pengambilan' => ($data['is_preorder'] ?? false)
                    ? ($data['tanggal_pengambilan'] ?? $data['tanggal'])
                    : null,
                'is_demo' => false,
            ]);

            $this->simpanItem($order, $items);

            $this->hitungUlangTanggal($order->tanggal_efektif->toDateString());

            return $order->refresh()->load('items.product');
        });
    }

    /**
     * Ubah order dan hitung ulang stok pada tanggal efektif lama dan baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function ubah(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data): Order {
            $items = $this->normalisasiItem($data['items'] ?? []);

            if ($items === []) {
                throw new InvalidArgumentException('Order minimal memiliki satu item.');
            }

            $tanggalLama = $order->tanggal_efektif->toDateString();

            $order->update([
                'tanggal' => $data['tanggal'],
                'tipe' => $data['tipe'],
                'pelanggan' => $data['pelanggan'] ?? null,
                'metode_bayar' => $data['metode_bayar'],
                'is_preorder' => (bool) ($data['is_preorder'] ?? false),
                'tanggal_pengambilan' => ($data['is_preorder'] ?? false)
                    ? ($data['tanggal_pengambilan'] ?? $data['tanggal'])
                    : null,
            ]);

            $order->items()->delete();
            $this->simpanItem($order, $items);

            $order->refresh();

            $tanggalBaru = $order->tanggal_efektif->toDateString();

            $this->hitungUlangTanggal($tanggalLama);

            if ($tanggalBaru !== $tanggalLama) {
                $this->hitungUlangTanggal($tanggalBaru);
            }

            return $order->load('items.product');
        });
    }

    /**
     * Hapus order lalu hitung ulang stok tanggal efektifnya.
     */
    public function hapus(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $tanggal = $order->tanggal_efektif->toDateString();

            $order->delete();

            $this->hitungUlangTanggal($tanggal);
        });
    }

    /**
     * @param  array<int, array{product_id?: mixed, qty?: mixed}>  $items
     * @return array<int, array{product: Product, qty: int}>
     */
    private function normalisasiItem(array $items): array
    {
        $hasil = [];

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);

            if ($productId <= 0 || $qty <= 0) {
                continue;
            }

            $product = Product::query()->find($productId);

            if ($product === null) {
                continue;
            }

            $hasil[] = ['product' => $product, 'qty' => $qty];
        }

        return $hasil;
    }

    /**
     * @param  array<int, array{product: Product, qty: int}>  $items
     */
    private function simpanItem(Order $order, array $items): void
    {
        $total = 0;

        foreach ($items as $item) {
            $harga = (int) $item['product']->harga;
            $subtotal = $harga * $item['qty'];
            $total += $subtotal;

            $order->items()->create([
                'product_id' => $item['product']->getKey(),
                'qty' => $item['qty'],
                'harga' => $harga,
            ]);
        }

        $order->update(['total' => $total]);
    }

    private function hitungUlangTanggal(string $tanggal): void
    {
        if (StockDaily::query()->whereDate('tanggal', $tanggal)->exists()) {
            app(StockService::class)->hitungUlang($tanggal);
        }
    }
}
