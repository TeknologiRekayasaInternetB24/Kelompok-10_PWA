<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\StockDaily;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\DB;

#[Signature('demo:hapus {--force : Jalankan tanpa konfirmasi di produksi}')]
#[Description('Hapus semua order dan stok yang ditandai sebagai data demo')]
class DemoHapus extends Command
{
    use ConfirmableTrait;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $orderIds = Order::query()->where('is_demo', true)->pluck('id');
        $stockCount = StockDaily::query()->where('is_demo', true)->count();

        DB::transaction(function () use ($orderIds): void {
            if ($orderIds->isNotEmpty()) {
                // order_items ikut terhapus lewat foreign key cascade.
                Order::query()->whereIn('id', $orderIds)->delete();
            }

            StockDaily::query()->where('is_demo', true)->delete();
        });

        $this->components->info(sprintf(
            'Data demo dihapus: %d order dan %d baris stok.',
            $orderIds->count(),
            $stockCount,
        ));

        return self::SUCCESS;
    }
}
