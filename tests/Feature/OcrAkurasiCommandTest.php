<?php

namespace Tests\Feature;

use App\Services\OcrProcessor;
use Illuminate\Console\Command;
use Mockery\MockInterface;
use Tests\TestCase;

class OcrAkurasiCommandTest extends TestCase
{
    public function test_akurasi_dihitung_dari_nama_qty_dan_harga(): void
    {
        $folder = $this->folderUji();

        file_put_contents($folder.'/akurasi.json', json_encode([
            'nota-1.jpg' => [
                'items' => [
                    ['nama' => 'Bebek Bakar Madu', 'qty' => 1, 'harga' => 39000],
                    ['nama' => 'Es Teh Manis', 'qty' => 4, 'harga' => 5000],
                ],
            ],
        ]));

        $this->mock(OcrProcessor::class, function (MockInterface $mock): void {
            $mock->shouldReceive('analisis')->once()->andReturn([
                'sumber' => 'vision',
                'rows' => [
                    ['name' => 'Bebek Bakar Madu', 'qty' => 1, 'price' => 39000],
                    ['name' => 'Es Teh Manis', 'qty' => 4, 'price' => 5000],
                ],
            ]);
        });

        $this->artisan('ocr:akurasi', ['folder' => $folder])
            ->assertExitCode(Command::SUCCESS);

        $this->hapusFolder($folder);
    }

    public function test_akurasi_di_bawah_ambang_mengembalikan_gagal(): void
    {
        $folder = $this->folderUji();

        file_put_contents($folder.'/akurasi.json', json_encode([
            'nota-1.jpg' => [
                'items' => [
                    ['nama' => 'Bebek Bakar Madu', 'qty' => 1, 'harga' => 39000],
                ],
            ],
        ]));

        $this->mock(OcrProcessor::class, function (MockInterface $mock): void {
            $mock->shouldReceive('analisis')->once()->andReturn([
                'sumber' => 'rule',
                'rows' => [
                    ['name' => 'Es Teh Manis', 'qty' => 4, 'price' => 5000],
                ],
            ]);
        });

        $this->artisan('ocr:akurasi', ['folder' => $folder])
            ->assertExitCode(Command::FAILURE);

        $this->hapusFolder($folder);
    }

    private function folderUji(): string
    {
        $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ocr-akurasi-'.uniqid();
        mkdir($folder, 0777, true);
        file_put_contents($folder.DIRECTORY_SEPARATOR.'nota-1.jpg', 'bukan-gambar-karena-dipakai-mock');

        return $folder;
    }

    private function hapusFolder(string $folder): void
    {
        foreach (glob($folder.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($folder);
    }
}
