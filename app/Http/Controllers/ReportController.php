<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reportService): View
    {
        $tab = $this->tab($request);

        $tanggal = rescue(fn () => $request->date('tanggal'), null, false)?->toDateString()
            ?? today()->toDateString();
        $mulai = rescue(fn () => $request->date('mulai'), null, false)?->toDateString()
            ?? today()->startOfWeek()->toDateString();

        return view('laporan.index', [
            'tab' => $tab,
            'harian' => $reportService->harian($tanggal),
            'mingguan' => $reportService->mingguan($mulai),
        ]);
    }

    /**
     * Ekspor laporan sederhana sebagai CSV agar bisa dibuka di Excel.
     */
    public function export(Request $request, ReportService $reportService): StreamedResponse
    {
        $tab = $this->tab($request);
        $baris = [];
        $namaBerkas = 'laporan-harian-'.today()->toDateString().'.csv';

        if ($tab === 'mingguan') {
            $mulai = rescue(fn () => $request->date('mulai'), null, false)?->toDateString()
                ?? today()->startOfWeek()->toDateString();
            $laporan = $reportService->mingguan($mulai);

            $baris[] = ['Tanggal', 'Hari', 'Omzet', 'Omzet Minggu Lalu', 'Terjual (ekor)'];

            foreach ($laporan['hari'] as $hari) {
                $baris[] = [
                    $hari['tanggal'],
                    $hari['label'],
                    $hari['omzet'],
                    $hari['omzet_lalu'],
                    $hari['terjual'],
                ];
            }

            $baris[] = [];
            $baris[] = ['Total', '', $laporan['total'], $laporan['total_minggu_lalu'], ''];
            $namaBerkas = 'laporan-mingguan-'.$laporan['mulai'].'.csv';
        } else {
            $tanggal = rescue(fn () => $request->date('tanggal'), null, false)?->toDateString()
                ?? today()->toDateString();
            $laporan = $reportService->harian($tanggal);

            $baris = [
                ['Laporan Harian', $laporan['label_tanggal']],
                ['Omzet', $laporan['omzet']],
                ['Jumlah Order', $laporan['jumlah_order']],
                ['Rata-rata Order', $laporan['rata_order']],
                ['Produk Terlaris', $laporan['produk_terlaris'] ?? '-'],
                ['Stok Awal', $laporan['stok_awal']],
                ['Terjual', $laporan['terjual']],
                ['Sisa', $laporan['sisa']],
                ['Terbuang', $laporan['terbuang']],
                ['Jam Habis', $laporan['jam_habis'] ?? 'Tidak habis'],
                [],
                ['Jam Ramai', 'Jumlah Order'],
            ];

            foreach ($laporan['jam_ramai'] as $slot) {
                $baris[] = [$slot['hour'], $slot['orders']];
            }

            $namaBerkas = 'laporan-harian-'.$laporan['tanggal'].'.csv';
        }

        return response()->streamDownload(function () use ($baris): void {
            $keluaran = fopen('php://output', 'w');

            if ($keluaran === false) {
                return;
            }

            // BOM agar Excel membaca huruf beraksen dengan benar.
            fwrite($keluaran, "\xEF\xBB\xBF");

            foreach ($baris as $row) {
                fputcsv($keluaran, $row);
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function tab(Request $request): string
    {
        return $request->string('tab')->toString() === 'mingguan' ? 'mingguan' : 'harian';
    }
}
