<?php

namespace Database\Seeders;

use App\Enums\OrderType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockDaily;
use App\Services\StockService;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    /**
     * Delapan minggu order dan stok dummy yang realistis.
     *
     * Semua data ditandai is_demo = true sehingga bisa dihapus kembali tanpa
     * menyentuh data asli. Akhir pekan lebih ramai dan hari hujan lebih sepi.
     */
    public function run(): void
    {
        if (app()->isProduction() && ! $this->command?->option('force')) {
            throw new RuntimeException(
                'DemoDataSeeder tidak boleh dijalankan di produksi tanpa flag eksplisit. '
                .'Gunakan php artisan db:seed --class=DemoDataSeeder --force jika benar-benar diperlukan.'
            );
        }

        $this->hapusDataDemo();

        /** @var Collection<string, Product> $products */
        $products = Product::query()
            ->whereIn('nama', ['Bebek Goreng', 'Bebek Bakar', 'Nasi', 'Es Teh'])
            ->get()
            ->keyBy('nama');

        foreach (['Bebek Goreng', 'Bebek Bakar', 'Nasi', 'Es Teh'] as $nama) {
            if (! $products->has($nama)) {
                throw new RuntimeException("Produk {$nama} belum ada. Jalankan ProductSeeder lebih dulu.");
            }
        }

        mt_srand(20261213);

        $hariIni = now()->startOfDay();
        $mulai = $hariIni->copy()->subDays(55);

        DB::transaction(function () use ($mulai, $hariIni, $products): void {
            for ($hariKe = 0; $hariKe < 56; $hariKe++) {
                $tanggal = $mulai->copy()->addDays($hariKe);
                $this->seedHari($tanggal, $hariKe, $products);
            }

            $this->seedPreorder($hariIni, $products);
        });

        mt_srand();
    }

    /**
     * @param  Collection<string, Product>  $products
     */
    private function seedHari(CarbonInterface $tanggal, int $hariKe, Collection $products): void
    {
        // Carbon: 0 = Minggu, 1 = Senin, ..., 6 = Sabtu.
        $dasarPerHari = [0 => 38, 1 => 24, 2 => 22, 3 => 25, 4 => 27, 5 => 33, 6 => 42];
        $tren = min(4, intdiv($hariKe, 14));
        $hujan = $this->hariHujan($tanggal);
        $faktorCuaca = $hujan ? 0.84 : 1.00;

        $terjual = max(
            6,
            (int) round(((int) $dasarPerHari[$tanggal->dayOfWeek] + $tren) * $faktorCuaca) + mt_rand(-3, 3),
        );

        $sisaEkor = $terjual;

        while ($sisaEkor > 0) {
            $pesananBesar = $sisaEkor >= 8 && mt_rand(1, 100) <= 15;
            $ekorOrder = min($sisaEkor, $pesananBesar ? mt_rand(6, 12) : mt_rand(1, 4));
            $tipe = $pesananBesar ? OrderType::Bulk : $this->tipeAcak();

            $ekorGoreng = 0;
            $ekorBakar = 0;

            for ($i = 0; $i < $ekorOrder; $i++) {
                mt_rand(1, 100) <= 62 ? $ekorGoreng++ : $ekorBakar++;
            }

            $items = [];

            if ($ekorGoreng > 0) {
                $items[] = ['product' => $products['Bebek Goreng'], 'qty' => $ekorGoreng * 4];
            }

            if ($ekorBakar > 0) {
                $items[] = ['product' => $products['Bebek Bakar'], 'qty' => $ekorBakar * 4];
            }

            if (mt_rand(1, 100) <= 65) {
                $items[] = ['product' => $products['Nasi'], 'qty' => mt_rand(1, max(1, $ekorOrder))];
            }

            if (mt_rand(1, 100) <= 75) {
                $items[] = ['product' => $products['Es Teh'], 'qty' => mt_rand(1, max(1, $ekorOrder + 1))];
            }

            $waktu = $tanggal->copy()->setTime(mt_rand(10, 21), mt_rand(0, 59));

            $this->buatOrder(
                tanggal: $tanggal,
                waktu: $waktu,
                tipe: $tipe,
                pelanggan: $this->namaPelanggan($tipe),
                metodeBayar: $this->metodeBayar($tipe),
                items: $items,
            );

            $sisaEkor -= $ekorOrder;
        }

        $habis = mt_rand(1, 100) <= 15;
        $stokAwal = $habis ? $terjual : $terjual + mt_rand(2, 7);
        $sisa = $stokAwal - $terjual;

        $terbuang = 0;
        $alasanTerbuang = null;

        if ($sisa > 0 && mt_rand(1, 100) <= 30) {
            $terbuang = mt_rand(1, min(2, $sisa));
            $alasanTerbuang = collect([
                'Gosong saat penggorengan',
                'Sisa tidak layak jual',
                'Kualitas bahan kurang baik',
            ])->random();
        }

        StockDaily::query()->create([
            'tanggal' => $tanggal->toDateString(),
            'stok_awal' => $stokAwal,
            'terjual' => 0,
            'sisa' => 0,
            'terbuang' => $terbuang,
            'alasan_terbuang' => $alasanTerbuang,
            'jam_habis' => null,
            'is_demo' => true,
        ]);

        app(StockService::class)->hitungUlang($tanggal);
    }

    /**
     * @param  Collection<string, Product>  $products
     */
    private function seedPreorder(CarbonInterface $hariIni, Collection $products): void
    {
        $daftar = [
            ['offset' => 1, 'pelanggan' => 'Ibu Sari (Arisan)', 'produk' => 'Bebek Goreng', 'ekor' => 3, 'tipe' => OrderType::Takeaway, 'bayar' => 'Transfer'],
            ['offset' => 1, 'pelanggan' => 'Mas Yoga (Rapat Kantor)', 'produk' => 'Bebek Bakar', 'ekor' => 2, 'tipe' => OrderType::Bulk, 'bayar' => 'QRIS'],
            ['offset' => 3, 'pelanggan' => 'Pak Gunawan', 'produk' => 'Bebek Goreng', 'ekor' => 4, 'tipe' => OrderType::Bulk, 'bayar' => 'Tunai'],
        ];

        foreach ($daftar as $preorder) {
            $this->buatOrder(
                tanggal: $hariIni,
                waktu: now(),
                tipe: $preorder['tipe'],
                pelanggan: $preorder['pelanggan'],
                metodeBayar: $preorder['bayar'],
                items: [
                    ['product' => $products[$preorder['produk']], 'qty' => $preorder['ekor'] * 4],
                ],
                preorder: true,
                tanggalPengambilan: $hariIni->copy()->addDays($preorder['offset']),
            );
        }
    }

    /**
     * @param  array<int, array{product: Product, qty: int}>  $items
     */
    private function buatOrder(
        CarbonInterface $tanggal,
        CarbonInterface $waktu,
        OrderType $tipe,
        string $pelanggan,
        string $metodeBayar,
        array $items,
        bool $preorder = false,
        ?CarbonInterface $tanggalPengambilan = null,
    ): Order {
        $total = 0;

        foreach ($items as $item) {
            $total += $item['qty'] * $item['product']->harga;
        }

        $order = Order::query()->create([
            'tanggal' => $tanggal->toDateString(),
            'tipe' => $tipe,
            'pelanggan' => $pelanggan,
            'metode_bayar' => $metodeBayar,
            'total' => $total,
            'sumber' => 'manual',
            'is_preorder' => $preorder,
            'tanggal_pengambilan' => $tanggalPengambilan?->toDateString(),
            'is_demo' => true,
        ]);

        foreach ($items as $item) {
            $order->items()->create([
                'product_id' => $item['product']->getKey(),
                'qty' => $item['qty'],
                'harga' => $item['product']->harga,
            ]);
        }

        Order::query()->whereKey($order->getKey())->update([
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        return $order;
    }

    private function tipeAcak(): OrderType
    {
        $angka = mt_rand(1, 100);

        return match (true) {
            $angka <= 45 => OrderType::DineIn,
            $angka <= 70 => OrderType::Takeaway,
            default => OrderType::Online,
        };
    }

    private function metodeBayar(OrderType $tipe): string
    {
        return match ($tipe) {
            OrderType::Online => 'Aplikasi Online',
            OrderType::Bulk => 'Transfer',
            default => mt_rand(1, 2) === 1 ? 'Tunai' : 'QRIS',
        };
    }

    private function namaPelanggan(OrderType $tipe): string
    {
        $nama = [
            'Mas Dimas',
            'Mbak Rina',
            'Ibu Ratna',
            'Pak Hendra',
            'Ibu Sari',
            'Mas Yoga',
            'Bu Tuti',
            'Meja 4',
            'Meja 7',
            'Kantor Pak Hendra',
            'Panitia Masjid',
        ];

        if ($tipe === OrderType::Online) {
            return mt_rand(1, 2) === 1
                ? 'GoFood #'.mt_rand(1000, 9999)
                : 'GrabFood #'.mt_rand(1000, 9999);
        }

        return $nama[array_rand($nama)];
    }

    private function hariHujan(CarbonInterface $tanggal): bool
    {
        return crc32($tanggal->toDateString()) % 100 < 30;
    }

    /**
     * Hapus hanya data yang ditandai dummy, bukan data asli admin.
     */
    private function hapusDataDemo(): void
    {
        $orderIds = Order::query()->where('is_demo', true)->pluck('id');

        if ($orderIds->isNotEmpty()) {
            OrderItem::query()->whereIn('order_id', $orderIds)->delete();
            Order::query()->whereIn('id', $orderIds)->delete();
        }

        StockDaily::query()->where('is_demo', true)->delete();
    }
}
