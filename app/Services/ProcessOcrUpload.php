<?php

namespace App\Services;

use App\Models\Upload;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Job yang membaca satu nota menjadi data terstruktur. Pemanggilan dari
 * controller memakai dispatchSync agar hasil langsung tampil di halaman
 * review; dengan antrean aktif job ini juga dapat dijalankan worker.
 */
class ProcessOcrUpload implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public Upload $upload) {}

    public function handle(OcrProcessor $processor): void
    {
        $processor->proses($this->upload);
    }
}
